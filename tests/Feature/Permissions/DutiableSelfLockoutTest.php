<?php

use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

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

test('moving an own duty period applies the staged photo only after acknowledgement', function (): void {
    Storage::fake('spatieMediaLibrary');
    $photo = stageImage($this->admin);
    $target = Duty::factory()->for($this->adminDuty->institution)->create();
    $payload = ['duty_id' => $target->id, 'photo_media' => ['id' => $photo->id]];

    asUserWithInertia($this->admin)->patch(route('dutiables.update', $this->adminDutiable), $payload)
        ->assertSessionHas('access_change_warning');
    expect($this->adminDutiable->fresh()->duty_id)->toBe($this->adminDuty->id)
        ->and($this->adminDutiable->fresh()->loadMissing('photoMedia')->photoMedia)->toBeNull();

    asUserWithInertia($this->admin)->patch(route('dutiables.update', $this->adminDutiable), [
        ...$payload,
        'acknowledge_access_change' => true,
    ])->assertRedirect(route('dashboard'))->assertSessionMissing('access_change_warning');
    $term = $this->adminDutiable->fresh();
    expect($term->duty_id)->toBe($target->id)
        ->and($term->loadMissing('photoMedia')->photoMedia?->id)->toBe($photo->id);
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
