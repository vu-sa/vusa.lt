<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncStaleDocumentsJob implements ShouldBeUnique, ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    private const int REFRESH_CYCLE_DAYS = 14;

    private const int STALE_AFTER_DAYS = 7;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 1;

    /**
     * Only selects and dispatches; it must finish well inside the queue's retry_after.
     */
    public $timeout = 60;

    public int $uniqueFor = 300;

    /**
     * @param  int  $spacingMilliseconds  delay between the per-document jobs, so SharePoint sees a trickle, not a burst
     */
    public function __construct(
        public int $spacingMilliseconds = 500,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $totalPublished = $this->refreshable()->count();
        $documentsToRefresh = $this->documentsToRefresh();

        foreach ($documentsToRefresh->values() as $index => $document) {
            SyncDocumentFromSharePointJob::dispatch($document)
                ->delay(now()->addMilliseconds($index * $this->spacingMilliseconds));
        }

        Log::info('Completed rolling document refresh dispatch', [
            'total_published' => $totalPublished,
            'daily_quota' => $this->dailyQuota($totalPublished),
            'dispatched' => $documentsToRefresh->count(),
        ]);
    }

    /**
     * Today's share of the cycle; the command's dry run reports the same selection.
     *
     * @return Collection<int, Document>
     */
    public function documentsToRefresh(): Collection
    {
        $dailyQuota = $this->dailyQuota($this->refreshable()->count());

        return $dailyQuota > 0 ? $this->getDocumentsForRefresh($dailyQuota) : new Collection;
    }

    private function dailyQuota(int $totalPublished): int
    {
        return (int) ceil($totalPublished / self::REFRESH_CYCLE_DAYS);
    }

    /**
     * @return Collection<int, Document>
     */
    private function getDocumentsForRefresh(int $dailyQuota): Collection
    {
        $criticalCutoff = now()->subDays(self::REFRESH_CYCLE_DAYS)->toDateTimeString();
        $staleCutoff = now()->subDays(self::STALE_AFTER_DAYS);

        return $this->eligibleForRefresh()
            ->where(function (Builder $query) use ($staleCutoff): void {
                $query->whereNull('checked_at')
                    ->orWhere('checked_at', '<=', $staleCutoff)
                    ->orWhere('sync_status', Document::SYNC_STATUS_SYNCING)
                    ->orWhere(fn (Builder $query) => $query
                        ->where('sync_status', Document::SYNC_STATUS_FAILED)
                        ->where('sync_attempts', '>', 5));
            })
            // Critical band precedes 7-14 day documents so unlinked files still get reached instead of starving.
            ->orderByRaw('CASE WHEN checked_at IS NULL OR checked_at < ? THEN 0 ELSE 1 END', [$criticalCutoff])
            ->orderByRaw('CASE WHEN anonymous_url IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByRaw('CASE WHEN checked_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('checked_at', 'asc')
            ->orderBy('id', 'asc')
            ->limit($dailyQuota)
            ->get();
    }

    /**
     * Only published documents keep a public link to verify; discovery keeps the rest current.
     *
     * @return Builder<Document>
     */
    private function refreshable(): Builder
    {
        return Document::query()
            ->where('status', DocumentStatus::Published)
            ->whereNull('removed_from_sharepoint_at');
    }

    /** @return Builder<Document> */
    private function eligibleForRefresh(): Builder
    {
        return $this->refreshable()
            ->withoutActiveSharepointSync()
            ->sharepointRetryDue()
            ->where(function (Builder $query): void {
                $query->where('sync_status', '!=', Document::SYNC_STATUS_FAILED)
                    ->orWhere('sync_attempts', '<', 3)
                    ->orWhereNull('last_sync_attempt_at')
                    ->orWhere('last_sync_attempt_at', '<=', now()->subHours(6));
            });
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Rolling document refresh job failed', [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
            'refresh_strategy' => '14-day rolling cycle',
        ]);
    }
}
