<?php

namespace App\Listeners;

use App\Actions\Notifications\NotifySystemFailure;
use App\Notifications\SystemFailureNotification;
use App\Services\Monitoring\TaskRunLog;
use Closure;
use Cron\CronExpression;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Keeps the outcome of scheduled tasks and queued jobs, and tells super admins when one fails.
 * Without it a failure only reaches the log. Nothing here may throw: it runs inside the scheduler and the workers.
 */
class RecordTaskRuns
{
    /** Fails on purpose when it finds something; the status page has its own check for that. */
    private const array REPORTED_ELSEWHERE = ['check-ex-officio-integrity'];

    /** A single blip of a task that runs again within minutes is not worth an email. */
    private const int FREQUENT_TASK_ALERT_AFTER = 3;

    private const int LATE_GRACE_MINUTES = 60;

    public function __construct(private readonly TaskRunLog $log) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(ScheduledTaskFinished::class, [self::class, 'finished']);
        $events->listen(ScheduledTaskSkipped::class, [self::class, 'skipped']);
        $events->listen(ScheduledTaskFailed::class, [self::class, 'failed']);
        $events->listen(ScheduledBackgroundTaskFinished::class, [self::class, 'backgroundFinished']);
        $events->listen(JobFailed::class, [self::class, 'jobFailed']);
        $events->listen([JobProcessing::class, JobProcessed::class], [self::class, 'longRunningWorkerSeen']);
    }

    public function finished(ScheduledTaskFinished $event): void
    {
        $task = $event->task;

        $this->guard(function () use ($task): void {
            // The lock was taken between the scheduler's check and the run.
            if ($task->skippedBecauseOverlapping) {
                $this->recordSkip($task);
            } elseif (! $task->runInBackground && $task->exitCode === 0) {
                $this->succeeded($task);
            }
        });
    }

    /** Other conditions, such as the environment, skip a task on purpose. */
    public function skipped(ScheduledTaskSkipped $event): void
    {
        $task = $event->task;

        $this->guard(function () use ($task): void {
            if ($task->withoutOverlapping && $task->mutex->exists($task)) {
                $this->recordSkip($task);
            }
        });
    }

    public function failed(ScheduledTaskFailed $event): void
    {
        $this->guard(fn () => $this->recordFailure($event->task, $event->exception->getMessage()));
    }

    public function backgroundFinished(ScheduledBackgroundTaskFinished $event): void
    {
        $task = $event->task;

        // Laravel matches by lock name, so a foreground task sharing the lock is reported here as well.
        if (! $task->runInBackground) {
            return;
        }

        $this->guard(fn () => $task->exitCode === 0
            ? $this->succeeded($task)
            : $this->recordFailure($task, "Exit code {$task->exitCode}"));
    }

    public function jobFailed(JobFailed $event): void
    {
        if ($event->job instanceof SyncJob) {
            return;
        }

        $this->guard(function () use ($event): void {
            $class = $event->job->resolveName();
            $name = class_basename($class);
            $alert = $this->log->failed(TaskRunLog::JOB_PREFIX.$name, $event->exception->getMessage());

            if ($alert && $class !== SystemFailureNotification::class) {
                NotifySystemFailure::execute($name);
            }
        });
    }

    /** Any job counts, so a long backfill in front of the heartbeat job does not look like a dead worker. */
    public function longRunningWorkerSeen(JobProcessing|JobProcessed $event): void
    {
        if ($event->connectionName === 'long-running' && ! $event->job instanceof SyncJob) {
            $this->guard(fn () => $this->log->beat(TaskRunLog::LONG_RUNNING_QUEUE));
        }
    }

    private function recordFailure(ScheduledEvent $task, string $error): void
    {
        if (in_array($this->name($task), self::REPORTED_ELSEWHERE, true)) {
            $this->succeeded($task);

            return;
        }

        $this->alertIf($this->log->failed($this->key($task), $this->output($task) ?? $error, $this->alertAfter($task)), $task);
    }

    private function recordSkip(ScheduledEvent $task): void
    {
        // One long run holds back several short ones, so a frequent task is stuck only after an hour.
        $alertAfter = (int) max(1, ceil(60 / $this->minutesBetweenRuns($task)));

        $this->alertIf($this->log->skipped($this->key($task), $alertAfter), $task);
    }

    private function succeeded(ScheduledEvent $task): void
    {
        $this->log->succeeded($this->key($task), $this->nextRun($task)->addMinutes(self::LATE_GRACE_MINUTES));
    }

    private function alertIf(bool $alert, ScheduledEvent $task): void
    {
        if ($alert) {
            NotifySystemFailure::execute($this->name($task));
        }
    }

    private function alertAfter(ScheduledEvent $task): int
    {
        return $this->minutesBetweenRuns($task) < 60 ? self::FREQUENT_TASK_ALERT_AFTER : 1;
    }

    private function minutesBetweenRuns(ScheduledEvent $task): float
    {
        return max(1, $this->nextRun($task)->diffInMinutes($this->nextRun($task, 1), absolute: true));
    }

    private function nextRun(ScheduledEvent $task, int $skip = 0): Carbon
    {
        $timezone = $task->timezone ?? config('app.timezone');

        return Carbon::instance(new CronExpression($task->expression)->getNextRunDate(now(), $skip, timeZone: (string) $timezone))
            ->setTimezone(config('app.timezone'));
    }

    /** The end of the command's own output, where it says why it failed. */
    private function output(ScheduledEvent $task): ?string
    {
        if ($task->output === $task->getDefaultOutput() || ! is_file($task->output)) {
            return null;
        }

        $output = trim((string) file_get_contents($task->output, offset: max(0, filesize($task->output) - 2000)));

        return $output === '' ? null : $output;
    }

    private function key(ScheduledEvent $task): string
    {
        return TaskRunLog::TASK_PREFIX.$this->name($task);
    }

    private function name(ScheduledEvent $task): string
    {
        return $task->description ?? $task->getSummaryForDisplay();
    }

    private function guard(Closure $record): void
    {
        try {
            $record();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
