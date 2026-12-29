<?php

use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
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

    $this->adminDutiable = Dutiable::where('duty_id', $this->adminDuty->id)
        ->where('dutiable_id', $this->admin->id)
        ->where('dutiable_type', MorphMap::alias(User::class))
        ->first();
});

test('destroying own admin-granting dutiable is warned and nothing persists', function (): void {
    asUserWithInertia($this->admin)
        ->delete(route('dutiables.destroy', $this->adminDutiable))
        ->assertSessionHas('access_change_warning');

    expect(Dutiable::find($this->adminDutiable->id))->not->toBeNull();
});

test('acknowledged destroy proceeds', function (): void {
    asUserWithInertia($this->admin)
        ->delete(route('dutiables.destroy', $this->adminDutiable), [
            'acknowledge_access_change' => true,
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    expect(Dutiable::find($this->adminDutiable->id))->toBeNull();
});

test('moving an own duty period away from a responsibility asks first', function (): void {
    $target = Duty::factory()->for($this->adminDuty->institution)->create();

    asUserWithInertia($this->admin)->patch(route('dutiables.update', $this->adminDutiable), ['duty_id' => $target->id])
        ->assertSessionHas('access_change_warning');
    expect($this->adminDutiable->fresh()->duty_id)->toBe($this->adminDuty->id);

    asUserWithInertia($this->admin)->patch(route('dutiables.update', $this->adminDutiable), [
        'duty_id' => $target->id,
        'acknowledge_access_change' => true,
    ])->assertSessionMissing('access_change_warning');
    expect($this->adminDutiable->fresh()->duty_id)->toBe($target->id);
});

test('destroying another users dutiable is not guarded', function (): void {
    $other = makeUser($this->tenant);
    $otherDutiable = Dutiable::where('dutiable_id', $other->id)
        ->where('dutiable_type', MorphMap::alias(User::class))
        ->first();

    // The status assertion is load-bearing: assertSessionMissing and the row being
    // gone are both true of a 404, so without it this test would pass while the
    // request was actually erroring out.
    asUserWithInertia($this->admin)
        ->delete(route('dutiables.destroy', $otherDutiable))
        ->assertRedirect()
        ->assertSessionMissing('access_change_warning');

    expect(Dutiable::find($otherDutiable->id))->toBeNull();
});
