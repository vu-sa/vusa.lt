<?php

namespace App\Jobs;

use App\Services\Monitoring\TaskRunLog;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Unique, so heartbeats do not pile up while the workers are down. */
class QueueHeartbeat implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Shorter than the age at which a heartbeat counts as stale, in case a lock outlives its job. */
    public int $uniqueFor = 300;

    public string $heartbeat = TaskRunLog::QUEUE;

    public static function longRunning(): self
    {
        $job = new self;
        $job->heartbeat = TaskRunLog::LONG_RUNNING_QUEUE;
        $job->uniqueFor = 1200;

        return $job->onConnection('long-running');
    }

    public function uniqueId(): string
    {
        return $this->heartbeat;
    }

    public function handle(TaskRunLog $log): void
    {
        $log->beat($this->heartbeat);
    }
}
