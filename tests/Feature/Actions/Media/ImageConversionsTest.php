<?php

use App\Actions\Media\AddImageMedia;
use App\Models\Institution;
use App\Models\Page;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\ImageUploadService;
use App\Support\Media\ImageConversions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('spatieMediaLibrary');
    Queue::fake([PerformConversionsJob::class]);
});

test('large photographic masters retain enough pixels for high density layouts', function (int $width, int $height, int $expectedWidth, int $expectedHeight): void {
    $image = UploadedFile::fake()->image('photo.jpg', $width, $height);
    $result = app(ImageUploadService::class)->normalize($image);
    $size = getimagesizefromstring($result['contents']);
    expect([$result['width'], $result['height']])->toBe([$expectedWidth, $expectedHeight])
        ->and([$size[0], $size[1]])->toBe([$expectedWidth, $expectedHeight]);
})->with([[4000, 2000, 3840, 1920], [2000, 4000, 1920, 3840], [300, 200, 300, 200]]);

test('only artwork is encoded losslessly', function (string $collection, bool $transparent, bool $expected): void {
    $owner = Institution::factory()->create();
    $image = imagecreatetruecolor(600, 400);
    if ($transparent) {
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    }
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();

    $media = app(AddImageMedia::class)->execute($owner, $png, $collection);

    expect($media->getCustomProperty('lossless'))->toBe($expected);
})->with([
    'opaque PNG photo' => ['image', false, false],
    'transparent PNG' => ['image', true, true],
    'logo' => ['logo', false, true],
]);

test('a finished upload republishes its owner once, after the last conversion', function (): void {
    $owner = Page::factory()->create();
    $media = app(AddImageMedia::class)->execute($owner, UploadedFile::fake()->image('photo.jpg', 1200, 800), 'featured_image');
    $this->travel(5)->minutes();
    $updatedAt = $owner->fresh()->updated_at;
    Cache::tags([ContentPartResolver::CACHE_TAG])->put('resolved', 'stale');

    $media->markAsConversionGenerated('thumb');
    event(new ConversionHasBeenCompletedEvent($media, Conversion::create('thumb')));
    expect($owner->fresh()->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and(Cache::tags([ContentPartResolver::CACHE_TAG])->get('resolved'))->toBe('stale');

    foreach (array_keys(ImageConversions::WIDTHS) as $name) {
        $media->markAsConversionGenerated($name);
    }
    event(new ConversionHasBeenCompletedEvent($media, Conversion::create('wide')));

    expect($owner->fresh()->updated_at->greaterThan($updatedAt))->toBeTrue()
        ->and(Cache::tags([ContentPartResolver::CACHE_TAG])->get('resolved'))->toBeNull();
});

test('image references and cached conversion URLs need no version query string', function (): void {
    $owner = Institution::factory()->create();
    $media = app(AddImageMedia::class)->execute($owner, UploadedFile::fake()->image(str_repeat('long-name-', 12).'.jpg'), 'logo');
    app(FileManipulator::class)->createDerivedFiles($media, array_keys(ImageConversions::WIDTHS));
    $owner->refreshImageCache('logo');
    $data = $owner->fresh()->imageData('logo');

    expect($data['url'])->not->toContain('?')
        ->and($data['thumb'])->not->toContain('?')
        ->and($data['srcset'])->not->toContain('?')
        ->and(strlen($owner->fresh()->logo_url))->toBeLessThanOrEqual(125);
});
