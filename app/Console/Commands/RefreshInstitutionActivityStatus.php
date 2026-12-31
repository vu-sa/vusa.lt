<?php

namespace App\Console\Commands;

use App\Models\Institution;
use App\Services\Monitoring\MaintenanceRunLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Re-index every institution so its `activity_status` search field follows the calendar.
 *
 * The status drifts with time alone — an institution turns overdue without anything being
 * saved — so the meeting and check-in hooks (SyncInstitutionActivityIndex) cannot keep it true.
 */
#[Description('Re-index institutions so their activity status in admin search is current')]
#[Signature('institutions:refresh-activity-status {--maintenance-run= : Dashboard run ID}')]
class RefreshInstitutionActivityStatus extends Command
{
    public function handle(): int
    {
        $query = Institution::query()->withSearchableRelations();
        $run = $this->option('maintenance-run');

        if (is_string($run)) {
            $total = $query->count();
            $completed = 0;
            $runs = app(MaintenanceRunLog::class);
            $runs->progress($run, 'institutions', $completed, $total);
            $query->chunkById(100, function ($institutions) use ($runs, $run, $total, &$completed): void {
                $institutions->searchableSync();
                $completed += $institutions->count();
                $runs->progress($run, 'institutions', $completed, max($total, $completed));
            });
        } else {
            $query->chunkById(100, fn ($institutions) => $institutions->searchable());
        }

        $this->info('Institution activity status re-indexed.');

        return self::SUCCESS;
    }
}
