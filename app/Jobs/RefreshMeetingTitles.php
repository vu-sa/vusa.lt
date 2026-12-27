<?php

namespace App\Jobs;

use App\Models\Meeting;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

/**
 * Rewrites stored meeting titles after an institution type's meeting kind changed, and reindexes
 * the ones that did change. Queued: a type can carry hundreds of institutions.
 */
class RefreshMeetingTitles implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $institutionIds
     */
    public function __construct(public array $institutionIds)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        Meeting::query()
            ->withTrashed()
            ->whereHas('institutions', fn (Builder $institutions) => $institutions->whereIn('institutions.id', $this->institutionIds))
            ->with('institutions.types')
            ->chunkById(200, function (Collection $meetings): void {
                foreach ($meetings as $meeting) {
                    DB::transaction(function () use ($meeting): void {
                        if ($meeting->refreshTitle()) {
                            // Queue with the title update, without acquiring a cache lock that can outlive a rollback.
                            Bus::dispatch(new SyncMeetingOutcomeIndex($meeting->getKey())->beforeCommit());
                        }
                    });
                }
            });
    }
}
