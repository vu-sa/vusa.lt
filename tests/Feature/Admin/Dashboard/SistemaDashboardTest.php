<?php

use App\Enums\SupportRequestStatus;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\SupportRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\KeyExpirySettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::forget('uptimerobot.monitors');
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
    $this->member = makeUser($this->tenant);
});

describe('access', function (): void {
    test('a member with no system sections is refused', function (): void {
        asUser($this->member)->get(route('dashboard.sistema'))->assertStatus(403);
    });

    test('a coordinator without system access is refused', function (): void {
        $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

        asUser($coordinator)->get(route('dashboard.sistema'))->assertStatus(403);
    });

    test('a super admin opens it', function (): void {
        asUserWithInertia($this->admin)->get(route('dashboard.sistema'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/ShowSistema')
                ->where('canSeeRequests', true)
                ->where('canSeeRoles', true)
                ->has('counts.queuedMail')
                ->has('counts.futureDutyHolders')
                ->missing('counts.openRequests')
                ->missing('counts.roles')
                ->missing('counts.users')
                ->has('newRequests')
            );
    });

    test('guests are redirected', function (): void {
        $this->get(route('dashboard.sistema'))->assertRedirect();
    });
});

describe('what it counts', function (): void {
    test('the scheduled member filter only sees duties in the reader’s tenant', function (): void {
        $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $localDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
        $otherDuty = Duty::factory()->for(Institution::factory()->for($otherTenant))->create();
        $localHolder = User::factory()->create();
        $otherHolder = User::factory()->create();

        Dutiable::factory()->forDuty($localDuty)->forUser($localHolder)->create([
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => null,
        ]);
        Dutiable::factory()->forDuty($otherDuty)->forUser($otherHolder)->create([
            'start_date' => now()->addMonth()->toDateString(),
            'end_date' => null,
        ]);
        Dutiable::factory()->forDuty($localDuty)->forUser($otherHolder)->create([
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => now()->subMonth()->toDateString(),
        ]);

        asUser($coordinator)->get(route('api.v1.admin.users.index', ['future_duty' => 'scheduled']))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $localHolder->id);
    });

    test('future duty holders are counted once and the linked member list shows those people', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $firstDuty = Duty::factory()->for($institution)->create();
        $secondDuty = Duty::factory()->for($institution)->create();
        $scheduled = User::factory()->create();
        $current = User::factory()->create();

        foreach ([$firstDuty, $secondDuty] as $duty) {
            Dutiable::factory()->forDuty($duty)->forUser($scheduled)->create([
                'start_date' => now()->addMonth()->toDateString(),
                'end_date' => now()->addYear()->toDateString(),
            ]);
        }

        Dutiable::factory()->forDuty($firstDuty)->forUser($current)->create([
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);

        asUserWithInertia($this->admin)->get(route('dashboard.sistema'))
            ->assertInertia(fn (Assert $page) => $page->where('counts.futureDutyHolders', 1));

        asUserWithInertia($this->admin)->get(route('users.index', ['future_duty' => 'scheduled']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.meta.total', 1)
                ->where('users.data.0.id', $scheduled->id)
            );

        asUser($this->admin)->get(route('api.v1.admin.users.index', [
            'future_duty' => 'scheduled',
            'filters' => json_encode(['future_duty' => 'scheduled']),
            'include_facets' => 'true',
            'facet_values' => json_encode(['future_duty' => ['scheduled']]),
            'facet_single' => json_encode(['future_duty']),
        ]))->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $scheduled->id)
            ->assertJsonPath('data.facets.future_duty.scheduled', 1);

        asUserWithInertia($this->admin)->get(route('users.show', $scheduled))
            ->assertInertia(fn (Assert $page) => $page->where('user.upcoming_duties.0.id', $firstDuty->id));
    });

    test('new support requests exclude the finished ones', function (): void {
        SupportRequest::factory()->create(['status' => SupportRequestStatus::New, 'title' => 'Neveikia prisijungimas']);
        SupportRequest::factory()->create(['status' => SupportRequestStatus::Done]);
        SupportRequest::factory()->create(['status' => SupportRequestStatus::Declined]);

        asUserWithInertia($this->admin)->get(route('dashboard.sistema'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('newRequests', 1)
                ->where('newRequests.0.title', 'Neveikia prisijungimas')
            );
    });

    test('the system check is deferred and includes expired keys for a super admin', function (): void {
        app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2024-01-01'])->save();

        asUserWithInertia($this->admin)->get(route('dashboard.sistema'))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('problems')
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred->where(
                    'problems',
                    fn ($problems): bool => $problems->contains(['check' => 'key_expiry', 'status' => 'error']),
                ))
            );
    });

    test('another system is a problem only when UptimeRobot says it is down', function (int $code, string $status, bool $listed): void {
        config(['services.uptimerobot.api_key' => 'read-only-key']);
        Http::fake(['api.uptimerobot.com/*' => Http::response(['data' => [
            ['id' => 1, 'friendlyName' => 'Apklausos', 'url' => 'https://apklausa.vusa.lt', 'status' => $status],
        ]], $code)]);

        asUserWithInertia($this->admin)->get(route('dashboard.sistema'))
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred->where(
                    'problems',
                    fn ($problems): bool => $problems->contains(['check' => 'external_sites', 'status' => 'error']) === $listed,
                ))
            );
    })->with([
        'down' => [200, 'DOWN', true],
        'paused' => [200, 'PAUSED', false],
        'UptimeRobot unreachable' => [500, 'DOWN', false],
    ]);

    test('a role reader never sees the key expiry problem', function (): void {
        app(KeyExpirySettings::class)->fill(['microsoft_login_expires_on' => '2024-01-01'])->save();
        $this->member->givePermissionTo('roles.read.*');

        asUserWithInertia($this->member)->get(route('dashboard.sistema'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canSeeRoles', true)
                ->loadDeferredProps('secondary', fn (Assert $deferred) => $deferred->where(
                    'problems',
                    fn ($problems): bool => ! $problems->contains('check', 'key_expiry'),
                ))
            );
    });
});
