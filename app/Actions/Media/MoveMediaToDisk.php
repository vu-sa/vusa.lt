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
        $directory = $this->directory($media);
        $sources = $this->sources($media, $disk);
        $alreadyMoved = $media->disk === $disk && $media->conversions_disk === $disk;

        foreach ($sources as $source) {
            foreach (Storage::disk($source)->allFiles($directory) as $path) {
                if (! $alreadyMoved || ! Storage::disk($disk)->exists($path)) {
                    $this->copy($source, $disk, $path);
                }
            }
        }

        if (! Storage::disk($disk)->exists($media->getPathRelativeToRoot())) {
            throw new RuntimeException("Media {$media->id} has no original file to move.");
        }

        DB::transaction(function () use ($media, $disk, $sources, $directory): void {
            $media->forceFill(['disk' => $disk, 'conversions_disk' => $disk])->save();

            DB::afterCommit(function () use ($sources, $directory): void {
                foreach ($sources as $source) {
                    if (! Storage::disk($source)->deleteDirectory($directory) || Storage::disk($source)->allFiles($directory) !== []) {
                        throw new RuntimeException("Could not remove {$directory} from {$source}.");
                    }
                }
            });
        });
    }

    /** Also true when an interrupted move, or a conversion finished during it, left files behind. */
    public function isNeeded(Media $media, string $disk): bool
    {
        return $media->disk !== $disk || $media->conversions_disk !== $disk || $this->sources($media, $disk) !== [];
    }

    /** @return list<string> */
    private function sources(Media $media, string $disk): array
    {
        $candidates = array_unique([$media->disk, $media->conversions_disk ?: $media->disk, config('media-library.disk_name')]);

        return array_values(array_filter(
            array_diff($candidates, [$disk]),
            fn (string $source): bool => Storage::disk($source)->allFiles($this->directory($media)) !== [],
        ));
    }

    private function directory(Media $media): string
    {
        return rtrim(PathGeneratorFactory::create($media)->getPath($media), '/');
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
