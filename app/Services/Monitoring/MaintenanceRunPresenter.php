<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;

class MaintenanceRunPresenter
{
    /** @return list<array{id: string, action: string, state: string, stage: string|null, completed: int|null, total: int|null, failed: int|null, queued_at: string, finished_at: string|null}> */
    public static function recent(MaintenanceRunLog $log): array
    {
        $active = $log->query()->whereNull('finished_at')->orderByDesc('queued_at')->get();
        $recent = $log->query()->whereNotNull('finished_at')->orderByDesc('finished_at')->limit(10)->get();
        $runs = [];

        foreach ($active->concat($recent)->unique('id') as $run) {
            $batch = $run->finished_at === null && $run->batch_id !== null ? Bus::findBatch($run->batch_id) : null;
            $counts = $batch === null ? null : MaintenanceRunLog::batchCounts($batch);
            $runs[] = [
                'id' => $run->id,
                'action' => $run->action,
                'state' => $run->state,
                'stage' => $run->stage,
                'completed' => $counts['completed'] ?? $run->completed,
                'total' => $counts['total'] ?? $run->total,
                'failed' => $counts['failed'] ?? $run->failed,
                'queued_at' => Carbon::parse($run->queued_at, 'UTC')->toISOString(),
                'finished_at' => $run->finished_at === null ? null : Carbon::parse($run->finished_at, 'UTC')->toISOString(),
            ];
        }

        return $runs;
    }
}
