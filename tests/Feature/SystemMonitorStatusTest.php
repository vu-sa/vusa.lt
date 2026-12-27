<?php

use App\Enums\NotificationCategory;
use App\Jobs\QueueHeartbeat;
use App\Models\MailingList;
use App\Models\NotificationDigestQueue;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Services\Mailman\HyperkittyClient;
use App\Services\Mailman\MailmanClient;
use App\Services\Monitoring\TaskRunLog;
use App\Services\ServiceProbes;
use App\Services\SystemMonitorService;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    DB::table('scheduled_task_runs')->delete();
    NotificationDigestQueue::query()->delete();

    $this->monitor = app(SystemMonitorService::class);
});

test('Mailman health shows the last complete archive fetch for each list', function (): void {
    $this->freezeSecond();
    $this->mock(MailmanClient::class)->shouldReceive('isConfigured')->andReturnTrue()->getMock()
        ->shouldReceive('ping')->andReturn(2);
    $this->mock(HyperkittyClient::class)->shouldReceive('isConfigured')->andReturnTrue()->getMock()
        ->shouldReceive('ping')->once();
    $list = MailingList::factory()->for(Tenant::main())->create([
        'address' => 'archive-pending@konf.vusa.lt',
        'archive_fetched_at' => now()->subDay(),
        'archive_pending_messages' => [['message_id_hash' => 'FAILED']],
    ]);
    $healthy = MailingList::factory()->for(Tenant::main())->create([
        'address' => 'archive-ok@konf.vusa.lt',
        'archive_fetched_at' => now(),
    ]);

    $status = $this->monitor->getMailmanStatus();
    $archives = collect($status['archive_lists'])->keyBy('address');

    expect($status['status'])->toBe('warning')
        ->and($archives[$list->address])->toMatchArray(['last_successful_fetch' => now()->subDay()->toIso8601String(), 'pending_messages' => 1])
        ->and($archives[$healthy->address])->toMatchArray(['last_successful_fetch' => now()->toIso8601String(), 'pending_messages' => 0]);
});

describe('scheduler status', function (): void {
    test('reports an error when the scheduler has never reported in', function (): void {
        $status = $this->monitor->getSchedulerStatus();

        expect($status['status'])->toBe('error')
            ->and($status['running'])->toBeFalse()
            ->and($status['last_run'])->toBeNull();
    });

    test('reports healthy on a fresh heartbeat', function (): void {
        recordBeat(TaskRunLog::SCHEDULER);

        $status = $this->monitor->getSchedulerStatus();

        expect($status['status'])->toBe('healthy')
            ->and($status['running'])->toBeTrue();
    });

    test('warns when the heartbeat is stale', function (): void {
        recordBeat(TaskRunLog::SCHEDULER, now()->subMinutes(30));

        expect($this->monitor->getSchedulerStatus()['status'])->toBe('warning');
    });

    test('errors when the heartbeat is long gone', function (): void {
        recordBeat(TaskRunLog::SCHEDULER, now()->subDays(3));

        $status = $this->monitor->getSchedulerStatus();

        expect($status['status'])->toBe('error')
            ->and($status['running'])->toBeFalse();
    });
});

describe('queue status', function (): void {
    test('reports an error until a worker has processed the heartbeat job', function (): void {
        expect($this->monitor->getQueueStatus()['status'])->toBe('error');
    });

    test('is healthy once a worker has run the heartbeat job', function (): void {
        (new QueueHeartbeat)->handle(new TaskRunLog);

        expect($this->monitor->getQueueStatus()['status'])->toBe('healthy');
    });

    test('warns when no job has been processed for over ten minutes', function (): void {
        recordBeat(TaskRunLog::QUEUE, now()->subMinutes(11));

        expect($this->monitor->getQueueStatus()['status'])->toBe('warning');
    });
});

describe('long-running queue status', function (): void {
    test('allows for one long job before it warns', function (int $minutes, string $status): void {
        recordBeat(TaskRunLog::LONG_RUNNING_QUEUE, now()->subMinutes($minutes));

        expect($this->monitor->getLongRunningQueueStatus()['status'])->toBe($status);
    })->with([[44, 'healthy'], [46, 'warning'], [121, 'error']]);

    test('its heartbeat goes to its own worker', function (): void {
        $job = QueueHeartbeat::longRunning();
        $job->handle(new TaskRunLog);

        expect($job->connection)->toBe('long-running')
            ->and($job->uniqueId())->not->toBe((new QueueHeartbeat)->uniqueId())
            ->and($this->monitor->getLongRunningQueueStatus()['status'])->toBe('healthy')
            ->and($this->monitor->getQueueStatus()['status'])->toBe('error');
    });
});

describe('reverb status', function (): void {
    beforeEach(function (): void {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 6001, 'scheme' => 'http'],
        ]);
        Http::preventStrayRequests();
    });

    test('is healthy when the Reverb server answers its up endpoint', function (): void {
        Http::fake(['http://127.0.0.1:6001/up' => Http::response('', 200)]);

        expect(app(ServiceProbes::class)->reverbStatus()['status'])->toBe('healthy');
    });

    test('errors when the Reverb server answers with a failure', function (): void {
        Http::fake(['http://127.0.0.1:6001/up' => Http::response('', 502)]);

        expect(app(ServiceProbes::class)->reverbStatus()['status'])->toBe('error');
    });

    test('errors when the Reverb server is unreachable', function (): void {
        Http::fake(['http://127.0.0.1:6001/up' => Http::failedConnection()]);

        expect(app(ServiceProbes::class)->reverbStatus()['status'])->toBe('error');
    });

    test('is not probed when broadcasting does not go through Reverb', function (): void {
        config(['broadcasting.default' => 'null']);
        Http::fake();

        expect(app(ServiceProbes::class)->reverbStatus()['status'])->toBe('disabled');
        Http::assertNothingSent();
    });
});

describe('digest status', function (): void {
    test('an empty queue is healthy', function (): void {
        $status = $this->monitor->getDigestStatus();

        expect($status['status'])->toBe('healthy')
            ->and($status['pending_items'])->toBe(0);
    });

    test('a recent backlog is healthy', function (): void {
        makeQueueItem(hoursOld: 2);

        $status = $this->monitor->getDigestStatus();

        expect($status['status'])->toBe('healthy')
            ->and($status['pending_items'])->toBe(1)
            ->and($status['users_waiting'])->toBe(1);
    });

    test('a day-old backlog warns', function (): void {
        makeQueueItem(hoursOld: 30);

        expect($this->monitor->getDigestStatus()['status'])->toBe('warning');
    });

    test('a stale backlog errors', function (): void {
        makeQueueItem(hoursOld: 24 * 30);

        $status = $this->monitor->getDigestStatus();

        expect($status['status'])->toBe('error')
            ->and($status['oldest_age_hours'])->toBeGreaterThan(72);
    });
});

function recordBeat(string $name, ?CarbonInterface $at = null): void
{
    DB::table('scheduled_task_runs')->insert(['name' => $name, 'last_success_at' => ($at ?? now())->copy()->utc()]);
}

/**
 * Create a digest queue item backdated by the given number of hours.
 */
function makeQueueItem(int $hoursOld): NotificationDigestQueue
{
    $user = User::factory()->create();

    $item = NotificationDigestQueue::create([
        'user_id' => $user->id,
        'notification_class' => TaskAssignedNotification::class,
        'category' => NotificationCategory::Task->value,
        'data' => ['title' => 'T', 'body' => 'B', 'url' => '/t', 'icon' => '📌'],
    ]);

    $item->forceFill(['created_at' => now()->subHours($hoursOld)])->saveQuietly();

    return $item;
}
