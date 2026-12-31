<?php

namespace App\Services\Monitoring;

use App\Enums\SystemMaintenanceAction;
use App\Models\User;
use Illuminate\Bus\Batch;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MaintenanceRunLog
{
    /** @return array{id: string, created: bool} */
    public function enqueue(SystemMaintenanceAction $action, User $user): array
    {
        do {
            $id = (string) Str::uuid();
            try {
                $this->query()->insert([
                    'id' => $id,
                    'action' => $action->value,
                    'active_action' => $action->value,
                    'started_by' => $user->getKey(),
                    'state' => 'queued',
                    'queued_at' => now('UTC'),
                ]);

                return ['id' => $id, 'created' => true];
            } catch (UniqueConstraintViolationException) {
                $existing = $this->query()->where('active_action', $action->value)->value('id');
            }
        } while ($existing === null);

        return ['id' => $existing, 'created' => false];
    }

    public function start(string $id): bool
    {
        return $this->query()->where('id', $id)->where('state', 'queued')->update([
            'state' => 'running',
            'started_at' => now('UTC'),
        ]) === 1;
    }

    public function progress(string $id, string $stage, int $completed, int $total): void
    {
        $this->query()->where('id', $id)->where('state', 'running')->update([
            'stage' => $stage,
            'completed' => $completed,
            'total' => $total,
        ]);
    }

    public function attachBatch(string $id, Batch $batch): void
    {
        $this->query()->where('id', $id)->where('state', 'running')->update(['batch_id' => $batch->id]);
    }

    public function finish(string $id, string $state, ?Batch $batch = null, ?string $expectedState = null): void
    {
        $query = $this->query()->where('id', $id)->whereNull('finished_at');
        if ($expectedState !== null) {
            $query->where('state', $expectedState);
        }

        $query->update([
            'state' => $state,
            'active_action' => null,
            'finished_at' => now('UTC'),
            ...($batch === null ? [] : self::batchCounts($batch)),
        ]);
    }

    /** @return array{completed: int, total: int, failed: int} */
    public static function batchCounts(Batch $batch): array
    {
        return [
            'completed' => min($batch->totalJobs, $batch->processedJobs() + count($batch->failedJobIds)),
            'total' => $batch->totalJobs,
            'failed' => count($batch->failedJobIds),
        ];
    }

    public function finishBatch(string $id, Batch $batch): void
    {
        $state = match (true) {
            $batch->cancelled() => 'interrupted',
            $batch->failedJobs > 0 => 'failed',
            default => 'completed',
        };

        $this->finish($id, $state, $batch);
    }

    public function reconcile(): void
    {
        foreach ($this->query()->whereNull('finished_at')->get() as $run) {
            $batch = $run->batch_id === null ? null : Bus::findBatch($run->batch_id);
            if ($batch !== null && ($batch->cancelled() || ($batch->totalJobs > 0 && self::batchCounts($batch)['completed'] === $batch->totalJobs))) {
                $this->finishBatch($run->id, $batch);

                continue;
            }

            $expired = match (true) {
                $run->state === 'queued' => $run->queued_at <= now('UTC')->subDay()->toDateTimeString(),
                $run->batch_id !== null => $run->started_at <= now('UTC')->subDay()->toDateTimeString(),
                default => $run->started_at <= now('UTC')->subMinutes(40)->toDateTimeString(),
            };

            if ($expired) {
                $batch?->cancel();
                $this->finish($run->id, 'interrupted', $batch, $run->state);
            }
        }

        $this->query()->where('finished_at', '<', now('UTC')->subDays(30))->delete();
    }

    public function query(): Builder
    {
        return DB::table('system_maintenance_runs');
    }
}
