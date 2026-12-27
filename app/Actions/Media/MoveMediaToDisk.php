<?php

namespace App\Actions\Media;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

/**
 * Moves an image and its conversions to another disk under the same media id. The old copy goes
 * only after the new one is verified and the row is committed.
 */
class MoveMediaToDisk
{
    public function execute(Media $media, string $disk): void
    {
        if ($media->disk === $disk && $media->conversions_disk === $disk) {
            return;
        }

        $directory = rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');
        $sources = array_values(array_unique(array_diff([$media->disk, $media->conversions_disk ?: $media->disk], [$disk])));

        foreach ($sources as $source) {
            foreach (Storage::disk($source)->allFiles($directory) as $path) {
                $this->copy($source, $disk, $path);
            }
        }

        if (! Storage::disk($disk)->exists($media->getPathRelativeToRoot())) {
            throw new RuntimeException("Media {$media->id} has no original file to move.");
        }

        DB::transaction(function () use ($media, $disk, $sources, $directory): void {
            $media->forceFill(['disk' => $disk, 'conversions_disk' => $disk])->save();

            DB::afterCommit(function () use ($sources, $directory): void {
                foreach ($sources as $source) {
                    Storage::disk($source)->deleteDirectory($directory);
                }
            });
        });
    }

    private function copy(string $from, string $to, string $path): void
    {
        $stream = Storage::disk($from)->readStream($path);

        if ($stream === null) {
            throw new RuntimeException("Could not read {$path}.");
        }

        try {
            Storage::disk($to)->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (Storage::disk($from)->checksum($path) !== Storage::disk($to)->checksum($path)) {
            throw new RuntimeException("The copy of {$path} does not match its original.");
        }
    }
}
