<?php

use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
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

describe('authorized access', function (): void {
    test('padaliniai indicators require unit-wide access', function (): void {
        asUser(padalinysManager($this->tenant))->get(route('dashboard.atstovavimas.padaliniai'))
            ->assertInertia(fn (Assert $page) => $page->has('statsTenants', 1)->where('statsTenants.0.id', $this->tenant->id));

        asUser(repCoordinator($this->tenant))->get(route('dashboard.atstovavimas.padaliniai'))
            ->assertInertia(fn (Assert $page) => $page->where('statsTenants', []));
    });

    test('old Mano kelias overview links land on Padaliniai', function (): void {
        $coordinator = repCoordinator($this->tenant);

        foreach (['/mano/learning/reps', '/mano/dashboard/atstovavimas/atstovai'] as $url) {
            asUser($coordinator)->get($url)->assertRedirect(route('dashboard.atstovavimas.padaliniai'))->assertStatus(301);
        }
    });
});

describe('retired representative page redirects', function (): void {
    test('redirects to users.show when the viewer may open the member record', function (Closure $url): void {
        $admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

        asUser($admin)->get($url($this->rep))->assertRedirect(route('users.show', $this->rep));
    })->with([
        'representatives.show' => [fn (User $rep): string => route('representatives.show', $rep)],
        'learning/reps/{user}' => [fn (User $rep): string => "/mano/learning/reps/{$rep->id}"],
    ]);

    test('redirects to the ViSAK overview when the viewer may not open the member record', function (Closure $url): void {
        $member = makeUser($this->tenant);

        asUser($member)->get($url($this->rep))->assertRedirect(route('dashboard.atstovavimas'));
    })->with([
        'representatives.show' => [fn (User $rep): string => route('representatives.show', $rep)],
        'learning/reps/{user}' => [fn (User $rep): string => "/mano/learning/reps/{$rep->id}"],
    ]);

    test('redirects to the ViSAK overview for a member in another tenant the viewer cannot read', function (): void {
        $admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);

        asUser($admin)->get(route('representatives.show', $this->outsider))->assertRedirect(route('dashboard.atstovavimas'));
        asUser($admin)->get("/mano/learning/reps/{$this->outsider->id}")->assertRedirect(route('dashboard.atstovavimas'));
    });
});
