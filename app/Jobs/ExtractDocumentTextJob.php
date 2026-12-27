<?php

namespace App\Jobs;

use App\Exceptions\SharepointThrottledException;
use App\Models\Document;
use App\Services\Documents\DocumentTextService;
use App\Services\Sharepoint\SharepointGraphService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Extracts a published document's text from SharePoint and upserts it into Typesense.
 * Intentionally skips DocumentSharepointLock: it only reads SharePoint and must not block link/revocation jobs.
 */
class ExtractDocumentTextJob implements ShouldQueue
{
    use Batchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Job-level tries override a long-running worker's `--tries=1`.
     * Throttle releases count as attempts, so `$maxExceptions` caps real failures separately.
     */
    public int $tries = 5;

    public int $maxExceptions = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    public int $timeout = 180;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public Document $document,
        public bool $force = false,
    ) {
        $this->onConnection('long-running');
    }

    public function handle(DocumentTextService $service): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $document = $this->document->fresh();

        if ($document === null || ! $document->shouldBeSearchable()) {
            return;
        }

        try {
            $result = $service->extract($document, $this->force);
        } catch (SharepointThrottledException $e) {
            if ($this->job !== null && $this->attempts() < $this->tries) {
                $delay = max(1, min($e->retryAfterSeconds, SharepointGraphService::MAX_THROTTLE_WAIT_SECONDS * 5));
                $this->release($delay);

                return;
            }

            throw $e;
        }

        if (! $result->textChanged && $this->attempts() <= 1) {
            return;
        }

        // Re-check fresh publication state after the slow download/extraction so a hidden document is never indexed.
        $fresh = $document->fresh();

        if ($fresh === null || ! $fresh->shouldBeSearchable()) {
            return;
        }

        $fresh->setRelation('content', $result->content);
        $fresh->searchable();
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Document text extraction job failed', [
            'document_id' => $this->document->getKey(),
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);

        if (Document::query()->whereKey($this->document->getKey())->exists()) {
            app(DocumentTextService::class)->recordFailure($this->document, $exception);
        }
    }
}
