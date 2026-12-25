<?php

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

function batchRemoveSelfPayload(User $admin, array $overrides = []): array
{
    return array_merge([
        'user_changes' => [
            [
                'user_id' => (string) $admin->id,
                'action' => 'remove',
                // Yesterday: the end date is the last day in office, so this ends access now.
                'end_date' => now()->subDay()->toDateString(),
            ],
        ],
    ], $overrides);
}

test('removing yourself from your own admin-granting duty is warned and rolled back', function (): void {
    asUserWithInertia($this->admin)
        ->post(route('duties.batchUpdateUsers', $this->adminDuty), batchRemoveSelfPayload($this->admin))
        ->assertSessionHas('access_change_warning');

    expect($this->adminDutiable->fresh()->end_date)->toBeNull();
});

test('acknowledged self-removal proceeds', function (): void {
    asUserWithInertia($this->admin)
        ->post(route('duties.batchUpdateUsers', $this->adminDuty), batchRemoveSelfPayload($this->admin, [
            'acknowledge_access_change' => true,
        ]))
        ->assertSessionHas('success');

    expect($this->adminDutiable->fresh()->end_date)->not->toBeNull();
});

test('removing another user is not guarded', function (): void {
    $other = makeUser($this->tenant);
    $this->adminDuty->users()->attach($other->id, ['start_date' => now()->subDay()]);

    asUserWithInertia($this->admin)
        ->post(route('duties.batchUpdateUsers', $this->adminDuty), batchRemoveSelfPayload($other))
        ->assertSessionMissing('access_change_warning');

    $otherDutiable = Dutiable::where('duty_id', $this->adminDuty->id)
        ->where('dutiable_id', $other->id)
        ->where('dutiable_type', MorphMap::alias(User::class))
        ->first();

    expect($otherDutiable->end_date)->not->toBeNull();
});
