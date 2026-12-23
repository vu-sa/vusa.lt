<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\Role;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->institution = Institution::factory()->for($this->tenant)->create();
});

function summaryTaskFor(User $assignee, array $attributes = []): Task
{
    $task = Task::factory()->create($attributes);
    $task->users()->attach($assignee->id);

    return $task->fresh();
}

/** Leaves the row behind with a taskable_id that resolves to nothing. */
function orphanTaskFor(User $assignee, ActionType $actionType = ActionType::PeriodicityGap): Task
{
    return summaryTaskFor($assignee, [
        'taskable_type' => MorphMap::alias(Institution::class),
        'taskable_id' => 'deleted-institution-id',
        'action_type' => $actionType,
    ]);
}

/** A meeting-taskable task (agenda creation/completion), the counterpart to an institution one. */
function summaryMeetingTaskFor(User $assignee, Institution $institution, ActionType $actionType = ActionType::AgendaCompletion): Task
{
    $meeting = Meeting::factory()->hasAttached($institution)->create();

    return summaryTaskFor($assignee, [
        'taskable_type' => MorphMap::alias(Meeting::class),
        'taskable_id' => $meeting->id,
        'action_type' => $actionType,
    ]);
}

describe('tasks.summary listing', function (): void {
    test('lists a task whose subject was deleted underneath it', function (): void {
        // Before this, an orphan matched none of the compound-authorization branches, so the
        // only listing spanning every tenant could never show — or clear — it.
        $superAdmin = makeAdminUser($this->tenant);
        $orphan = orphanTaskFor($superAdmin);

        $response = asUser($superAdmin)->get(route('tasks.summary'));

        $response->assertOk();
        expect(collect($response->viewData('page')['props']['data'])->pluck('id'))
            ->toContain($orphan->id);
    });

    test('marks an orphaned automatic task deletable for a super admin', function (): void {
        $superAdmin = makeAdminUser($this->tenant);
        orphanTaskFor($superAdmin);

        $response = asUser($superAdmin)->get(route('tasks.summary'));

        expect($response->viewData('page')['props']['data'][0]['can_delete'])->toBeTrue();
    });

    test('does not offer deletion to a user who merely holds the task', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        $manager = makeTenantUserWithRole('Task reader', $this->tenant);
        orphanTaskFor($manager, ActionType::Manual);

        $response = asUser($manager)->get(route('tasks.summary'));

        $tasks = $response->viewData('page')['props']['data'];
        expect($tasks)->not->toBeEmpty()
            ->and($tasks[0]['can_delete'])->toBeFalse();
    });
});

describe('tasks.summary completion filter', function (): void {
    test('hides completed tasks unless they are asked for', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $done = orphanTaskFor($coordinator);
        $done->update(['completed_at' => now()]);

        $response = asUser($coordinator)->get(route('tasks.summary'));

        expect($response->viewData('page')['props']['data'])->toBeEmpty();
    });

    test('shows both when the filter is set to all', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $done = orphanTaskFor($coordinator);
        $done->update(['completed_at' => now()]);
        orphanTaskFor($coordinator);

        $response = asUser($coordinator)->get(route('tasks.summary', ['completion' => 'all']));

        expect($response->viewData('page')['props']['data'])->toHaveCount(2);
    });
});

describe('tasks.summary taskable_type filter', function (): void {
    test('narrows to institution tasks without hiding a meeting task from the same list', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $institutionTask = orphanTaskFor($coordinator);
        $meetingTask = summaryMeetingTaskFor($coordinator, $this->institution);

        $response = asUser($coordinator)->get(route('tasks.summary', ['taskable_type' => ['institution']]));

        $ids = collect($response->viewData('page')['props']['data'])->pluck('id');
        expect($ids)->toContain($institutionTask->id)
            ->and($ids)->not->toContain($meetingTask->id);
    });

    test('a caller wanting both institution and meeting tasks gets both at once', function (): void {
        // This is the "view meeting tasks" link from ShowAtstovavimas: a periodicity-gap task
        // (taskable=institution) is exactly as much "about a meeting" as an agenda task
        // (taskable=meeting), so asking for meeting-related work should surface both.
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $institutionTask = orphanTaskFor($coordinator);
        $meetingTask = summaryMeetingTaskFor($coordinator, $this->institution);

        $response = asUser($coordinator)->get(route('tasks.summary', ['taskable_type' => ['institution', 'meeting']]));

        $ids = collect($response->viewData('page')['props']['data'])->pluck('id');
        expect($ids)->toContain($institutionTask->id)
            ->and($ids)->toContain($meetingTask->id);
    });

    test('accepts a single hand-typed value the same as an array', function (): void {
        // A bookmarked or hand-typed URL carries `?taskable_type=meeting`, not
        // `taskable_type[]=meeting` — IndexTasksRequest::prepareForValidation() normalizes it.
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $meetingTask = summaryMeetingTaskFor($coordinator, $this->institution);
        orphanTaskFor($coordinator);

        $response = asUser($coordinator)->get(route('tasks.summary').'?taskable_type=meeting');

        $tasks = $response->viewData('page')['props']['data'];
        expect(collect($tasks)->pluck('id'))->toContain($meetingTask->id)
            ->and($tasks)->toHaveCount(1);
    });

    test('counts pending, overdue and assigned tasks for the chips regardless of the active filter', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        orphanTaskFor($coordinator)->update(['due_date' => now()->subDay()]);
        summaryMeetingTaskFor($coordinator, $this->institution);
        orphanTaskFor($coordinator)->update(['completed_at' => now()]);

        $response = asUser($coordinator)->get(route('tasks.summary', ['taskable_type' => ['meeting']]));

        expect($response->viewData('page')['props']['taskCounts'])->toMatchArray([
            'pending' => 2,
            'overdue' => 1,
            'assigned' => 2,
            'completed' => 1,
        ]);
    });
});

describe('tasks.destroy for an orphaned task', function (): void {
    test('a super admin can delete an orphaned automatic task', function (): void {
        $superAdmin = makeAdminUser($this->tenant);
        $orphan = orphanTaskFor($superAdmin);

        asUser($superAdmin)->delete(route('tasks.destroy', $orphan->id))->assertRedirect();

        expect(Task::query()->whereKey($orphan->id)->exists())->toBeFalse();
    });
});

describe('tasks.summary scope', function (): void {
    test('scopes meeting tasks by the meeting and orphaned tasks by non-ended assignee terms', function (): void {
        Role::create(['name' => 'Meeting task reader', 'guard_name' => 'web'])
            ->givePermissionTo(['tasks.read.padalinys', 'tasks.update.padalinys', 'tasks.delete.padalinys', 'meetings.read.padalinys']);
        [$currentTenant, $formerTenant] = Tenant::query()->whereKeyNot($this->tenant->id)->limit(2)->get()->all();
        $meetingReader = makeTenantUserWithRole('Meeting task reader', $this->tenant);
        $currentReader = makeTenantUserWithRole('Meeting task reader', $currentTenant);
        $formerReader = makeTenantUserWithRole('Meeting task reader', $formerTenant);
        $assignee = makeUser($currentTenant);
        $formerDuty = Duty::factory()->for(Institution::factory()->for($formerTenant))->create();
        $assignee->duties()->attach($formerDuty, ['start_date' => today()->subYear(), 'end_date' => today()->subDay()]);

        $meetingTask = summaryMeetingTaskFor($assignee, $this->institution);
        $orphan = orphanTaskFor($assignee);
        $summary = route('tasks.summary', ['item' => $meetingTask->id]);

        $meetingView = asUser($meetingReader)->get($summary)->assertOk()->viewData('page')['props'];
        expect(array_column($meetingView['data'], 'id'))->toBe([$meetingTask->id])
            ->and($meetingView['linkedTask']['id'])->toBe($meetingTask->id)
            ->and($meetingView['data'][0]['can_update'])->toBeTrue()
            ->and($meetingView['data'][0]['can_delete'])->toBeTrue();

        $currentView = asUser($currentReader)->get($summary)->assertOk()->viewData('page')['props'];
        expect(array_column($currentView['data'], 'id'))->toBe([$orphan->id])
            ->and($currentView['data'][0]['can_delete'])->toBeTrue()
            ->and(Gate::forUser($currentReader)->allows('view', $orphan))->toBeTrue();

        $formerView = asUser($formerReader)->get($summary)->assertOk()->viewData('page')['props'];
        expect($formerView['data'])->toBeEmpty()->and($formerView['linkedTask'])->toBeNull()
            ->and(Gate::forUser($formerReader)->any(['view', 'update', 'delete'], $meetingTask))->toBeFalse()
            ->and(Gate::forUser($formerReader)->any(['view', 'update', 'delete'], $orphan))->toBeFalse();
    });

    test('soft deleting a personal task subject keeps the task out of the tenant list', function (): void {
        $subject = User::factory()->create();
        $task = summaryTaskFor(makeUser($this->tenant), ['taskable_type' => 'user', 'taskable_id' => $subject->id]);
        $subject->delete();
        $reader = makeUser($this->tenant);
        $reader->givePermissionTo('tasks.read.padalinys');

        expect(Gate::forUser($reader)->allows('view', $task))->toBeFalse();
        asUser($reader)->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant']))
            ->assertOk()->assertJsonPath('data.total', 0);
    });

    test('hides a meeting task from a reader who may not open meetings in that padalinys', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        $reader = makeTenantUserWithRole('Task reader', $this->tenant);
        $meetingTask = summaryMeetingTaskFor(makeUser($this->tenant), $this->institution);
        $orphan = orphanTaskFor(makeUser($this->tenant));

        $response = asUser($reader)->get(route('tasks.summary'));

        $ids = collect($response->viewData('page')['props']['data'])->pluck('id');
        expect($ids)->toContain($orphan->id)
            ->and($ids)->not->toContain($meetingTask->id);
    });

    test('lists unassigned institution tasks and keeps personal tasks out of the summary', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $unassigned = Task::factory()->create(['taskable_type' => 'institution', 'taskable_id' => $this->institution->id]);
        $aboutUser = summaryTaskFor($coordinator, ['taskable_type' => 'user', 'taskable_id' => $coordinator->id]);
        $listed = summaryMeetingTaskFor($coordinator, $this->institution);

        $response = asUser($coordinator)->get(route('tasks.summary'));

        $ids = collect($response->viewData('page')['props']['data'])->pluck('id');
        expect($ids)->toContain($listed->id)
            ->and($ids)->toContain($unassigned->id)
            ->and($ids)->not->toContain($aboutUser->id);
    });

    test('lists a reservation task in the resource and current reserver units', function (): void {
        [$formerTenant, $currentTenant] = Tenant::query()->whereKeyNot($this->tenant->id)->limit(2)->get()->all();
        $reserver = makeUser($currentTenant);
        $formerDuty = Duty::factory()->for(Institution::factory()->for($formerTenant))->create();
        $reserver->duties()->attach($formerDuty, ['start_date' => today()->subYear(), 'end_date' => today()->subDay()]);
        $reservation = Reservation::factory()->hasAttached(Resource::factory()->for($this->tenant))->hasAttached($reserver)->create();
        $task = Task::factory()->forReservation($reservation)->create();

        foreach ([[$this->tenant, true], [$currentTenant, true], [$formerTenant, false]] as [$tenant, $visible]) {
            $reader = makeUser($tenant);
            $reader->givePermissionTo(['tasks.read.padalinys', 'reservations.read.padalinys']);

            expect(Gate::forUser($reader)->allows('view', $task))->toBe($visible);
            $ids = asUser($reader)->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant', 'tenant' => [$tenant->id]]))
                ->assertOk()->collect('data.items')->pluck('id');
            expect($ids->contains($task->id))->toBe($visible);
        }
    });

    test('shows the central student representative coordinator the tasks of every padalinys', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $ownTask = summaryMeetingTaskFor(makeUser($this->tenant), $this->institution);
        $otherTask = summaryMeetingTaskFor(makeUser($otherTenant), Institution::factory()->for($otherTenant)->create());

        $response = asUser($coordinator)->get(route('tasks.summary'));

        $ids = collect($response->viewData('page')['props']['data'])->pluck('id');
        expect($ids)->toContain($ownTask->id)
            ->and($ids)->toContain($otherTask->id);
    });

    test('refuses a padalinys student representative coordinator, who only has their own tasks', function (): void {
        $coordinator = makeTenantUserWithRole('Studentų atstovų koordinatorius', $this->tenant);

        asUser($coordinator)->get(route('tasks.summary'))->assertForbidden();
    });
});

describe('tasks.summary filters', function (): void {
    test('narrows to the tasks assigned to the viewer', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        $reader = makeTenantUserWithRole('Task reader', $this->tenant);
        $mine = orphanTaskFor($reader);
        orphanTaskFor(makeUser($this->tenant));

        asUser($reader)
            ->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant', 'assigned' => 'me']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $mine->id);
    });

    test('narrows to a chosen padalinys the viewer may read', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $ownTask = summaryMeetingTaskFor(makeUser($otherTenant), $this->institution);
        summaryMeetingTaskFor(makeUser($this->tenant), Institution::factory()->for($otherTenant)->create());

        asUser($coordinator)
            ->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant', 'tenant' => [$this->tenant->id]]))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $ownTask->id);
    });
});

describe('tasks.summary deletion offer', function (): void {
    test('lets the central student representative coordinator delete manual and automatic tasks alike', function (): void {
        $coordinator = makeTenantUserWithRole('Centrinio biuro studentų atstovų koordinatorius', $this->tenant);
        $assignee = makeUser($this->tenant);
        $manual = summaryMeetingTaskFor($assignee, $this->institution, ActionType::Manual);
        $automatic = summaryMeetingTaskFor($assignee, $this->institution, ActionType::AgendaCompletion);

        $response = asUser($coordinator)->get(route('tasks.summary'));

        $canDelete = collect($response->viewData('page')['props']['data'])->pluck('can_delete', 'id');
        expect($canDelete[$manual->id])->toBeTrue()
            ->and($canDelete[$automatic->id])->toBeTrue();
    });
});

describe('tasks.summary completion offer', function (): void {
    test('lets the assignee tick a task off but not a padalinys reader who may not update it', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        $reader = makeTenantUserWithRole('Task reader', $this->tenant);
        $assignee = makeUser($this->tenant);
        orphanTaskFor($assignee, ActionType::Manual);

        $readerView = asUser($reader)->get(route('tasks.summary'))->viewData('page')['props']['data'];
        $assigneeView = asUser($assignee)->get(route('tasks.index'))->viewData('page')['props']['data'];

        expect($readerView[0]['can_update'])->toBeFalse()
            ->and($assigneeView[0]['can_update'])->toBeTrue();
    });
});

describe('finished tasks of a trashed meeting', function (): void {
    test('renders in the completed task index with its name, no subject link, and not counted as open', function (): void {
        $assignee = makeUser($this->tenant);
        $task = summaryMeetingTaskFor($assignee, $this->institution, ActionType::Manual);
        $task->update(['name' => 'Patikrinti protokolą', 'completed_at' => now()]);
        $task->taskable->delete();

        $pendingView = asUser($assignee)->get(route('tasks.index'))->assertOk()->viewData('page')['props'];
        expect($pendingView['data'])->toBeEmpty()
            ->and($pendingView['taskCounts']['pending'])->toBe(0)
            ->and($pendingView['taskCounts']['completed'])->toBe(1);

        $completedView = asUser($assignee)->get(route('tasks.index', ['completion' => 'completed']))->assertOk()->viewData('page')['props'];
        expect($completedView['data'])->toHaveCount(1)
            ->and($completedView['data'][0]['id'])->toBe($task->id)
            ->and($completedView['data'][0]['name'])->toBe('Patikrinti protokolą')
            ->and($completedView['data'][0]['taskable'])->toBeNull()
            ->and($completedView['data'][0]['can_update'])->toBeFalse();
    });

    test('stays visible in tasks.summary only to readers who could see the meeting before it was trashed', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        Role::create(['name' => 'Meeting task reader', 'guard_name' => 'web'])->givePermissionTo(['tasks.read.padalinys', 'meetings.read.padalinys']);
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();

        $assignee = makeUser($this->tenant);
        $otherDuty = Duty::factory()->for(Institution::factory()->for($otherTenant))->create();
        $assignee->duties()->attach($otherDuty, ['start_date' => today()->subMonth(), 'end_date' => null]);

        $task = summaryMeetingTaskFor($assignee, $this->institution, ActionType::AgendaCompletion);
        $task->update(['completed_at' => now()]);
        $task->taskable->delete();

        $authorized = makeTenantUserWithRole('Meeting task reader', $this->tenant);
        $noMeetingAccess = makeTenantUserWithRole('Task reader', $this->tenant);
        $wrongTenant = makeTenantUserWithRole('Meeting task reader', $otherTenant);

        expect(Gate::forUser($authorized)->allows('view', $task))->toBeTrue()
            ->and(Gate::forUser($noMeetingAccess)->allows('view', $task))->toBeFalse()
            ->and(Gate::forUser($wrongTenant)->allows('view', $task))->toBeFalse();

        $authorizedView = asUser($authorized)->get(route('tasks.summary', ['completion' => 'completed']))->assertOk()->viewData('page')['props'];
        expect(array_column($authorizedView['data'], 'id'))->toBe([$task->id])
            ->and($authorizedView['data'][0]['taskable'])->toBeNull();

        foreach ([$noMeetingAccess, $wrongTenant] as $unauthorized) {
            $view = asUser($unauthorized)->get(route('tasks.summary', ['completion' => 'completed']))->assertOk()->viewData('page')['props'];
            expect($view['data'])->toBeEmpty();
        }
    });

    test('cannot be reopened while its meeting is in the trash', function (): void {
        $assignee = makeUser($this->tenant);
        $superAdmin = makeAdminUser($this->tenant);
        $task = summaryMeetingTaskFor($assignee, $this->institution, ActionType::Manual);
        $completedAt = now()->startOfSecond();
        $task->update(['completed_at' => $completedAt]);
        $task->taskable->delete();

        foreach ([$assignee, $superAdmin] as $actor) {
            asUser($actor)->post(route('tasks.updateCompletionStatus', $task), ['completed' => false])
                ->assertRedirect()
                ->assertSessionHas('error');

            expect($task->fresh()->completed_at?->equalTo($completedAt))->toBeTrue();
        }
    });
});
