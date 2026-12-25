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
    stripPurposePermissions(ResponsibilityPurpose::StudentRepCoordination);
    grantPurpose($coordinator->current_or_upcoming_duties()->firstOrFail(), ResponsibilityPurpose::StudentRepCoordination, $tenant);

    return $coordinator;
}

describe('unauthorized access', function (): void {
    test('a member without padalinys rights or coordination gets 403', function (): void {
        $member = makeUser($this->tenant);

        asUser($member)->get(route('representatives.show', $this->rep))->assertForbidden();
    });
});

describe('authorized access', function (): void {
    test('padaliniai indicators require unit-wide access', function (): void {
        asUser(padalinysManager($this->tenant))->get(route('dashboard.atstovavimas.padaliniai'))
            ->assertInertia(fn (Assert $page) => $page->has('statsTenants', 1)->where('statsTenants.0.id', $this->tenant->id));

        asUser(repCoordinator($this->tenant))->get(route('dashboard.atstovavimas.padaliniai'))
            ->assertInertia(fn (Assert $page) => $page->where('statsTenants', []));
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

        foreach (['/mano/learning/reps', '/mano/dashboard/atstovavimas/atstovai'] as $url) {
            asUser($coordinator)->get($url)->assertRedirect(route('dashboard.atstovavimas.padaliniai'))->assertStatus(301);
        }
        asUser($coordinator)->get("/mano/learning/reps/{$this->rep->id}")->assertRedirect(route('representatives.show', $this->rep));
    });
});

describe('attention', function (): void {
    test('an overdue institution outranks untouched essentials', function (): void {
        $this->duty->institution->meetings()->attach(Meeting::factory()->create(['start_time' => now()->subYear()]));

        asUser(repCoordinator($this->tenant))->get(route('representatives.show', $this->rep))
            ->assertInertia(fn (Assert $page) => $page->where('rep.institutions.0.status', InstitutionActivityStatus::Overdue->value)
                ->where('rep.attention.reason', 'institution_overdue'));
    });
});

test('only meetings held during the rep’s own term are counted', function (): void {
    $this->duty->institution->meetings()->attach([
        Meeting::factory()->create(['start_time' => today()->subMonths(2)->subDay()->setTime(18, 0)])->id,
        Meeting::factory()->create(['start_time' => today()->subMonths(2)->setTime(18, 0)])->id,
        Meeting::factory()->create(['start_time' => today()->subWeek()])->id,
    ]);

    asUser(repCoordinator($this->tenant))->get(route('representatives.show', $this->rep))
        ->assertInertia(fn (Assert $page) => $page->where('rep.meetings.held', 2));
});

describe('tenant isolation', function (): void {
    test('a padalinys manager cannot open another padalinys’s reps', function (): void {
        $manager = padalinysManager($this->tenant);

        asUser($manager)->get(route('representatives.show', $this->outsider))->assertForbidden();
    });
});
