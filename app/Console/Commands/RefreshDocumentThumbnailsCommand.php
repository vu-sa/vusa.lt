<?php

namespace App\Console\Commands;

use App\Jobs\RefreshDocumentThumbnailJob;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Models\Document;
use Illuminate\Bus\Batch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Sleep;

#[Description('Queue SharePoint first-page thumbnails for published and wiki-linked documents')]
#[Signature('sharepoint:refresh-thumbnails
    {--force : Refetch thumbnails even when the file has not changed}
    {--detach : Queue the batch and exit without waiting for progress}')]
class RefreshDocumentThumbnailsCommand extends Command
{
    private const int CHUNK_SIZE = 200;

    /** Space out jobs so Graph receives a steady trickle instead of a burst. */
    private const int DEFAULT_SPACING_MILLISECONDS = 1000;

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $baseTime = now();
        $queued = 0;
        $batch = null;

        $this->pendingQuery($force)->chunkById(self::CHUNK_SIZE, function (Collection $documents) use ($force, $baseTime, &$queued, &$batch): void {
            $jobs = [];

            foreach ($documents as $document) {
                $job = $document->eTag === null
                    ? new SyncDocumentFromSharePointJob($document)
                    : new RefreshDocumentThumbnailJob($document, $force);

                if ($queued > 0) {
                    $job->delay($baseTime->copy()->addMilliseconds($queued * self::DEFAULT_SPACING_MILLISECONDS));
                }

                $jobs[] = $job;
                $queued++;
            }

            if ($batch === null) {
                $batch = Bus::batch($jobs)
                    ->name('sharepoint:refresh-thumbnails')
                    ->onConnection('long-running')
                    ->allowFailures()
                    ->dispatch();
            } else {
                $batch->add($jobs);
            }
        });

        if ($batch === null) {
            $this->info('No documents need thumbnail refresh.');

            return self::SUCCESS;
        }

        $this->info("Queued {$queued} document(s) in batch {$batch->id} on long-running.");

        if (! $this->option('detach')) {
            return $this->followBatch($batch) ? self::SUCCESS : self::FAILURE;
        }

        return self::SUCCESS;
    }

    /** @return bool whether every document was processed */
    private function followBatch(Batch $batch): bool
    {
        $current = Bus::findBatch($batch->id);

        if ($current === null || $current->finished()) {
            return ! $current?->hasFailures();
        }

        $bar = $this->output->createProgressBar($current->totalJobs);
        $bar->start();

        while ($current !== null && ! $current->finished() && $current->pendingJobs - $current->failedJobs > 0) {
            if ($current->totalJobs !== $bar->getMaxSteps()) {
                $bar->setMaxSteps($current->totalJobs);
            }

            $bar->setProgress($current->processedJobs());
            Sleep::for(1)->seconds();
            $current = Bus::findBatch($batch->id);
        }

        if ($current !== null) {
            if ($current->totalJobs !== $bar->getMaxSteps()) {
                $bar->setMaxSteps($current->totalJobs);
            }

            $bar->setProgress($current->processedJobs());
        }

        $bar->finish();
        $this->newLine();

        if ($current !== null) {
            $this->info("Batch finished: {$current->processedJobs()}/{$current->totalJobs} processed, {$current->failedJobs} failed.");
        }

        return ! $current?->hasFailures();
    }

    /**
     * @return Builder<Document>
     */
    private function pendingQuery(bool $force): Builder
    {
        return Document::query()
            ->where(function (Builder $query): void {
                $query->where(function (Builder $published): void {
                    $published->published();
                })->orWhereHas('knowledgeItemSources');
            })
            ->when(! $force, function (Builder $query): void {
                $query->where(function (Builder $stale): void {
                    $stale->whereNull('eTag')
                        ->orWhereNull('thumbnail_etag')
                        ->orWhereColumn('thumbnail_etag', '!=', 'eTag');
                });
            })
            ->select(['id', 'eTag', 'thumbnail_etag']);
    }
}
