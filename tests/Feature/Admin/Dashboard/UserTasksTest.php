<?php

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Task;
use App\Models\Tenant;
use App\Tasks\Enums\ActionType;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->user = makeUser($this->tenant);
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
});

describe('user tasks', function (): void {
    test('both doors render the same task collection, each in its own scope', function (): void {
        asUserWithInertia($this->admin)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Tasks/IndexTask')
                ->where('scope', 'mine')
                ->has('data')
                ->has('taskCounts')
            );

        asUserWithInertia(makeAdminUser($this->tenant))
            ->get(route('tasks.summary'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Tasks/IndexTask')
                ->where('scope', 'tenant')
            );
    });

    test('lists only the tasks assigned to the user', function (): void {
        $mine = Task::factory()->create();
        $mine->users()->attach($this->user);
        $theirs = Task::factory()->create();
        $theirs->users()->attach($this->admin);

        asUserWithInertia($this->user)
            ->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('data', 1)
                ->where('data.0.id', $mine->id)
            );
    });

    test('offers the way to all tasks only to a user who may read them', function (): void {
        asUserWithInertia($this->user)
            ->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page->where('canViewAllTasks', false));

        asUserWithInertia(makeAdminUser($this->tenant))
            ->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page->where('canViewAllTasks', true));
    });

    test('a plain member is refused the tenant task list', function (): void {
        asUser($this->user)->get(route('tasks.summary'))->assertForbidden();
    });

    test('an ?item= outside the scope does not resolve', function (): void {
        $theirs = Task::factory()->create();
        $theirs->users()->attach($this->admin);

        asUserWithInertia($this->user)
            ->get(route('tasks.index', ['item' => $theirs->id]))
            ->assertInertia(fn (Assert $page) => $page->where('linkedTask', null));
    });

    test('unauthenticated user cannot access user tasks', function (): void {
        $this->get(route('tasks.index'))
            ->assertRedirect(route('login'));
    });
});

describe('task collection API', function (): void {
    test('the mine scope never returns another user\'s tasks', function (): void {
        $mine = Task::factory()->create();
        $mine->users()->attach($this->user);
        Task::factory()->create()->users()->attach($this->admin);

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['scope' => 'mine']))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $mine->id);
    });

    test('the tenant scope is forbidden without tasks.read.padalinys', function (): void {
        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant']))
            ->assertForbidden();
    });

    test('a padalinys the user cannot read narrows the tenant scope to nothing', function (): void {
        Role::create(['name' => 'Task reader', 'guard_name' => 'web'])->givePermissionTo('tasks.read.padalinys');
        $manager = makeTenantUserWithRole('Task reader', $this->tenant);
        $otherTenant = Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail();
        $task = Task::factory()->create(['taskable_type' => 'institution', 'taskable_id' => 'gone']);
        $task->users()->attach($manager);

        asUser($manager)
            ->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant']))
            ->assertJsonPath('data.total', 1);

        asUser($manager)
            ->getJson(route('api.v1.admin.tasks.index', ['scope' => 'tenant', 'tenant' => [$otherTenant->id]]))
            ->assertJsonPath('data.total', 0);
    });

    test('filters to overdue tasks', function (): void {
        $late = Task::factory()->create(['due_date' => now()->subDay()]);
        $late->users()->attach($this->user);
        Task::factory()->create(['due_date' => now()->addWeek()])->users()->attach($this->user);

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['overdue' => '1']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $late->id);
    });

    test('filters to automatic tasks and counts them for the chip', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $duty = Duty::factory()->for($institution)->create();
        $this->user->duties()->attach($duty, ['start_date' => today()->subMonth(), 'end_date' => null]);
        $meeting = Meeting::factory()->hasAttached($institution)->create();
        $automatic = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create();
        $automatic->users()->attach($this->user);
        Task::factory()->withActionType(ActionType::Manual)->create()->users()->attach($this->user);

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['auto' => '1']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $automatic->id);

        asUserWithInertia($this->user)
            ->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page->where('taskCounts.auto', 1));
    });

    test('filters by task type, as a list, a plain value or a comma list', function (array|string $filter, array $expected): void {
        // A subject outside the past-terms filter, which would hide an institution the user does not serve.
        $subject = ['taskable_type' => 'reservation', 'taskable_id' => 'gone'];
        $tasks = collect([
            'report' => ActionType::PeriodicityGap,
            'agenda' => ActionType::AgendaCompletion,
            'manual' => ActionType::Manual,
        ])->map(fn (ActionType $type) => Task::factory()->withActionType($type)->create($subject));
        // A legacy task carries no type and counts as manual.
        $tasks['legacy'] = Task::factory()->create([...$subject, 'action_type' => null]);
        $tasks->each(fn (Task $task) => $task->users()->attach($this->user));

        $response = asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['action_type' => $filter]))
            ->assertOk();

        expect(collect($response->json('data.items'))->pluck('id')->all())
            ->toEqualCanonicalizing($tasks->only($expected)->pluck('id')->all());
    })->with([
        'one type from a link' => ['periodicity_gap', ['report']],
        'several in a comma list' => ['periodicity_gap,agenda_completion', ['report', 'agenda']],
        'manual with legacy tasks' => [['manual'], ['manual', 'legacy']],
    ]);

    test('rejects an unknown task type', function (): void {
        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['action_type' => ['nonsense']]))
            ->assertUnprocessable();
    });

    test('never counts a task without a due date or an already completed one as overdue', function (): void {
        $late = Task::factory()->overdue()->create();
        $late->users()->attach($this->user);
        Task::factory()->create(['due_date' => null])->users()->attach($this->user);
        Task::factory()->create(['due_date' => now()->subDay(), 'completed_at' => now()])->users()->attach($this->user);

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['overdue' => '1', 'completion' => 'all']))
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.items.0.id', $late->id);
    });

    test('the overdue filter and task counts keep date-only and timed deadlines distinct', function (): void {
        $this->travelTo('2026-03-16 12:00');
        $dateOnly = Task::factory()->create(['action_type' => null, 'due_date' => today()->toDateString()]);
        $midnightPickup = Task::factory()->withActionType(ActionType::Pickup)->create(['due_date' => today()]);
        $timedApproval = Task::factory()->withActionType(ActionType::Approval)->create(['due_date' => today()->setTime(10, 0)]);
        foreach ([$dateOnly, $midnightPickup, $timedApproval] as $task) {
            $task->users()->attach($this->user);
        }

        expect($dateOnly->isOverdue())->toBeFalse()
            ->and($midnightPickup->isOverdue())->toBeTrue()
            ->and($timedApproval->isOverdue())->toBeTrue()
            ->and(Task::openTaskCountsFor($this->user))->toMatchArray(['overdue_tasks_count' => 2, 'due_soon_tasks_count' => 1]);

        $response = asUser($this->user)->getJson(route('api.v1.admin.tasks.index', ['overdue' => '1']));
        $response->assertJsonPath('data.total', 2);
        expect(array_column($response->json('data.items'), 'id'))->toBe([$midnightPickup->id, $timedApproval->id]);
    });

    test('lists completed tasks most recently completed first', function (): void {
        $earlier = Task::factory()->create(['completed_at' => now()->subDays(2)]);
        $later = Task::factory()->create(['completed_at' => now()->subDay()]);
        $earlier->users()->attach($this->user);
        $later->users()->attach($this->user);

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['completion' => 'completed']))
            ->assertJsonPath('data.items.0.id', $later->id)
            ->assertJsonPath('data.items.1.id', $earlier->id);
    });
});

describe('tasks with a distant deadline', function (): void {
    test('leaves them off the own list, the counts and home, and keeps them behind the later filter', function (): void {
        $this->travelTo('2026-03-16 12:00');
        $make = function (?ActionType $type, ?string $dueDate): Task {
            $task = Task::factory()->forReservation()->create(['action_type' => $type, 'due_date' => $dueDate]);
            $task->users()->attach($this->user);

            return $task;
        };
        $lastDay = $make(ActionType::Pickup, '2026-03-30 23:00');
        $later = $make(ActionType::Pickup, '2026-03-31 00:00');
        $visible = [
            $make(ActionType::Return, '2026-01-10 10:00'),
            $lastDay,
            $make(null, '2026-05-01'),
            $make(ActionType::Manual, '2026-05-02'),
            $make(ActionType::Approval, '2026-05-03'),
            $make(ActionType::Approval, null),
        ];

        asUserWithInertia($this->user)
            ->get(route('tasks.index', ['item' => $later->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('data', fn ($data) => collect($data)->pluck('id')->all() === array_column($visible, 'id'))
                ->where('linkedTask.id', $later->id)
                ->where('taskCounts.pending', 6)
                ->where('taskCounts.later', 1)
                ->where('auth.user.tasks_count', 6));

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('taskStats.total', 6)
                ->where('upcomingTasks', fn ($tasks) => collect($tasks)->pluck('id')->all() === array_column(array_slice($visible, 0, 3), 'id')));

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['later' => '1']))
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $later->id);

        $this->travelTo('2026-03-17 00:00');
        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index'))
            ->assertJsonPath('data.total', 7);
    });

    test('stay on the tenant list', function (): void {
        $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::CENTRAL_REP_VIEWER, $this->tenant);
        $institution = Institution::factory()->for($this->tenant)->create();
        $task = Task::factory()->withActionType(ActionType::PeriodicityGap)
            ->create(['taskable_id' => $institution->id, 'due_date' => now()->addDays(40)]);
        $task->users()->attach($coordinator);

        asUserWithInertia($coordinator)
            ->get(route('tasks.summary'))
            ->assertInertia(fn (Assert $page) => $page->has('data', 1)
                ->where('taskCounts.pending', 1)
                ->where('taskCounts.later', 0));
    });
});

describe('tasks from finished terms', function (): void {
    test('hides open tasks from ended terms on the list, badge and home until the term is renewed', function (): void {
        $formerBody = Institution::factory()->for($this->tenant)->create();
        $currentBody = Institution::factory()->for($this->tenant)->create();
        $endedDuty = Duty::factory()->for($formerBody)->create();
        $lastDayDuty = Duty::factory()->for($currentBody)->create();
        $this->user->duties()->attach($endedDuty, ['start_date' => today()->subYear(), 'end_date' => today()->subDay()]);
        $this->user->duties()->attach($lastDayDuty, ['start_date' => today()->subYear(), 'end_date' => today()]);

        $past = Task::factory()->withActionType(ActionType::PeriodicityGap)->overdue()
            ->create(['taskable_id' => $formerBody->id]);
        $completed = Task::factory()->withActionType(ActionType::PeriodicityGap)->completed()
            ->create(['taskable_id' => $formerBody->id]);
        $current = Task::factory()->withActionType(ActionType::PeriodicityGap)
            ->create(['taskable_id' => $currentBody->id, 'due_date' => now()->addDay()]);
        foreach ([$past, $completed, $current] as $task) {
            $task->users()->attach($this->user);
        }

        asUserWithInertia($this->user)
            ->get(route('tasks.index', ['item' => $past->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('data', 1)
                ->where('data.0.id', $current->id)
                ->where('linkedTask.id', $past->id)
                ->where('auth.user.tasks_count', 1)
                ->where('auth.user.overdue_tasks_count', 0)
                ->where('taskCounts', ['pending' => 1, 'overdue' => 0, 'auto' => 1, 'assigned' => 1, 'completed' => 1, 'past_terms' => 1, 'later' => 0]));

        asUserWithInertia($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('taskStats.total', 1)
                ->where('taskStats.overdue', 0)
                ->where('taskStats.dueSoon', 1)
                ->has('upcomingTasks', 1)
                ->where('upcomingTasks.0.id', $current->id));

        asUserWithInertia($this->user)
            ->get(route('tasks.index', ['completion' => 'completed']))
            ->assertInertia(fn (Assert $page) => $page->has('data', 1)->where('data.0.id', $completed->id));

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', [
                'include_facets' => '1',
                'facet_values' => json_encode(['past_terms' => ['1']]),
                'facet_single' => json_encode(['past_terms']),
            ]))
            ->assertJsonPath('data.facets.past_terms.1', 1);

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['past_terms' => '1', 'completion' => 'all']))
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.id', $past->id)
            ->assertJsonPath('data.items.1.id', $completed->id);

        $this->user->dutiables()->where('duty_id', $endedDuty->id)->firstOrFail()
            ->update(['end_date' => today()->addMonth()]);

        asUserWithInertia($this->user->fresh())
            ->get(route('tasks.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('data', 2)
                ->where('data.0.id', $past->id)
                ->where('taskCounts.past_terms', 0)
                ->where('auth.user.tasks_count', 2)
                ->where('auth.user.overdue_tasks_count', 1));
    });

    test('keeps an agenda on the task list for 30 days after a ten-day term', function (): void {
        $this->travelTo('2026-05-11 10:00:00');
        $institution = Institution::factory()->for($this->tenant)->create();
        $duty = Duty::factory()->for($institution)->create();
        Dutiable::factory()->forDuty($duty)->forUser($this->user)->create([
            'start_date' => '2026-05-01', 'end_date' => '2026-05-10',
        ]);
        $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-05-05 10:00:00']);
        $task = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create();
        $task->users()->attach($this->user);

        expect(Task::query()->notFromPastTermOf($this->user)->whereKey($task->id)->exists())->toBeTrue();

        $this->travelTo('2026-06-09 10:00:00');
        expect(Task::query()->notFromPastTermOf($this->user)->whereKey($task->id)->exists())->toBeTrue();

        $this->travelTo('2026-06-10 10:00:00');
        expect(Task::query()->fromPastTermOf($this->user)->whereKey($task->id)->exists())->toBeTrue();
    });

    test('keeps joint meeting tasks visible when any institution has a current secretary or member', function (): void {
        $formerBody = Institution::factory()->for($this->tenant)->create();
        $memberBody = Institution::factory()->for($this->tenant)->create();
        $secretaryBody = Institution::factory()->for($this->tenant)->create();
        $duty = Duty::factory()->for($memberBody)->create();
        $this->user->duties()->attach($duty, ['start_date' => today()->subMonth(), 'end_date' => null]);

        $currentCadence = Cadence::factory()->create([
            'start_date' => today()->subMonth(),
            'end_date' => today()->addMonth(),
        ]);
        $oldCadence = Cadence::factory()->create([
            'start_date' => today()->subYear(),
            'end_date' => today()->subMonths(2),
        ]);
        foreach ([[$currentCadence, $secretaryBody], [$oldCadence, $formerBody]] as [$cadence, $body]) {
            InstitutionSecretary::create([
                'institution_id' => $body->id, 'cadence_id' => $cadence->id, 'user_id' => $this->user->id,
            ]);
        }

        $meetings = [
            Meeting::factory()->hasAttached(collect([$formerBody, $memberBody]))->create(),
            Meeting::factory()->hasAttached($secretaryBody)->create(),
            Meeting::factory()->hasAttached($formerBody)->create(),
        ];
        $tasks = collect($meetings)->map(function (Meeting $meeting): Task {
            $task = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create();
            $task->users()->attach($this->user);

            return $task;
        });

        $response = asUser($this->user)->getJson(route('api.v1.admin.tasks.index'))->assertOk();
        expect(collect($response->json('data.items'))->pluck('id')->all())
            ->toEqualCanonicalizing($tasks->take(2)->pluck('id')->all());

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['past_terms' => '1']))
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $tasks->last()->id);
    });

    test('keeps the agenda of a term that began and ended within the last 30 days', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $this->user->duties()->attach(Duty::factory()->for($institution)->create(), [
            'start_date' => today()->subDays(20), 'end_date' => today()->subDays(5),
        ]);
        $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => today()->subDays(10)]);
        $task = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create();
        $task->users()->attach($this->user);

        asUser($this->user)->getJson(route('api.v1.admin.tasks.index'))
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $task->id);
    });

    test('keeps manual, reservation and orphaned tasks and recognises a trashed meeting institution', function (): void {
        $institution = Institution::factory()->for($this->tenant)->create();
        $meeting = Meeting::factory()->hasAttached($institution)->create();
        $institution->delete();

        $past = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCreation)->create();
        $past->users()->attach($this->user);

        $visible = collect([
            Task::factory()->forMeeting($meeting)->create(['action_type' => null]),
            Task::factory()->forMeeting($meeting)->withActionType(ActionType::Manual)->create(),
            Task::factory()->forReservation()->withActionType(ActionType::Pickup)->create(),
            Task::factory()->forMeeting()->withActionType(ActionType::AgendaCompletion)->create(),
            Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create(['taskable_id' => 'missing']),
            Task::factory()->withActionType(ActionType::PeriodicityGap)->create(['taskable_id' => 'missing']),
        ]);
        $visible->each(fn (Task $task) => $task->users()->attach($this->user));

        $response = asUser($this->user)->getJson(route('api.v1.admin.tasks.index'))->assertOk();
        expect(collect($response->json('data.items'))->pluck('id')->all())
            ->toEqualCanonicalizing($visible->pluck('id')->all());

        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['past_terms' => '1']))
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $past->id);
    });

    test('ignores the past terms filter on the tenant list', function (): void {
        $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::CENTRAL_REP_VIEWER, $this->tenant);
        $institution = Institution::factory()->for($this->tenant)->create();
        $past = Task::factory()->withActionType(ActionType::PeriodicityGap)->create(['taskable_id' => $institution->id]);
        $manual = Task::factory()->withActionType(ActionType::Manual)->create(['taskable_id' => $institution->id]);
        $past->users()->attach($coordinator);
        $manual->users()->attach($coordinator);

        asUserWithInertia($coordinator)
            ->get(route('tasks.summary', ['past_terms' => '1']))
            ->assertInertia(fn (Assert $page) => $page->has('data', 2)
                ->where('taskCounts.pending', 2)
                ->where('taskCounts.past_terms', 0));
    });

    test('rejects invalid past terms filter values', function (): void {
        asUser($this->user)
            ->getJson(route('api.v1.admin.tasks.index', ['past_terms' => 'yes']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('past_terms');
    });
});
