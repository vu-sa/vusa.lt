<?php

namespace App\Console\Commands;

use App\Actions\Media\MoveMediaToDisk;
use App\Models\Comment;
use App\Support\MorphMap;
use App\Support\StagingProtection;
use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

class MoveCommentImagesToPrivateDisk extends Command
{
    protected $signature = 'comments:move-images {--apply : Move the files; without it the command only counts them}';

    protected $description = 'Move images of older comments from the public disk to the private one';

    public function handle(MoveMediaToDisk $move): int
    {
        $query = Media::query()
            ->where('model_type', MorphMap::alias(Comment::class))
            ->where('collection_name', Comment::IMAGES)
            ->where(fn ($query) => $query->where('disk', '!=', Comment::IMAGES_DISK)->orWhere('conversions_disk', '!=', Comment::IMAGES_DISK));

        $total = $query->count();

        if (! $this->option('apply')) {
            $this->info("{$total} comment images are on a public disk. Run with --apply to move them.");

            return self::SUCCESS;
        }

        // Moving also removes the public copy, which on staging belongs to production.
        StagingProtection::ensureFilesAreWritable();

        $failed = 0;
        $bar = $this->output->createProgressBar($total);

        foreach ($query->lazyById() as $media) {
            try {
                $move->execute($media, Comment::IMAGES_DISK);
            } catch (Throwable $exception) {
                $failed++;
                report($exception);
                $this->newLine();
                $this->error("Media {$media->id}: {$exception->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Moved '.($total - $failed).", failed {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
