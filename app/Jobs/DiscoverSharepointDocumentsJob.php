<?php

namespace App\Jobs;

use App\Events\RecordUpdated;
use App\Services\Documents\SharepointDocumentDiscovery;
use App\Services\Monitoring\TaskRunLog;
use App\Settings\DocumentDiscoverySettings;
use App\Support\LiveRecords;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Scheduled every 15 minutes and queued by "Tikrinti SharePoint" in Dokumentai. Runs on the
 * long-running connection: a scan can take far longer than the default queue's retry_after.
 */
class DiscoverSharepointDocumentsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** The first full listing of the archive fetches metadata for every file. */
    public int $timeout = 1800;

    public int $uniqueFor = 1800;

    /** A full listing catches deletions older than the change feed's memory. */
    private const int FULL_LISTING_EVERY_DAYS = 7;

    public function __construct(public bool $full = false)
    {
        $this->onConnection('long-running');
    }

    public function handle(SharepointDocumentDiscovery $discovery, DocumentDiscoverySettings $settings, TaskRunLog $log): void
    {
        try {
            // Decided here rather than by a second schedule, which the unique lock would silently drop.
            $lastFull = $settings->last_full_run_at;
            $full = $this->full || ($lastFull !== null && Carbon::parse($lastFull)->lt(now()->subDays(self::FULL_LISTING_EVERY_DAYS)));

            $owner = $this->job?->uuid();
            $result = $owner === null ? $discovery->run(full: $full) : $discovery->run(full: $full, lockOwner: $owner);

            if ($result->abortReason === 'mass_removal') {
                throw new RuntimeException("SharePoint discovery blocked (mass_removal): this run would mark {$result->removed} documents as removed. Check the archive and its permissions.");
            }

            if ($result->wasAborted()) {
                return;
            }

            if ($result->failed > 0) {
                Log::warning('SharePoint document discovery did not finish cleanly', $result->toArray());
            } else {
                rescue(fn () => $log->jobSucceeded(class_basename(self::class)));
            }
        } finally {
            (new RecordUpdated(LiveRecords::DOCUMENT_DISCOVERY))->send();
        }
    }

    public function failed(\Throwable $exception): void
    {
        $owner = $this->job?->uuid();

        if ($owner !== null) {
            app(SharepointDocumentDiscovery::class)->releaseOwnedLock($owner);
        }
    }
}
