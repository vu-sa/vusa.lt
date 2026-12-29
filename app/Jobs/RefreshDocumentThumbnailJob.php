<?php

namespace App\Jobs;

use App\Exceptions\SharepointThrottledException;
use App\Models\Document;
use App\Services\Documents\DocumentPreviewService;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Skips DocumentSharepointLock: it only reads SharePoint, and the sync that queues it still holds the lock,
 * so on a synchronous queue the job would never run and its batch never finish.
 */
class RefreshDocumentThumbnailJob implements ShouldQueue
{
    use Batchable, Queueable;

    /**
     * A throttled request releases the job, which counts as an attempt.
     */
    public $tries = 10;

    public $timeout = 60;

    public int $maxExceptions = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public Document $document,
        public bool $force = false,
    ) {}

    public function handle(DocumentPreviewService $previews): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $document = $this->document->fresh();

        if ($document === null || (! $this->force && ! $previews->needsThumbnail($document))) {
            return;
        }

        try {
            $previews->refreshThumbnail($document);
        } catch (SharepointThrottledException $e) {
            if ($this->job !== null && $this->attempts() < $this->tries) {
                $delay = max(1, min($e->retryAfterSeconds, SharepointGraphService::MAX_THROTTLE_WAIT_SECONDS * 5));
                $this->release($delay);

                return;
            }

            throw $e;
        }
    }
}
