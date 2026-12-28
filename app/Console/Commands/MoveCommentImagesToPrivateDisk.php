<?php

namespace App\Console\Commands;

use App\Actions\Media\MoveMediaToDisk;
use App\Models\Comment;
use App\Support\MorphMap;
use App\Support\StagingProtection;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

#[Description('Move images of older comments from the public disk to the private one')]
#[Signature('comments:move-images {--apply : Move the files; without it the command only counts them}')]
class MoveCommentImagesToPrivateDisk extends Command
{
    public function handle(MoveMediaToDisk $move): int
    {
        $media = Media::query()
            ->where('model_type', MorphMap::alias(Comment::class))
            ->where('collection_name', Comment::IMAGES)
            ->lazyById()
            ->filter(fn (Media $media): bool => $move->isNeeded($media, Comment::IMAGES_DISK))
            ->collect();

        $total = $media->count();

        if (! $this->option('apply')) {
            $this->info("{$total} comment images are on a public disk. Run with --apply to move them.");

            return self::SUCCESS;
        }

        // Moving also removes the public copy, which on staging belongs to production.
        StagingProtection::ensureFilesAreWritable();

        $failed = 0;
        $bar = $this->output->createProgressBar($total);

        foreach ($media as $image) {
            try {
                $move->execute($image, Comment::IMAGES_DISK);
            } catch (Throwable $exception) {
                $failed++;
                report($exception);
                $this->newLine();
                $this->error("Media {$image->id}: {$exception->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Moved '.($total - $failed).", failed {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
