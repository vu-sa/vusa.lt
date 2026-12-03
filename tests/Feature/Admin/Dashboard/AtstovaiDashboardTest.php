<?php

use App\Enums\InstitutionActivityStatus;
use App\Enums\LearningImportance;
use App\Enums\LearningStepKind;
use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\LearningStep;
use App\Models\Meeting;
use App\Models\Permission;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->freezeTime();
    [$this->tenant, $this->otherTenant] = Tenant::query()->representational()->take(2)->get()->all();
    $this->duty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    grantPurpose($this->duty, ResponsibilityPurpose::StudentRepresentation);
    $this->otherDuty = Duty::factory()->for(Institution::factory()->for($this->otherTenant))->create();
    grantPurpose($this->otherDuty, ResponsibilityPurpose::StudentRepresentation);

    $this->rep = User::factory()->create(['last_action' => now()->subDay()]);
    Dutiable::factory()->forUser($this->rep)->forDuty($this->duty)->create(['start_date' => today()->subMonths(2), 'end_date' => null]);
    $this->outsider = User::factory()->create(['last_action' => now()->subDay()]);
    Dutiable::factory()->forUser($this->outsider)->forDuty($this->otherDuty)->create(['start_date' => today()->subMonths(2), 'end_date' => null]);

    LearningStep::query()->update(['is_active' => false]);
    LearningStep::factory()->state(['kind' => LearningStepKind::Action])->audience(['importance' => LearningImportance::Essential])->create();
});

function padalinysManager(Tenant $tenant): User
{
    $manager = makeUser($tenant);
    $role = Role::firstOrCreate(['name' => 'Atstovai padalinio skaitytojas', 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::firstOrCreate(['name' => 'institutions.read.padalinys', 'guard_name' => 'web']));
    $manager->current_duties()->firstOrFail()->assignRole($role);

    return $manager;
}

function repCoordinator(Tenant $tenant): User
{
    $coordinator = makeUser($tenant);
    grantPurpose($coordinator->current_or_upcoming_duties()->firstOrFail(), ResponsibilityPurpose::StudentRepCoordination, $tenant);

    return $coordinator;
}

function loadedRepSummary(User $viewer): array
{
    $summary = [];
    asUser($viewer)->get(route('representatives.index'))->assertOk()->assertInertia(function (Assert $page) use (&$summary): void {
        $page->component('Admin/Dashboard/ShowAtstovai')
            ->missing('overview')
            ->loadDeferredProps('reps', function (Assert $page) use (&$summary): void {
                $page->missing('overview.reps')->missing('overview.summary.learning');
                $summary = $page->toArray()['props']['overview']['summary'];
            });
    });

    return $summary;
}

describe('unauthorized access', function (): void {
    test('a member without padalinys rights or coordination gets 403', function (): void {
        $member = makeUser($this->tenant);

        asUser($member)->get(route('representatives.index'))->assertForbidden();
        asUser($member)->get(route('representatives.show', $this->rep))->assertForbidden();
    });
});

describe('authorized access', function (): void {
    test('a padalinys manager gets only aggregate statistics for their padalinys', function (): void {
        $manager = padalinysManager($this->tenant);

        asUser($manager)->get(route('representatives.index'))->assertInertia(fn (Assert $page) => $page
            ->where('selectedTenantIds', [(string) $this->tenant->id])
            ->has('tenants', 1));

        expect(loadedRepSummary($manager))->toMatchArray(['total' => 1, 'attention' => 0, 'activity' => ['week' => 1, 'month' => 0, 'stale' => 0, 'never' => 0]]);
    });

    test('a coordinator gets statistics for their institutions without counting learning progress', function (): void {
        $coordinator = repCoordinator($this->tenant);

        asUser($coordinator)->get(route('representatives.index'))->assertInertia(fn (Assert $page) => $page
            ->where('tenants', [])->where('selectedTenantIds', []));

        expect(loadedRepSummary($coordinator))->toMatchArray(['total' => 1, 'attention' => 0]);
    });

    test('the rep page shows the path only to their coordinator', function (): void {
        asUser(padalinysManager($this->tenant))->get(route('representatives.show', $this->rep))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Representation/ShowRepresentative')
                ->where('rep.id', $this->rep->id)->where('path', null)->where('rep.learning', null)
                ->where('rep.activity', 'week')->missing('rep.lastAction'));

        asUser(repCoordinator($this->tenant))->get(route('representatives.show', $this->rep))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('path.totals')->where('rep.learning.essentialTotal', 1));
    });

    test('old Mano kelias links land on the new pages', function (): void {
        $coordinator = repCoordinator($this->tenant);

        asUser($coordinator)->get('/mano/learning/reps')->assertRedirect(route('representatives.index'))->assertStatus(301);
        asUser($coordinator)->get("/mano/learning/reps/{$this->rep->id}")->assertRedirect(route('representatives.show', $this->rep));
    });
});

describe('attention', function (): void {
    test('incoming reps are excluded from activity and untouched essentials are excluded from attention', function (): void {
        foreach ([[null, today()->subMonth()], [now()->subDays(40), today()->subWeek()], [null, today()->addMonth()]] as [$lastAction, $start]) {
            $user = User::factory()->create(['last_action' => $lastAction]);
            Dutiable::factory()->forUser($user)->forDuty($this->duty)->create(['start_date' => $start, 'end_date' => null]);
        }

        expect(loadedRepSummary(repCoordinator($this->tenant)))->toMatchArray([
            'total' => 4,
            'incoming' => 1,
            'attention' => 2,
            'activity' => ['week' => 1, 'month' => 0, 'stale' => 1, 'never' => 1],
        ]);
    });

    test('an overdue institution outranks untouched essentials', function (): void {
        $this->duty->institution->meetings()->attach(Meeting::factory()->create(['start_time' => now()->subYear()]));

        asUser(repCoordinator($this->tenant))->get(route('representatives.show', $this->rep))
            ->assertInertia(fn (Assert $page) => $page->where('rep.institutions.0.status', InstitutionActivityStatus::Overdue->value)
                ->where('rep.attention.reason', 'institution_overdue'));
    });
});

describe('tenant isolation', function (): void {
    test('a padalinys manager cannot pick another padalinys or open its reps', function (): void {
        $manager = padalinysManager($this->tenant);

        asUser($manager)->get(route('representatives.index', ['tenants' => [$this->otherTenant->id]]))
            ->assertInertia(fn (Assert $page) => $page->where('selectedTenantIds', [(string) $this->tenant->id]));
        asUser($manager)->get(route('representatives.show', $this->outsider))->assertForbidden();
    });
});
