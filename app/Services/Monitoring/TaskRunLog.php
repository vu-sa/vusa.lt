<?php

namespace App\Services\Monitoring;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Outcome of the latest runs of scheduled tasks, queued jobs and heartbeats, one row per name.
 * In the database, not the cache: every deploy flushes the cache.
 */
class TaskRunLog
{
    public const string SCHEDULER = 'heartbeat:scheduler';

    public const string QUEUE = 'heartbeat:queue';

    public const string LONG_RUNNING_QUEUE = 'heartbeat:long-running';

    public const string TASK_PREFIX = 'task:';

    public const string JOB_PREFIX = 'job:';

    /** How long a failed job stays listed if it has no recorded success. */
    private const int JOB_FAILURE_VISIBLE_DAYS = 7;

    public function beat(string $name): void
    {
        $this->table()->upsert([['name' => $name, 'last_success_at' => now('UTC')]], ['name'], ['last_success_at']);
    }

    public function lastBeat(string $name): ?Carbon
    {
        $beat = $this->table()->where('name', $name)->value('last_success_at');

        return $this->parse($beat);
    }

    public function succeeded(string $name, CarbonInterface $lateAfter): void
    {
        $values = ['last_success_at' => now('UTC'), 'late_after' => $lateAfter->copy()->utc(), 'consecutive_failures' => 0, 'consecutive_skips' => 0, 'last_error' => null];

        $this->table()->upsert([['name' => $name, ...$values]], ['name'], array_keys($values));
    }

    public function jobSucceeded(string $name): void
    {
        $this->table()->where('name', self::JOB_PREFIX.$name)->update([
            'last_success_at' => now('UTC'),
            'consecutive_failures' => 0,
            'last_error' => null,
        ]);
    }

    /** @return bool whether the failure is worth an alert */
    public function failed(string $name, string $error, int $alertAfter = 1): bool
    {
        return $this->countUp($name, 'consecutive_failures', $alertAfter, [
            'alert_after' => $alertAfter,
            'last_failure_at' => now('UTC'),
            'last_error' => mb_substr(mb_scrub($error), -2000),
        ]);
    }

    /** @return bool whether the skip is worth an alert */
    public function skipped(string $name, int $alertAfter = 1): bool
    {
        return $this->countUp($name, 'consecutive_skips', $alertAfter, ['skip_alert_after' => $alertAfter]);
    }

    /**
     * Forget tasks that were renamed or removed from the schedule, which would stay late for good.
     *
     * @param  list<string>  $scheduled  names without the prefix
     */
    public function forgetUnscheduled(array $scheduled): void
    {
        $this->table()
            ->where('name', 'like', self::TASK_PREFIX.'%')
            ->whereNotIn('name', array_map(fn (string $name): string => self::TASK_PREFIX.$name, $scheduled))
            ->delete();
    }

    /**
     * @return list<array{name: string, state: 'failing'|'skipped'|'late', last_success: string|null, last_failure: string|null, error: string|null}>
     */
    public function problems(): array
    {
        return array_values($this->table()
            ->where(fn (Builder $query) => $query->where('name', 'like', self::TASK_PREFIX.'%')->orWhere('name', 'like', self::JOB_PREFIX.'%'))
            ->orderBy('name')
            ->get()
            ->map(function (object $run): ?array {
                $state = $this->stateOf($run);

                return $state === null ? null : [
                    'name' => str($run->name)->after(':')->toString(),
                    'state' => $state,
                    'last_success' => $this->parse($run->last_success_at)?->toISOString(),
                    'last_failure' => $this->parse($run->last_failure_at)?->toISOString(),
                    'error' => $run->last_error,
                ];
            })
            ->filter()
            ->all());
    }

    private function stateOf(object $run): ?string
    {
        if (str_starts_with($run->name, self::JOB_PREFIX)) {
            return $run->consecutive_failures > 0 && $this->parse($run->last_failure_at)?->gt(now()->subDays(self::JOB_FAILURE_VISIBLE_DAYS)) ? 'failing' : null;
        }

        return match (true) {
            $run->consecutive_failures >= $run->alert_after => 'failing',
            $run->consecutive_skips >= $run->skip_alert_after => 'skipped',
            $this->parse($run->late_after)?->isPast() === true => 'late',
            default => null,
        };
    }

    /** @param  array<string, mixed>  $values */
    private function countUp(string $name, string $column, int $alertAfter, array $values): bool
    {
        $this->table()->insertOrIgnore(['name' => $name]);
        $this->table()->where('name', $name)->increment($column, 1, $values);

        return (int) $this->table()->where('name', $name)->value($column) >= $alertAfter;
    }

    /** Stored in UTC: local time repeats an hour when summer time ends. */
    private function parse(?string $time): ?Carbon
    {
        return $time === null ? null : Carbon::parse($time, 'UTC')->setTimezone(config('app.timezone'));
    }

    private function table(): Builder
    {
        return DB::table('scheduled_task_runs');
    }
}
