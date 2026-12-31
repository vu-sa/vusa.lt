<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\Documents\DocumentPreviewService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SyncDocumentFromSharePointJob implements ShouldQueue
{
    use Batchable, Queueable;

    /**
     * Waiting for the document's lock releases the job, which counts as an attempt; `$maxExceptions` caps real failures.
     */
    public $tries = 15;

    public int $maxExceptions = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900, 1800];

    /**
     * Below the default connections' retry_after (90 s), or a second worker would start the same sync.
     */
    public $timeout = 80;

    /**
     * Delete this job silently instead of failing when the Document was deleted before this
     * job (or a retry) ran — deserializing a since-deleted model otherwise throws
     * ModelNotFoundException.
     */
    public bool $deleteWhenMissingModels = true;

    public bool $maintenanceCheck = false;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Document $document,
        public bool $force = false,
        bool $maintenanceCheck = false,
    ) {
        $this->maintenanceCheck = $maintenanceCheck;
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [DocumentSharepointLock::for($this->document->getKey())];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $fresh = $this->document->fresh();

        if ($fresh === null) {
            return;
        }

        $this->document = $fresh;

        Log::info('Starting SharePoint sync for document', [
            'document_id' => $this->document->id,
            'title' => $this->document->title,
            'attempt' => $this->attempts(),
        ]);

        try {
            // Call the model's sync method which now has proper error handling
            $result = $this->document->refreshFromSharepoint($this->force);

            if ($this->maintenanceCheck && $this->document->sync_status === Document::SYNC_STATUS_FAILED) {
                $this->fail(new RuntimeException((string) $this->document->sync_error_message));

                return;
            }

            if ($result === null) {
                Log::info('SharePoint document was already up to date', [
                    'document_id' => $this->document->id,
                ]);
            } else {
                Log::info('SharePoint document synced successfully', [
                    'document_id' => $this->document->id,
                    'title' => $result->title,
                ]);
            }

            $this->queueThumbnailRefresh();
            $this->queueTextExtraction(synced: $result !== null);
        } catch (\Throwable $e) {
            Log::error('SharePoint sync job failed', [
                'document_id' => $this->document->id,
                'attempt' => $this->attempts(),
                'error' => $e->getMessage(),
            ]);

            // If this was the last attempt, mark as failed in a different way
            if ($this->attempts() >= $this->tries) {
                Log::error('SharePoint sync job exhausted all retries', [
                    'document_id' => $this->document->id,
                    'total_attempts' => $this->tries,
                ]);
            }

            // Let the queue system handle retry logic
            throw $e;
        }
    }

    private function queueThumbnailRefresh(): void
    {
        $document = $this->document->fresh();

        if ($document === null || $document->eTag === null || $document->sync_status === Document::SYNC_STATUS_FAILED) {
            return;
        }

        $wantsThumbnail = $document->shouldBeSearchable() || $document->knowledgeItemSources()->exists();

        if (! $wantsThumbnail || ! app(DocumentPreviewService::class)->needsThumbnail($document)) {
            return;
        }

        $batch = $this->batch();

        if (! $this->maintenanceCheck && $batch !== null && ! $batch->cancelled()) {
            $batch->add([new RefreshDocumentThumbnailJob($document)]);

            return;
        }

        RefreshDocumentThumbnailJob::dispatch($document);
    }

    private function queueTextExtraction(bool $synced): void
    {
        try {
            $document = $this->document->fresh();

            if ($document === null || ! $document->shouldBeSearchable() || $document->sync_status === Document::SYNC_STATUS_FAILED) {
                return;
            }

            if ($synced || ! $document->content()->exists()) {
                ExtractDocumentTextJob::dispatch($document);
            }
        } catch (\Throwable $e) {
            Log::warning('Could not queue document text extraction after SharePoint sync', [
                'document_id' => $this->document->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SharePoint sync job failed permanently', [
            'document_id' => $this->document->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);

        // Not through the job's model: a failed pass may have left a refused link on it.
        Document::query()->whereKey($this->document->getKey())->update([
            'sync_status' => Document::SYNC_STATUS_FAILED,
            'sync_error_message' => 'Job failed after '.$this->attempts().' attempts: '.$exception->getMessage(),
        ]);
    }
}
