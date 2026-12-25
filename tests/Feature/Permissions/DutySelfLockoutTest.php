<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();

    $role = Role::firstOrCreate(['name' => ResponsibilitySeeder::UNIT_COMMUNICATION, 'guard_name' => 'web']);
    $role->givePermissionTo([
        'duties.read.padalinys',
        'duties.update.padalinys',
    ]);

    $this->admin = makeUser($this->tenant);
    $this->adminDuty = $this->admin->duties()->first();
    $this->adminDuty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);
});

function dutyUpdatePayload(Duty $duty, array $overrides = []): array
{
    return array_merge([
        'name' => 'Test Duty',
        'institution_id' => $duty->institution_id,
        'places_to_occupy' => 1,
        'contacts_grouping' => 'none',
    ], $overrides);
}

function grantOf(Duty $duty): ResponsibilityGrant
{
    return $duty->responsibilityGrants()->firstOrFail();
}

test('removing a responsibility from your own duty is warned and rolled back', function (): void {
    asUserWithInertia($this->admin)
        ->delete(route('duties.responsibilities.destroy', [$this->adminDuty, grantOf($this->adminDuty)]))
        ->assertSessionHas('access_change_warning');

    expect($this->adminDuty->fresh()->roles()->count())->toBeGreaterThan(0);
});

test('removing a responsibility from a duty you do not hold is not guarded', function (): void {
    $otherDuty = Duty::factory()->for(Institution::factory()->for($this->tenant))->create();
    $otherDuty->assignRole(ResponsibilitySeeder::UNIT_COMMUNICATION);

    asUserWithInertia($this->admin)
        ->delete(route('duties.responsibilities.destroy', [$otherDuty, grantOf($otherDuty)]))
        ->assertSessionMissing('access_change_warning');

    expect($otherDuty->fresh()->roles()->count())->toBe(0);
});

test('self lockout rolls back duty attributes memberships and queued target backfill', function (): void {
    config(['queue.default' => 'sync']);
    $this->travelTo('2026-10-03 12:00:00');
    $target = Duty::factory()->for($this->adminDuty->institution)->create();
    $originalName = $this->adminDuty->getTranslations('name');
    $membership = $this->adminDuty->dutiables()->where('dutiable_id', $this->admin->id)->firstOrFail();

    asUserWithInertia($this->admin)
        ->patch(route('duties.update', $this->adminDuty), dutyUpdatePayload($this->adminDuty, [
            'roles' => [],
            'current_users' => [],
            'ex_officio_target_duty_ids' => [$target->id],
        ]))
        ->assertSessionHas('access_change_warning');

    expect($this->adminDuty->fresh()->getTranslations('name'))->toBe($originalName)
        ->and($membership->fresh()->end_date)->toBeNull()
        ->and($this->adminDuty->exOfficioTargetDuties()->count())->toBe(0)
        ->and(Dutiable::where('duty_id', $target->id)->count())->toBe(0);
});

test('an acknowledged loss of your own responsibility persists and redirects to the dashboard', function (): void {
    asUserWithInertia($this->admin)
        ->delete(route('duties.responsibilities.destroy', [$this->adminDuty, grantOf($this->adminDuty)]), ['acknowledge_access_change' => true])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success', __('access_change.applied'))
        ->assertSessionMissing('access_change_warning');

    expect($this->adminDuty->fresh()->roles()->count())->toBe(0);
});
