<?php

use App\Enums\SystemMaintenanceAction;
use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\RunSystemMaintenance;
use App\Jobs\SyncDocumentFromSharePointJob;
use App\Models\Activity;
use App\Models\DailyListMetric;
use App\Models\Document;
use App\Models\Institution;
use App\Models\Tenant;
use App\Services\Monitoring\MaintenanceRunLog;
use App\Services\Monitoring\MaintenanceRunPresenter;
use App\Services\Monitoring\TaskRunLog;
use App\Services\SystemMonitorService;
use App\Settings\KeyExpirySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->user->assignRole(config('permission.super_admin_role_name'));
});

describe('SystemStatus: Authentication & Authorization', function (): void {
    test('requires authentication to access system status page', function (): void {
        $this->get('/mano/system-status')
            ->assertRedirect('/login');
    });

    test('system status page returns Inertia response', function (): void {
        asUserWithInertia($this->user)->get('/mano/system-status')
            ->assertOk()
            ->assertHeader('X-Inertia', 'true');
    });
});

describe('SystemStatus: Page Content', function (): void {
    test('system status page includes required status data', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];

        expect($props)->toHaveKeys(['status', 'lastUpdated', 'deviceMetrics', 'listMetrics'])
            ->and($props['status'])->toHaveKeys(['redis', 'database', 'cache', 'integrations', 'system'])
            ->and($props['deviceMetrics'])->toHaveKeys(['records', 'summary'])
            ->and($props['listMetrics'])->toHaveKeys(['days', 'total', 'records']);
    });

    test('a super admin sees expired keys in the status snapshot', function (): void {
        app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2024-01-01'])->save();

        asUserWithInertia($this->user)->get(route('systemStatus'))->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('status.key_expiry.status', 'error')
                ->where('status.key_expiry.details.0.key', __('settings.key_expiry.microsoft_login')));
    });

    test('monitored sites load after the page, and are absent without a key', function (): void {
        Cache::forget('uptimerobot.monitors');
        asUserWithInertia($this->user)->get(route('systemStatus'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('externalSites', null));

        config(['services.uptimerobot.api_key' => 'read-only-key']);
        Http::fake([
            'api.uptimerobot.com/v3/monitors/1/stats/uptime*' => Http::response(['uptime' => 99.5]),
            'api.uptimerobot.com/v3/monitors*' => Http::response(['data' => [
                ['id' => 1, 'friendlyName' => 'Apklausos', 'url' => 'https://apklausa.vusa.lt', 'status' => 'UP'],
            ]]),
        ]);

        asUserWithInertia($this->user)->get(route('systemStatus'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->missing('externalSites')
                ->loadDeferredProps(fn (AssertableInertia $deferred) => $deferred
                    ->where('externalSites.state', 'ok')
                    ->where('externalSites.monitors.0.status', 'up')
                    ->where('externalSites.monitors.0.uptime', 99.5)));
    });

    test('system status page includes aggregated list usage metrics', function (): void {
        DailyListMetric::factory()->create([
            'date' => today()->toDateString(),
            'list' => 'meetings',
            'view' => 'rows',
            'opens' => 7,
        ]);
        DailyListMetric::factory()->create([
            'date' => today()->toDateString(),
            'list' => 'meetings',
            'view' => 'table',
            'opens' => 3,
        ]);

        $response = asUser($this->user)->get('/mano/system-status')->assertOk();
        $listMetrics = $response->getOriginalContent()->getData()['page']['props']['listMetrics'];

        expect($listMetrics['days'])->toBe(30)
            ->and($listMetrics['total'])->toBe(10)
            ->and($listMetrics['records'])->toBe([
                ['list' => 'meetings', 'rows' => 7, 'table' => 3, 'preview' => 0, 'cards' => 0, 'total' => 10],
            ]);
    });

    test('redis status includes essential information', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $redis = $props['status']['redis'];

        expect($redis)->toHaveKeys(['status', 'connected']);

        if ($redis['connected']) {
            expect($redis)->toHaveKeys(['memory_used', 'version', 'uptime']);
        } else {
            expect($redis)->toHaveKey('error');
        }
    });

    test('database status includes connection information', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $database = $props['status']['database'];

        expect($database)->toHaveKeys(['status', 'connected']);
        // Database connection varies in test environment, just check structure
        if ($database['connected']) {
            expect($database)->toHaveKey('driver');
        } else {
            expect($database)->toHaveKey('error');
        }
    });

    test('cache status reflects current cache driver', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $cache = $props['status']['cache'];

        expect($cache)->toHaveKeys(['status', 'working', 'driver'])
            ->and($cache['working'])->toBeTrue();
    });

    test('integrations status includes all configured integrations', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $integrations = $props['status']['integrations'];

        expect($integrations)->toHaveKeys(['microsoft', 'sharepoint', 'mail', 'scout']);

        foreach (['microsoft', 'sharepoint', 'mail', 'scout'] as $integration) {
            expect($integrations[$integration])->toHaveKeys(['configured', 'status']);
        }
    });

    test('system information includes essential server details', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];
        $system = $props['status']['system'];

        expect($system)->toHaveKeys([
            'php_version',
            'laravel_version',
            'environment',
            'debug_mode',
            'memory_limit',
        ]);
    });
});

describe('SystemStatus: Auto-refresh with Polling', function (): void {
    test('status page includes auto-refresh data for polling', function (): void {
        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];

        // Ensure data structure supports polling
        expect($props)->toHaveKeys(['status', 'lastUpdated']);
        expect($props['lastUpdated'])->not()->toBeEmpty();
    });

});

describe('SystemStatus: Security', function (): void {

    test('integration configuration reports credential presence without returning credential values', function (): void {
        config([
            'services.microsoft.client_secret' => 'test-microsoft-secret-marker',
            'filesystems.sharepoint.client_secret' => 'test-sharepoint-secret-marker',
        ]);

        $response = asUser($this->user)->get(route('systemStatus'))->assertOk();
        $integrations = $response->getOriginalContent()->getData()['page']['props']['status']['integrations'];

        expect($integrations['microsoft']['client_secret_set'])->toBeTrue()
            ->and($integrations['sharepoint']['client_secret_set'])->toBeTrue()
            ->and(json_encode($integrations))->not->toContain('test-microsoft-secret-marker')->not->toContain('test-sharepoint-secret-marker');
    });

});

describe('SystemStatus: Error Handling', function (): void {
    test('handles redis connection failures gracefully', function (): void {
        // Mock Redis failure scenario by temporarily changing config
        config(['database.redis.default.host' => 'invalid-host']);

        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];

        expect($props['status']['redis']['status'])->toBe('error')
            ->and($props['status']['redis'])->toHaveKey('error');
    });

    test('continues to show other services when one fails', function (): void {
        // Even if Redis fails, other services should still be checked
        config(['database.redis.default.host' => 'invalid-host']);

        $response = asUser($this->user)->get('/mano/system-status');

        $response->assertStatus(200);
        $props = $response->getOriginalContent()->getData()['page']['props'];

        // Other services should still respond regardless of Redis status
        expect($props['status']['cache'])->toHaveKey('working');
        expect($props['status']['system']['php_version'])->not()->toBeEmpty();
    });
});

describe('SystemStatus: Maintenance actions', function (): void {
    test('only super admins are offered or may run maintenance actions', function (): void {
        $admin = makeUser($this->tenant);

        asUser($admin)->post(route('systemStatus.maintenance'), ['action' => 'refresh-public-content'])
            ->assertForbidden();

        $props = asUser($this->user)->get('/mano/system-status')
            ->getOriginalContent()->getData()['page']['props'];

        expect(collect($props['maintenanceActions'])->pluck('action')->all())
            ->toBe(array_column(SystemMaintenanceAction::cases(), 'value'));
    });

    test('rejects an action outside the allowlist', function (): void {
        asUser($this->user)->post(route('systemStatus.maintenance'), ['action' => 'migrate:fresh'])
            ->assertSessionHasErrors('action');
    });

    test('refreshing public content clears tagged content and shared Inertia caches', function (): void {
        Cache::tags(['homepage', 'tenant_1'])->put('home', 'stale');
        Cache::tags(['navigation', 'locale_lt'])->put('nav', 'stale');
        Cache::forever(HandleInertiaRequests::INSTITUTION_TYPES_CACHE_KEY, 'stale');
        Cache::forever('unrelated', 'kept');

        asUser($this->user)->post(route('systemStatus.maintenance'), ['action' => 'refresh-public-content'])
            ->assertSessionHas('success');

        expect(Cache::tags(['homepage', 'tenant_1'])->get('home'))->toBeNull()
            ->and(Cache::tags(['navigation', 'locale_lt'])->get('nav'))->toBeNull()
            ->and(Cache::get(HandleInertiaRequests::INSTITUTION_TYPES_CACHE_KEY))->toBeNull()
            ->and(Cache::get('unrelated'))->toBe('kept')
            ->and(Activity::query()->where('event', 'system_maintenance')->latest('id')->first())->causer_id->toBe($this->user->id)->properties->get('action')
            ->toBe('refresh-public-content');
    });

    test('clearing the application cache keeps the scheduler heartbeat', function (): void {
        app(TaskRunLog::class)->beat(TaskRunLog::SCHEDULER);
        Cache::forever('unrelated', 'gone');

        asUser($this->user)->post(route('systemStatus.maintenance'), ['action' => 'clear-application-cache'])
            ->assertSessionHas('success');

        expect(Cache::get('unrelated'))->toBeNull()
            ->and(app(SystemMonitorService::class)->getSchedulerStatus()['status'])->toBe('healthy');
    });

    test('long-running actions are queued instead of run in the request', function (): void {
        Queue::fake();

        asUser($this->user)->post(route('systemStatus.maintenance'), ['action' => 'reindex-search'])
            ->assertSessionHas('success', __('messages.system_maintenance.queued'));

        $runs = app(MaintenanceRunLog::class);
        $run = $runs->query()->sole();
        asUser($this->user)->post(route('systemStatus.maintenance'), ['action' => 'reindex-search'])
            ->assertSessionHas('success');

        Queue::assertPushed(RunSystemMaintenance::class, 1);
        Queue::assertPushed(RunSystemMaintenance::class, fn (RunSystemMaintenance $job) => $job->connection === 'long-running' && $job->runId === $run->id);

        asUser($this->user)->get(route('systemStatus'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('maintenanceRuns.0.id', $run->id)
            ->where('maintenanceRuns.0.state', 'queued')
            ->reloadOnly('maintenanceRuns', fn (AssertableInertia $partial) => $partial
                ->missing('status')->where('maintenanceRuns.0.action', 'reindex-search')));
    });

    test('local sync queues launch dashboard maintenance in a background process', function (SystemMaintenanceAction $action): void {
        app()->instance('env', 'local');
        config(['queue.default' => 'sync', 'queue.connections.long-running.driver' => 'sync']);
        Queue::fake();

        asUser($this->user)->withSession(['_token' => 'maintenance-token'])
            ->post(route('systemStatus.maintenance'), ['action' => $action->value, '_token' => 'maintenance-token'])
            ->assertSessionHas('success', __('messages.system_maintenance.queued'));

        $run = app(MaintenanceRunLog::class)->query()->sole();
        expect($run->state)->toBe('queued');

        Queue::assertPushed(RunSystemMaintenance::class, fn (RunSystemMaintenance $job) => $job->connection === 'background'
            && $job->runId === $run->id
            && $job->action === $action);
    })->with([
        SystemMaintenanceAction::ReindexSearch,
        SystemMaintenanceAction::SyncSharepointDocuments,
    ]);

    test('institution refresh reports the number of institutions indexed before completing', function (): void {
        config(['scout.driver' => 'collection', 'scout.queue' => true]);
        $runs = app(MaintenanceRunLog::class);
        $action = SystemMaintenanceAction::RefreshInstitutionActivity;
        $id = $runs->enqueue($action, $this->user)['id'];

        (new RunSystemMaintenance($id, $action))->handle($runs);

        $total = Institution::query()->count();
        expect(MaintenanceRunPresenter::recent($runs)[0])->toMatchArray([
            'state' => 'completed',
            'stage' => 'institutions',
            'completed' => $total,
            'total' => $total,
        ]);
    });

    test('a nonzero command exit is failed and a late worker skips an interrupted run', function (): void {
        $runs = app(MaintenanceRunLog::class);
        $action = SystemMaintenanceAction::ReindexSearch;
        $first = $runs->enqueue($action, $this->user)['id'];
        Artisan::shouldReceive('call')->once()->with('search:reindex', ['--maintenance-run' => $first])->andReturn(1);

        $job = new RunSystemMaintenance($first, $action);
        try {
            $job->handle($runs);
            throw new LogicException('The failed command should throw.');
        } catch (RuntimeException $exception) {
            $job->failed($exception);
        }

        $second = $runs->enqueue($action, $this->user)['id'];
        $this->travel(25)->hours();
        $runs->reconcile();
        (new RunSystemMaintenance($second, $action))->handle($runs);

        expect($runs->query()->where('id', $first)->value('state'))->toBe('failed')
            ->and($runs->query()->where('id', $second)->value('state'))->toBe('interrupted');
    });

    test('SharePoint remains active until the last check settles and includes failed checks', function (): void {
        Queue::fake();
        config(['scout.driver' => null]);
        Document::factory()->count(15)->create(['checked_at' => now()->subDays(15)]);

        $runs = app(MaintenanceRunLog::class);
        $action = SystemMaintenanceAction::SyncSharepointDocuments;
        $id = $runs->enqueue($action, $this->user)['id'];
        (new RunSystemMaintenance($id, $action))->handle($runs);

        $batch = Bus::findBatch($runs->query()->where('id', $id)->value('batch_id'));
        expect($batch->totalJobs)->toBeGreaterThanOrEqual(2);
        Queue::assertPushed(SyncDocumentFromSharePointJob::class, $batch->totalJobs);
        $batch->recordFailedJob('failed-document', new RuntimeException('Check failed'));

        expect(MaintenanceRunPresenter::recent($runs)[0])->toMatchArray([
            'state' => 'running',
            'completed' => 1,
            'failed' => 1,
        ]);

        foreach (range(1, $batch->totalJobs - 1) as $index) {
            $batch->recordSuccessfulJob("document-{$index}");
        }

        expect(MaintenanceRunPresenter::recent($runs)[0])->toMatchArray([
            'state' => 'failed',
            'completed' => $batch->totalJobs,
            'failed' => 1,
        ]);
    });

    test('SharePoint completes with zero checks when all documents are current', function (): void {
        Document::query()->update(['checked_at' => now(), 'sync_status' => Document::SYNC_STATUS_SUCCESS]);
        $runs = app(MaintenanceRunLog::class);
        $action = SystemMaintenanceAction::SyncSharepointDocuments;
        $id = $runs->enqueue($action, $this->user)['id'];

        (new RunSystemMaintenance($id, $action))->handle($runs);

        expect(MaintenanceRunPresenter::recent($runs)[0])->toMatchArray([
            'state' => 'completed',
            'completed' => 0,
            'total' => 0,
        ]);
    });
});

test('a member without role-reading permission cannot open system status', function (): void {
    asUser(makeUser($this->tenant))->get(route('systemStatus'))->assertForbidden();
});

test('a non-super-admin role reader sees the snapshot but cannot run maintenance', function (): void {
    app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2024-01-01'])->save();
    $reader = makeUser($this->tenant);
    $reader->givePermissionTo('roles.read.*');
    app(MaintenanceRunLog::class)->enqueue(SystemMaintenanceAction::ReindexSearch, $this->user);

    asUser($reader)->get(route('systemStatus'))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('status')->missing('status.key_expiry')
            ->has('deviceMetrics')->has('listMetrics')->has('maintenanceActions', 0)->has('maintenanceRuns', 0));
    asUser($reader)->post(route('systemStatus.maintenance'), ['action' => 'refresh-public-content'])->assertForbidden();
});

test('only super admins see why a background task failed', function (): void {
    app(TaskRunLog::class)->failed('task:database-backup', 'student@stud.vu.lt');
    $reader = makeUser($this->tenant)->givePermissionTo('roles.read.*');

    asUserWithInertia($this->user)->get(route('systemStatus'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('status.background_work.problems.0.error', 'student@stud.vu.lt'));
    asUserWithInertia($reader)->get(route('systemStatus'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status.background_work.problems.0.name', 'database-backup')
            ->where('status.background_work.problems.0.error', null));
});
