<?php

use App\Listeners\RecordTaskRuns;
use App\Models\Tenant;
use App\Notifications\SystemFailureNotification;
use App\Notifications\TaskOverdueNotification;
use App\Services\Monitoring\TaskRunLog;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Scheduling\CacheEventMutex;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\ScheduledTaskSkipReason;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo('2026-12-28 10:00:00');
    Notification::fake();
    $this->admin = makeAdminUser();
    $this->log = app(TaskRunLog::class);
});

function scheduledTask(string $name = 'nightly', string $cron = '0 2 * * *', int $exitCode = 0): Event
{
    $task = new Event(app(CacheEventMutex::class), 'artisan example', config('app.timezone'));
    $task->cron($cron)->name($name);
    $task->exitCode = $exitCode;

    return $task;
}

function failTask(Event $task): void
{
    $task->exitCode = 1;
    event(new ScheduledTaskFinished($task, 0.1));
    event(new ScheduledTaskFailed($task, new RuntimeException('Exit code 1')));
}

function queuedJob(string $class = 'ExampleJob'): Job
{
    $job = Mockery::mock(Job::class);
    $job->allows(['resolveName' => $class, 'payload' => []]);

    return $job;
}

function failJob(string $class): void
{
    event(new JobFailed('database', queuedJob($class), new RuntimeException('Job broke')));
}

test('a failed task alerts super admins once a day, says why, and clears on success', function (): void {
    $reader = makeUser(Tenant::factory()->create())->givePermissionTo('roles.read.*');
    $output = tempnam(sys_get_temp_dir(), 'task');
    file_put_contents($output, 'Disk is full');
    $task = scheduledTask();
    $task->output = $output;

    failTask($task);
    failTask($task);

    expect($this->log->problems())->toHaveCount(1)
        ->and($this->log->problems()[0])->toMatchArray(['name' => 'nightly', 'state' => 'failing', 'error' => 'Disk is full']);
    Notification::assertSentToTimes($this->admin, SystemFailureNotification::class, 1);
    Notification::assertNotSentTo($reader, SystemFailureNotification::class);

    $this->travel(1)->days();
    failTask($task);
    Notification::assertSentToTimes($this->admin, SystemFailureNotification::class, 2);

    event(new ScheduledTaskFinished(scheduledTask(), 0.1));
    expect($this->log->problems())->toBe([]);
    unlink($output);
});

test('a task that runs every few minutes alerts on the third failure in a row', function (): void {
    $task = scheduledTask('sweep', '*/5 * * * *');

    failTask($task);
    failTask($task);
    Notification::assertNothingSent();
    expect($this->log->problems())->toBe([]);

    failTask($task);
    Notification::assertSentToTimes($this->admin, SystemFailureNotification::class, 1);
});

test('a run skipped over a held lock is not a success', function (): void {
    $task = scheduledTask();
    $task->skippedBecauseOverlapping = true;

    event(new ScheduledTaskFinished($task, 0.0));

    expect($this->log->problems()[0]['state'])->toBe('skipped')
        ->and($this->log->problems()[0]['last_success'])->toBeNull();
    Notification::assertSentTo($this->admin, SystemFailureNotification::class);
});

test('a lock held by an earlier run counts as a skip, and a frequent task alerts after an hour of them', function (): void {
    $held = scheduledTask('nightly')->withoutOverlapping(60);
    $held->mutex->create($held);
    $frequent = scheduledTask('sweep', '*/5 * * * *')->withoutOverlapping(60);
    $frequent->mutex->create($frequent);

    event(new ScheduledTaskSkipped($held, ScheduledTaskSkipReason::ConditionNotMet));
    event(new ScheduledTaskSkipped(scheduledTask('staging-only'), ScheduledTaskSkipReason::ConditionNotMet));
    foreach (range(1, 11) as $skip) {
        event(new ScheduledTaskSkipped($frequent, ScheduledTaskSkipReason::ConditionNotMet));
    }
    expect(array_column($this->log->problems(), 'state', 'name'))->toBe(['nightly' => 'skipped']);

    event(new ScheduledTaskSkipped($frequent, ScheduledTaskSkipReason::ConditionNotMet));
    expect(array_column($this->log->problems(), 'name'))->toBe(['nightly', 'sweep']);
});

test('a heartbeat keeps its age through the hour that repeats when summer time ends', function (): void {
    $this->travelTo(Date::parse('2027-10-31 01:30:00', 'UTC'));
    $this->log->beat(TaskRunLog::SCHEDULER);

    expect((int) $this->log->lastBeat(TaskRunLog::SCHEDULER)->diffInSeconds(now()))->toBe(0);
});

test('a background task is judged by its own exit code, and a foreground task sharing its lock is left alone', function (): void {
    $background = scheduledTask('reconcile', exitCode: 1);
    $background->runInBackground();
    $foreground = scheduledTask('sweep', exitCode: 1);

    event(new ScheduledTaskFinished($background, 0.0));
    expect($this->log->problems())->toBe([]);

    event(new ScheduledBackgroundTaskFinished($background));
    event(new ScheduledBackgroundTaskFinished($foreground));

    expect(array_column($this->log->problems(), 'name'))->toBe(['reconcile']);
});

test('a task that stops running is late after its next slot, and forgotten once unscheduled', function (): void {
    event(new ScheduledTaskFinished(scheduledTask(), 0.1));

    $this->travelTo('2026-12-29 02:59:00');
    expect($this->log->problems())->toBe([]);
    $this->travelTo('2026-12-29 03:01:00');
    expect($this->log->problems()[0]['state'])->toBe('late');

    $this->log->forgetUnscheduled(['another']);
    expect($this->log->problems())->toBe([])
        ->and($this->log->lastBeat(TaskRunLog::SCHEDULER))->not->toBeNull();
});

test('a failed job alerts and leaves the list after a week', function (): void {
    failJob(TaskOverdueNotification::class);

    Notification::assertSentTo($this->admin, SystemFailureNotification::class);
    expect($this->log->problems()[0])->toMatchArray(['name' => 'TaskOverdueNotification', 'error' => 'Job broke']);

    $this->travel(8)->days();
    expect($this->log->problems())->toBe([]);
});

test('a failing alert does not send another alert', function (): void {
    failJob(SystemFailureNotification::class);

    Notification::assertNothingSent();
    expect($this->log->problems())->toHaveCount(1);
});

test('findings reported elsewhere are not failures', function (): void {
    failTask(scheduledTask('check-ex-officio-integrity'));

    Notification::assertNothingSent();
    expect($this->log->problems())->toBe([]);
});

test('any job on the long-running connection counts as a sign of life', function (): void {
    DB::table('scheduled_task_runs')->delete();

    event(new JobProcessing('database', queuedJob()));
    expect($this->log->lastBeat(TaskRunLog::LONG_RUNNING_QUEUE))->toBeNull();

    event(new JobProcessing('long-running', queuedJob()));
    expect($this->log->lastBeat(TaskRunLog::LONG_RUNNING_QUEUE))->not->toBeNull();
});

test('a broken log never breaks the scheduler', function (): void {
    $this->mock(TaskRunLog::class)->allows('failed')->andThrow(new RuntimeException('Table missing'));

    app(RecordTaskRuns::class)->failed(new ScheduledTaskFailed(scheduledTask(), new RuntimeException('Exit code 1')));

    Notification::assertNothingSent();
});
