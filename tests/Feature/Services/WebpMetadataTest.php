<?php

use App\Rules\ImagePixelLimit;
use App\Services\ImageUploadService;
use App\Support\Media\WebpMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

pest()->use(RefreshDatabase::class);

/** Red, green, blue and white corners, so any wrong turn or mirroring shows. */
function cornersWebp(): string
{
    $image = new Imagick;
    $image->newImage(40, 20, new ImagickPixel('white'));
    foreach (['red' => [0, 0], 'lime' => [20, 0], 'blue' => [0, 10]] as $color => [$x, $y]) {
        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel($color));
        $draw->rectangle($x, $y, $x + 19, $y + 9);
        $image->drawImage($draw);
    }
    $image->setImageFormat('webp');
    $image->setOption('webp:lossless', 'true');

    return $image->getImageBlob();
}

/** Wraps a simple WebP into the extended format with an ICC, EXIF and XMP chunk. */
function withWebpMetadata(string $webp, int $orientation): string
{
    [$width, $height] = getimagesizefromstring($webp);
    $chunk = fn (string $type, string $data): string => $type.pack('V', strlen($data)).$data.(strlen($data) % 2 ? "\0" : '');
    $tiff = "II\x2a\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0).'GPS-SECRET';
    $body = 'WEBP'
        .$chunk('VP8X', chr(0x20 | 0x08 | 0x04)."\0\0\0".substr(pack('V', $width - 1), 0, 3).substr(pack('V', $height - 1), 0, 3))
        .$chunk('ICCP', 'odd')
        .substr($webp, 12)
        .$chunk('EXIF', $tiff)
        .$chunk('XMP ', '<x:xmpmeta>GPS-SECRET</x:xmpmeta>');

    return 'RIFF'.pack('V', strlen($body)).$body;
}

function pixelsOf(string $contents): array
{
    $image = new Imagick;
    $image->readImageBlob($contents);

    return [$image->getImageWidth(), $image->getImageHeight(), $image->exportImagePixels(0, 0, $image->getImageWidth(), $image->getImageHeight(), 'RGB', Imagick::PIXEL_CHAR)];
}

test('metadata goes without touching the picture or its colour profile', function (): void {
    $plain = cornersWebp();
    $stripped = WebpMetadata::strip(withWebpMetadata($plain, 1));

    expect($stripped)->not->toContain('GPS-SECRET')->not->toContain('EXIF')->not->toContain('XMP ')
        ->toContain('ICCP')
        ->and(WebpMetadata::strip($stripped))->toBe($stripped)
        ->and(WebpMetadata::strip($plain))->toBe($plain)
        ->and(pixelsOf($stripped))->toBe(pixelsOf($plain));
});

test('a damaged file is returned as it was', function (): void {
    $damaged = substr(withWebpMetadata(cornersWebp(), 1), 0, -5);

    expect(WebpMetadata::strip($damaged))->toBe($damaged)
        ->and(WebpMetadata::strip('not an image'))->toBe('not an image');
});

test('uploads lose their metadata and stay the right way up', function (int $orientation): void {
    $plain = cornersWebp();
    $expected = new Imagick;
    $expected->readImageBlob($plain);
    match ($orientation) {
        1 => null,
        2 => $expected->flopImage(),
        3 => $expected->rotateImage('white', 180),
        4 => $expected->flipImage(),
        5 => $expected->transposeImage(),
        6 => $expected->rotateImage('white', 90),
        7 => $expected->transverseImage(),
        8 => $expected->rotateImage('white', -90),
    };

    $result = app(ImageUploadService::class)->normalize(withWebpMetadata($plain, $orientation), lossless: true);
    [$width, $height, $pixels] = pixelsOf($result['contents']);

    expect($result['contents'])->not->toContain('GPS-SECRET')
        ->and([$result['width'], $result['height']])->toBe([$width, $height])
        ->and([$width, $height])->toBe([$expected->getImageWidth(), $expected->getImageHeight()])
        ->and($pixels)->toBe($expected->exportImagePixels(0, 0, $width, $height, 'RGB', Imagick::PIXEL_CHAR));
})->with(range(1, 8));

test('a JPEG upload keeps no EXIF', function (): void {
    $jpeg = (string) Image::decodeBinary(cornersWebp())->encodeUsingFileExtension('jpg');
    $exif = "Exif\0\0II\x2a\0".pack('V', 8).pack('v', 0).pack('V', 0).'GPS-SECRET';
    $jpeg = substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

    expect(app(ImageUploadService::class)->normalize($jpeg)['contents'])->not->toContain('GPS-SECRET')
        ->and((string) app(ImageUploadService::class)->processImage($jpeg)['image'])->not->toContain('GPS-SECRET');
});

test('too many pixels are refused from the header alone', function (): void {
    expect(ImagePixelLimit::allows([12_000, 4_000]))->toBeTrue()
        ->and(ImagePixelLimit::allows([12_001, 10]))->toBeFalse()
        ->and(ImagePixelLimit::allows([10_000, 6_000]))->toBeFalse();

    // A 1x1 PNG whose header claims 30000x30000.
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $bomb = substr($png, 0, 16).pack('NN', 30_000, 30_000).substr($png, 24);

    expect(fn () => app(ImageUploadService::class)->normalize($bomb))
        ->toThrow(InvalidArgumentException::class, __('validation.image_pixel_limit'));
});

test('stored files are reported first and stripped only on request', function (): void {
    Storage::fake();
    $original = withWebpMetadata(cornersWebp(), 1);
    Storage::put('public/files/photo.webp', $original);

    $this->artisan('media:strip-metadata')->expectsOutputToContain('WebP files to strip: 1')->assertSuccessful();
    expect(Storage::get('public/files/photo.webp'))->toBe($original);

    $this->artisan('media:strip-metadata', ['--apply' => true])->expectsOutputToContain('WebP files stripped: 1')->assertSuccessful();
    expect(Storage::get('public/files/photo.webp'))->toBe(WebpMetadata::strip($original))
        ->and(Storage::files('public/files'))->toBe(['public/files/photo.webp']);

    $this->artisan('media:strip-metadata', ['--apply' => true])->expectsOutputToContain('Clean: 1')->assertSuccessful();
});

test('a WebP header without a picture is not taken for an image', function (): void {
    $vp8x = 'VP8X'.pack('V', 10).str_repeat("\0", 4).substr(pack('V', 99), 0, 3).substr(pack('V', 99), 0, 3);
    $empty = 'RIFF'.pack('V', 4 + strlen($vp8x)).'WEBP'.$vp8x;

    expect(WebpMetadata::inspect($empty))->toBeNull()
        ->and(fn () => app(ImageUploadService::class)->normalize($empty))->toThrow(Exception::class);
});
