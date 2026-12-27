<?php

use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;

test('only image bytes are decoded, never a path or an encoded document', function (string $source): void {
    $images = app(ImageUploadService::class);

    expect(fn () => $images->normalize($source))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $images->processImage($source))->toThrow(InvalidArgumentException::class);
})->with([
    'absolute path' => [fn (): string => public_path('images/photos/vusa.jpg')],
    'base64 image' => [fn (): string => base64_encode((string) file_get_contents(public_path('images/photos/vusa.jpg')))],
    'data URI' => ['data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciLz4='],
    'PDF' => ["%PDF-1.4\n1 0 obj\n<<>>\nendobj\n"],
    'SVG' => ['<svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>'],
]);

test('jpg, png and webp uploads are still converted', function (string $name): void {
    $normalized = app(ImageUploadService::class)->normalize(UploadedFile::fake()->image($name, 40, 20));

    expect([$normalized['width'], $normalized['height']])->toBe([40, 20])
        ->and(getimagesizefromstring($normalized['contents'])['mime'])->toBe('image/webp');
})->with(['photo.jpg', 'photo.png', 'photo.webp']);
