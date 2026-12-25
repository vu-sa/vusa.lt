<?php

use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Tasks\Enums\ActionType;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->institution = Institution::factory()->for($this->tenant)->create();
});

function taskWithAssignee(Meeting $meeting, ActionType $actionType, ?User $assignee = null): Task
{
    $task = Task::factory()->forMeeting($meeting)->create(['action_type' => $actionType]);
    $task->users()->attach(($assignee ?? User::factory()->create())->id);

    return $task->fresh();
}

describe('deleting a task', function (): void {
    test('a task with assignees can be deleted', function (): void {
        // task_user.task_id is a RESTRICT foreign key: without detaching first, this throws.
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $task = taskWithAssignee($meeting, ActionType::Manual);

        $task->delete();

        expect(Task::query()->whereKey($task->id)->exists())->toBeFalse()
            ->and(DB::table('task_user')->where('task_id', $task->id)->exists())->toBeFalse();
    });
});

describe('deleting the taskable', function (): void {
    test('soft deleting a meeting deletes open tasks and keeps completed and cancelled ones', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $open = taskWithAssignee($meeting, ActionType::AgendaCompletion);
        $completed = taskWithAssignee($meeting, ActionType::Manual);
        $completed->update(['completed_at' => now()]);
        $cancelled = taskWithAssignee($meeting, ActionType::AgendaCreation);
        $cancelled->update(['completed_at' => now(), 'cancelled_at' => now()]);

        $meeting->delete();

        expect(Meeting::withTrashed()->whereKey($meeting->id)->exists())->toBeTrue()
            ->and(Task::query()->whereKey($open->id)->exists())->toBeFalse()
            ->and(Task::query()->whereKey($completed->id)->exists())->toBeTrue()
            ->and(Task::query()->whereKey($cancelled->id)->exists())->toBeTrue();
    });

    test('force deleting a meeting from the trash removes all tasks and their assignees', function (): void {
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $open = taskWithAssignee($meeting, ActionType::AgendaCompletion);
        $completed = taskWithAssignee($meeting, ActionType::Manual);
        $completed->update(['completed_at' => now()]);
        $cancelled = taskWithAssignee($meeting, ActionType::AgendaCreation);
        $cancelled->update(['completed_at' => now(), 'cancelled_at' => now()]);

        $meeting->delete();
        expect(Task::query()->whereKey([$completed->id, $cancelled->id])->count())->toBe(2);

        $meeting->forceDelete();

        expect(Task::query()->whereKey([$open->id, $completed->id, $cancelled->id])->exists())->toBeFalse()
            ->and(DB::table('task_user')->whereIn('task_id', [$open->id, $completed->id, $cancelled->id])->exists())->toBeFalse();
    });

    test('soft deleting an institution deletes open tasks and keeps completed and cancelled ones', function (): void {
        $open = Task::factory()->create([
            'taskable_type' => 'institution',
            'taskable_id' => $this->institution->id,
            'action_type' => ActionType::PeriodicityGap,
        ]);
        $open->users()->attach(User::factory()->create()->id);

        $completed = Task::factory()->completed()->create([
            'taskable_type' => 'institution',
            'taskable_id' => $this->institution->id,
            'action_type' => ActionType::PeriodicityGap,
        ]);
        $completed->users()->attach(User::factory()->create()->id);

        $cancelled = Task::factory()->completed()->create([
            'taskable_type' => 'institution',
            'taskable_id' => $this->institution->id,
            'action_type' => ActionType::PeriodicityGap,
            'cancelled_at' => now(),
        ]);
        $cancelled->users()->attach(User::factory()->create()->id);

        $this->institution->delete();

        expect(Task::query()->whereKey($open->id)->exists())->toBeFalse()
            ->and(Task::query()->whereKey($completed->id)->exists())->toBeTrue()
            ->and(Task::query()->whereKey($cancelled->id)->exists())->toBeTrue();
    });

    test('deleting a reservation removes all tasks and their assignees', function (): void {
        $reservation = Reservation::factory()->create();
        $open = Task::factory()->forReservation($reservation)->withActionType(ActionType::Pickup)->create();
        $completed = Task::factory()->forReservation($reservation)->completed()->withActionType(ActionType::Return)->create();
        $cancelled = Task::factory()->forReservation($reservation)->completed()->withActionType(ActionType::Approval)->create(['cancelled_at' => now()]);

        foreach ([$open, $completed, $cancelled] as $task) {
            $task->users()->attach(User::factory()->create()->id);
        }

        $reservation->delete();

        expect(Task::query()->whereKey([$open->id, $completed->id, $cancelled->id])->exists())->toBeFalse()
            ->and(DB::table('task_user')->whereIn('task_id', [$open->id, $completed->id, $cancelled->id])->exists())->toBeFalse();
    });
});

describe('tasks.destroy authorization', function (): void {
    test('a super admin can delete an automatic task', function (): void {
        // Some automatic tasks become unclosable — the meeting is gone, the agenda can no
        // longer be filled — and used to be stuck forever.
        $superAdmin = makeAdminUser($this->tenant);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $task = taskWithAssignee($meeting, ActionType::AgendaCompletion, $superAdmin);

        asUser($superAdmin)->delete(route('tasks.destroy', $task->id))->assertRedirect();

        expect(Task::query()->whereKey($task->id)->exists())->toBeFalse();
    });

    test('a super admin can delete a manual task', function (): void {
        $superAdmin = makeAdminUser($this->tenant);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $task = taskWithAssignee($meeting, ActionType::Manual, $superAdmin);

        asUser($superAdmin)->delete(route('tasks.destroy', $task->id))->assertRedirect();

        expect(Task::query()->whereKey($task->id)->exists())->toBeFalse();
    });

    test('whoever holds the delete permission clears an automatic task, super admin or not', function (): void {
        $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN, $this->tenant);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $task = taskWithAssignee($meeting, ActionType::AgendaCompletion);

        asUser($coordinator)->delete(route('tasks.destroy', $task->id))->assertRedirect();

        expect(Task::query()->whereKey($task->id)->exists())->toBeFalse();
    });

    test('a student representative cannot delete even a manual task they are assigned', function (): void {
        $representative = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION, $this->tenant);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $task = taskWithAssignee($meeting, ActionType::Manual, $representative);

        asUser($representative)->delete(route('tasks.destroy', $task->id))->assertForbidden();

        expect(Task::query()->whereKey($task->id)->exists())->toBeTrue();
    });

    test('being assigned to a task is not enough to delete it', function (): void {
        $user = makeUser($this->tenant);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create();
        $task = taskWithAssignee($meeting, ActionType::AgendaCompletion, $user);

        asUser($user)->delete(route('tasks.destroy', $task->id))->assertStatus(403);

        expect(Task::query()->whereKey($task->id)->exists())->toBeTrue();
    });
});
