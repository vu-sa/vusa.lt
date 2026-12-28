<?php

namespace App\Console\Commands;

use App\Rules\ImagePixelLimit;
use App\Support\Media\LegacyImageMetadata;
use App\Support\Media\WebpMetadata;
use App\Support\StagingProtection;
use Generator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

#[Description('Report EXIF and XMP in stored images and optionally strip it from WebP files')]
#[Signature('media:strip-metadata {--apply : Replace verified WebP originals}')]
class StripMediaMetadata extends Command
{
    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $counts = ['clean' => 0, 'webp' => 0, 'legacy' => 0, 'skipped' => 0];
        $progress = $this->output->createProgressBar();
        $progress->start();

        foreach ($this->originals() as [$disk, $path]) {
            if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['webp', 'jpg', 'jpeg', 'png'], true)) {
                continue;
            }

            try {
                [$result, $message] = $this->process($disk, $path, $apply);
                $counts[$result]++;
            } catch (Throwable $e) {
                $counts['skipped']++;
                $message = 'Skipped ('.$e->getMessage().')';
            }

            if ($message !== null || $this->output->isVerbose()) {
                $progress->clear();
                $this->line(($message ?? 'Clean').' '.$disk.':'.$path);
                $progress->display();
            }
            $progress->advance();
        }

        $progress->finish();
        $this->newLine(2);
        $webpLabel = $apply ? 'WebP files stripped' : 'WebP files to strip';
        $this->line("Clean: {$counts['clean']}. {$webpLabel}: {$counts['webp']}. JPG/PNG with metadata: {$counts['legacy']}. Skipped: {$counts['skipped']}.");

        return $counts['skipped'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return Generator<int, array{string, string}> */
    private function originals(): Generator
    {
        /** @var class-string<Media> $mediaModel */
        $mediaModel = config('media-library.media_model');
        foreach ($mediaModel::query()->lazyById() as $media) {
            yield [$media->disk, $media->getPathRelativeToRoot()];
        }

        $disk = Storage::getDefaultDriver();
        foreach (Storage::disk($disk)->allFiles('public/files') as $path) {
            yield [$disk, $path];
        }
    }

    /** @return array{key-of<array{clean: int, webp: int, legacy: int}>, string|null} */
    private function process(string $disk, string $path, bool $apply): array
    {
        $storage = Storage::disk($disk);
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'webp') {
            $contents = $storage->get($path) ?? throw new RuntimeException('File could not be read');

            return LegacyImageMetadata::hasExifOrXmp($contents) ? ['legacy', 'Metadata present'] : ['clean', null];
        }

        $contents = $storage->get($path) ?? throw new RuntimeException('File could not be read');
        $webp = WebpMetadata::inspect($contents) ?? throw new RuntimeException('Malformed WebP');
        $stripped = $webp->withoutMetadata();
        if ($stripped === $contents) {
            return ['clean', null];
        }

        if ($webp->orientation() !== 1) {
            throw new RuntimeException('EXIF orientation needs re-encoding');
        }

        if ($apply) {
            StagingProtection::ensureDiskIsWritable($disk);
            if (config("filesystems.disks.{$disk}.driver") !== 'local') {
                throw new RuntimeException('Atomic replacement requires a local disk');
            }
            $this->replace($storage->path($path), $contents, $stripped);
        }

        return ['webp', $apply ? 'Stripped' : 'Would strip'];
    }

    private function replace(string $path, string $original, string $stripped): void
    {
        $size = @getimagesizefromstring($original);
        if (is_link($path) || ! ImagePixelLimit::allows($size)) {
            throw new RuntimeException('Symlink or unsupported image dimensions');
        }

        $directory = dirname($path);
        $temporary = tempnam($directory, '.strip-metadata-');
        if ($temporary === false) {
            throw new RuntimeException('Temporary file could not be created');
        }

        try {
            if (dirname($temporary) !== realpath($directory) || file_put_contents($temporary, $stripped) !== strlen($stripped)) {
                throw new RuntimeException('Temporary file could not be written alongside the original');
            }

            $image = Image::decodePath($temporary);
            if ([$image->width(), $image->height()] !== [$size[0], $size[1]]) {
                throw new RuntimeException('Stripped image dimensions differ');
            }

            $mode = fileperms($path);
            if ($mode === false || ! chmod($temporary, $mode & 0777)) {
                throw new RuntimeException('Original permissions could not be preserved');
            }

            clearstatcache(true, $path);
            if (is_link($path) || file_get_contents($path) !== $original || ! rename($temporary, $path)) {
                throw new RuntimeException('Original changed or replacement failed');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
