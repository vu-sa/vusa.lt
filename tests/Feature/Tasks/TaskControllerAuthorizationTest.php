<?php

use App\Models\Institution;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_LEADERSHIP, $this->tenant);
    $this->institution = Institution::factory()->for($this->tenant)->create();
});

test('rejects a nonexistent responsible person when creating a task', function (): void {
    asUser($this->admin)->postJson(route('tasks.store'), [
        'name' => 'Sutvarkyti dokumentus',
        'taskable_type' => MorphMap::alias(Institution::class),
        'taskable_id' => $this->institution->id,
        'due_date' => now()->addWeek()->getTimestampMs(),
        'responsible_people' => [(string) Str::ulid()],
        'separate_tasks' => false,
    ])->assertUnprocessable()->assertJsonValidationErrors('responsible_people.0');

    expect(Task::query()->where('taskable_id', $this->institution->id)->exists())->toBeFalse();
});

/**
 * `taskable_type` used to be validated as `required` only, so any class string reached the
 * morph relation, and `tasks.create` is tenant-agnostic — meaning the taskable itself was
 * never authorized either.
 */
describe('tasks.store taskable handling', function (): void {
    test('rejects an array as the taskable id', function (bool $personal): void {
        $taskable = $personal ? $this->admin : $this->institution;

        asUser($this->admin)->postJson(route('tasks.store'), [
            'name' => 'Sutvarkyti dokumentus',
            'taskable_type' => $taskable->getMorphClass(),
            'taskable_id' => [$taskable->id],
            'due_date' => now()->addWeek()->getTimestampMs(),
        ])->assertForbidden();
    })->with(['institution' => [false], 'personal' => [true]]);

    test('refuses a deleted institution', function (): void {
        $deleted = Institution::factory()->for($this->tenant)->create();
        $deleted->delete();

        asUser($this->admin)->postJson(route('tasks.store'), [
            'name' => 'Sutvarkyti dokumentus',
            'taskable_type' => MorphMap::alias(Institution::class),
            'taskable_id' => $deleted->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
        ])->assertForbidden();
    });

    test('can file a task against an institution in the user\'s own tenant', function (): void {
        asUser($this->admin)->post(route('tasks.store'), [
            'name' => 'Sutvarkyti dokumentus',
            'taskable_type' => MorphMap::alias(Institution::class),
            'taskable_id' => $this->institution->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
            'responsible_people' => [$this->admin->id],
            'separate_tasks' => false,
        ])->assertRedirect();

        expect(Task::query()->where('taskable_id', $this->institution->id)->exists())->toBeTrue();
    });

    test('rejects a taskable_type outside the allowlist', function (): void {
        asUser($this->admin)->post(route('tasks.store'), [
            'name' => 'Piktavališka užduotis',
            'taskable_type' => MorphMap::alias(Tenant::class),
            'taskable_id' => $this->tenant->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
            'responsible_people' => [$this->admin->id],
            'separate_tasks' => false,
        ])->assertSessionHasErrors('taskable_type');

        expect(Task::query()->where('taskable_type', MorphMap::alias(Tenant::class))->exists())->toBeFalse();
    });

    test('cannot file a task against an institution in another tenant', function (): void {
        $otherTenant = Tenant::query()->where('id', '!=', $this->tenant->id)->firstOrFail();
        $foreignInstitution = Institution::factory()->for($otherTenant)->create();

        asUser($this->admin)->post(route('tasks.store'), [
            'name' => 'Svetima užduotis',
            'taskable_type' => MorphMap::alias(Institution::class),
            'taskable_id' => $foreignInstitution->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
            'responsible_people' => [$this->admin->id],
            'separate_tasks' => false,
        ])->assertStatus(403);

        expect(Task::query()->where('taskable_id', $foreignInstitution->id)->exists())->toBeFalse();
    });

    test('a user may always file a task on themselves', function (): void {
        asUser($this->admin)->post(route('tasks.store'), [
            'name' => 'Asmeninė užduotis',
            'taskable_type' => MorphMap::alias(User::class),
            'taskable_id' => $this->admin->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
            'responsible_people' => [$this->admin->id],
            'separate_tasks' => false,
        ])->assertRedirect();

        expect(Task::query()->where('taskable_id', $this->admin->id)->exists())->toBeTrue();
    });

    /**
     * The guard deliberately checks `view` and not `update`, so whoever may create tasks can
     * file one on an institution they belong to but cannot edit.
     */
    test('a member who may create tasks can file one on their own institution', function (): void {
        $rep = makeTenantUserWithPermissions(['tasks.create.padalinys'], $this->tenant);
        $ownInstitution = $rep->duties()->first()->institution;

        asUser($rep)->post(route('tasks.store'), [
            'name' => 'Savo institucijos užduotis',
            'taskable_type' => MorphMap::alias(Institution::class),
            'taskable_id' => $ownInstitution->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
            'responsible_people' => [$rep->id],
            'separate_tasks' => false,
        ])->assertRedirect();

        expect(Task::query()->where('taskable_id', $ownInstitution->id)->exists())->toBeTrue();
    });

    test('cannot file a task on another user', function (): void {
        $other = makeUser($this->tenant);

        asUser($this->admin)->post(route('tasks.store'), [
            'name' => 'Svetima asmeninė užduotis',
            'taskable_type' => MorphMap::alias(User::class),
            'taskable_id' => $other->id,
            'due_date' => now()->addWeek()->getTimestampMs(),
            'responsible_people' => [$other->id],
            'separate_tasks' => false,
        ])->assertStatus(403);

        expect(Task::query()->where('taskable_id', $other->id)->exists())->toBeFalse();
    });
});
