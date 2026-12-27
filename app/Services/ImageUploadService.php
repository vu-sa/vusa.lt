<?php

namespace App\Services;

use App\Rules\ImagePixelLimit;
use App\Support\Media\ImageConversions;
use App\Support\Media\WebpMetadata;
use App\Support\StagingProtection;
use App\Support\StoragePath;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Intervention\Image\EncodedImage;
use Intervention\Image\Format;
use Intervention\Image\Interfaces\EncodedImageInterface;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Laravel\Facades\Image;

class ImageUploadService
{
    protected array $defaultOptions = [
        'maxWidth' => ImageConversions::ORIGINAL_MAX,
        'quality' => ImageConversions::MASTER_QUALITY,
        'format' => 'webp',
    ];

    public function __construct(protected FileUploadWriter $writer, protected array $options = [])
    {
        $this->options = array_merge($this->defaultOptions, $options);
    }

    /** @return array{image: ImageInterface|EncodedImageInterface, originalSize: int} */
    public function processImage(UploadedFile|string $source, array $options = []): array
    {
        $opts = array_merge($this->options, $options);

        $originalSize = $source instanceof UploadedFile
            ? ($source->getSize() ?: 0)
            : strlen($source);

        $contents = $source instanceof UploadedFile ? (string) file_get_contents($source->getRealPath()) : $source;
        if (ImageConversions::isArtwork($contents)) {
            $opts['quality'] = 100;
        }
        $image = $this->decode($contents);
        $image = $image->scaleDown(width: $opts['maxWidth'], height: $opts['maxWidth']);

        if ($opts['format'] === 'webp') {
            $image = $this->encodeWebp($image, $opts['quality']);
        } elseif ($opts['format'] === 'jpeg' || $opts['format'] === 'jpg') {
            $image = $image->encodeUsingFormat(Format::JPEG, quality: $opts['quality']);
        } elseif ($opts['format'] === 'png') {
            $image = $image->encodeUsingFormat(Format::PNG);
        }

        return [
            'image' => $image,
            'originalSize' => $originalSize,
        ];
    }

    /**
     * A media original: longest edge bounded, WebP. An upright WebP already within bounds keeps its pixel data.
     *
     * @return array{contents: string, width: int, height: int}
     */
    public function normalize(UploadedFile|string $source, int $maxEdge = ImageConversions::ORIGINAL_MAX, bool $lossless = false): array
    {
        $contents = $source instanceof UploadedFile ? (string) file_get_contents($source->getRealPath()) : $source;
        $size = @getimagesizefromstring($contents);

        if ($size !== false && $size['mime'] === 'image/webp' && ImagePixelLimit::allows($size)
            && max($size[0], $size[1]) <= $maxEdge) {
            $webp = WebpMetadata::inspect($contents);
            if ($webp !== null && $webp->orientation() === 1) {
                return ['contents' => $webp->withoutMetadata(), 'width' => $size[0], 'height' => $size[1]];
            }
        }

        $image = $this->decode($contents)->scaleDown(width: $maxEdge, height: $maxEdge);

        return [
            'contents' => (string) $this->encodeWebp($image, $lossless ? 100 : ImageConversions::MASTER_QUALITY),
            'width' => $image->width(),
            'height' => $image->height(),
        ];
    }

    /**
     * Never `Image::decode()`: it also accepts a path, so an upload's text could name a file on the
     * server. The type check keeps PDF, SVG and text away from ImageMagick.
     */
    private function decode(string $contents): ImageInterface
    {
        if (! in_array(new \finfo(FILEINFO_MIME_TYPE)->buffer($contents), ImageConversions::MIME_TYPES, true)) {
            throw new \InvalidArgumentException('Not a JPEG, PNG or WebP image');
        }

        $size = @getimagesizefromstring($contents);
        if (! ImagePixelLimit::allows($size)) {
            throw new \InvalidArgumentException(__('validation.image_pixel_limit'));
        }

        if ($size['mime'] !== 'image/webp') {
            return Image::decodeBinary($contents);
        }

        $webp = WebpMetadata::inspect($contents);
        if ($webp === null) {
            throw new \InvalidArgumentException('Malformed WebP image');
        }

        // Decode without the orientation tag so the EXIF transform is applied exactly once.
        $image = Image::decodeBinary($webp->withoutMetadata());

        return match ($webp->orientation()) {
            2 => $image->flip(),
            3 => $image->rotate(180),
            4 => $image->rotate(180)->flip(),
            5 => $image->rotate(90)->flip(),
            6 => $image->rotate(90),
            7 => $image->rotate(-90)->flip(),
            8 => $image->rotate(-90),
            default => $image,
        };
    }

    private function encodeWebp(ImageInterface $image, int $quality): EncodedImageInterface
    {
        $encoded = $image->encodeUsingFormat(Format::WEBP, quality: $quality, strip: true);

        return new EncodedImage(WebpMetadata::strip((string) $encoded), $encoded->mediaType());
    }

    /** @return array{url: string, name: string, path: string, renamed: bool, originalSize: int, compressedSize: int, compressionRatio: int} */
    public function processAndSave(
        UploadedFile|string $source,
        string $directory,
        ?string $filename = null,
        array $options = []
    ): array {
        StagingProtection::ensureFilesAreWritable();

        $opts = array_merge($this->options, $options);

        if (! $filename) {
            $filename = $source instanceof UploadedFile
                ? $source->getClientOriginalName()
                : 'image.jpg';
        }

        $result = $this->processImage($source, $opts);
        $image = $result['image'];
        $originalSize = $result['originalSize'];

        $processedName = pathinfo($filename, PATHINFO_FILENAME).'.'.$opts['format'];

        $fullDirectoryPath = $this->normalizeDirectoryPath($directory);
        $encoded = $image instanceof EncodedImageInterface ? $image : $image->encode();
        $contents = (string) $encoded;
        $stored = $this->writer->write($fullDirectoryPath, $processedName, $contents);
        $processedName = $stored['name'];

        $compressedSize = strlen($contents);
        $compressionRatio = $originalSize > 0
            ? round((1 - $compressedSize / $originalSize) * 100)
            : 0;

        Log::info('Image processed and saved', [
            'original_name' => $filename,
            'processed_name' => $processedName,
            'directory' => $directory,
            'original_size' => $originalSize,
            'compressed_size' => $compressedSize,
            'compression_ratio' => $compressionRatio,
        ]);

        return [
            ...$stored,
            'originalSize' => $originalSize,
            'compressedSize' => $compressedSize,
            'compressionRatio' => max(0, $compressionRatio),
        ];
    }

    protected function normalizeDirectoryPath(string $directory): string
    {
        if (StoragePath::hasTraversal($directory) || ! StoragePath::isSafeRelative($directory)) {
            throw new \InvalidArgumentException('Invalid image directory');
        }

        $directory = StoragePath::normalizeRelative($directory);

        if (str_starts_with($directory, 'public/')) {
            return $directory;
        }

        return 'public/'.$directory;
    }

    public static function formatFileSize(int $bytes): string
    {
        if ($bytes === 0) {
            return '0 B';
        }

        $k = 1024;
        $sizes = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes) / log($k));

        return round($bytes / $k ** $i, 1).' '.$sizes[$i];
    }

    public static function shortenFilename(string $filename, int $maxLength = 20): string
    {
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $nameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);

        if (strlen($nameWithoutExt) <= $maxLength) {
            return $filename;
        }

        return substr($nameWithoutExt, 0, $maxLength).'...'.'.'.$extension;
    }
}
