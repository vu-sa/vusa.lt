<?php

namespace App\Services\Media;

use App\Support\Media\ImageConversions;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Scaled-down WebP copies of stored images and PDF first pages, generated once per source version.
 * Shared by the file manager's thumbnails and the public `/img` route.
 */
class ResizedImageCache
{
    /** A web request waits for the page, so it gives up sooner than the queued previews. */
    private const int PDF_TIMEOUT_SECONDS = 10;

    public function __construct(private readonly PdfFirstPageRenderer $pdf) {}

    /** Absolute path of the derivative, never wider than the source, or null when the file is no image. */
    public function path(string $storagePath, int $width, int $quality): ?string
    {
        return $this->derivative($storagePath, $width, $quality, fn (): ?ImageInterface => ImageConversions::isRasterFile(Storage::path($storagePath))
            ? Image::decodePath(Storage::path($storagePath))
            : null);
    }

    /** Absolute path of a PDF's first page as an image, or null when it cannot be drawn. */
    public function pdfPath(string $storagePath, int $width, int $quality): ?string
    {
        // Without this, a broken PDF would be drawn again on every visit to its folder.
        $failedKey = 'pdf-thumbnail-failed:'.hash('xxh128', $storagePath.'|'.Storage::lastModified($storagePath));
        if (Cache::has($failedKey)) {
            return null;
        }

        try {
            return $this->derivative($storagePath, $width, $quality, function () use ($storagePath): ?ImageInterface {
                $png = $this->pdf->render(Storage::path($storagePath), self::PDF_TIMEOUT_SECONDS);

                return $png === null ? null : Image::decodeBinary($png);
            });
        } catch (\Throwable $e) {
            Log::info('Could not make a PDF thumbnail', ['path' => $storagePath, 'error' => $e->getMessage()]);
            Cache::put($failedKey, true, now()->addDay());

            return null;
        }
    }

    /**
     * @template T of ImageInterface|null
     *
     * @param  Closure(): T  $decode
     * @return (T is null ? null : string)
     */
    private function derivative(string $storagePath, int $width, int $quality, Closure $decode): ?string
    {
        // The source's mtime is part of the key, so a replaced original gets a fresh derivative.
        $cacheKey = hash('xxh128', 'webp-stripped|'.$storagePath.'|'.Storage::lastModified($storagePath).'|'.$width.'|'.$quality);
        $cachePath = Storage::path('thumbnails/'.$cacheKey.'.webp');

        if (! is_file($cachePath)) {
            $image = $decode();
            if ($image === null) {
                return null;
            }

            Storage::makeDirectory('thumbnails');
            $image->scaleDown(width: $width)
                ->encodeUsingFileExtension('webp', quality: $quality, strip: true)
                ->save($cachePath);
        }

        return $cachePath;
    }
}
