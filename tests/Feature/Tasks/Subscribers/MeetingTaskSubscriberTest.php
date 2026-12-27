<?php

use App\Actions\GetInstitutionFollowersToNotify;
use App\Actions\GetMeetingOverseers;
use App\Actions\ResolveTaskAssignees;
use App\Enums\AgendaItemType;
use App\Enums\InstitutionScope;
use App\Enums\ResponsibilityPurpose;
use App\Events\MeetingFullyCreated;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionSecretary;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityGrant;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\MeetingAgendaCompletedNotification;
use App\Notifications\MeetingCreatedNotification;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskAutoCompletedNotification;
use App\Services\Duties\DutyAssignmentService;
use App\Services\InstitutionSubscriptionService;
use App\Settings\MeetingSettings;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\AgendaCompletionTaskHandler;
use App\Tasks\Handlers\AgendaCreationTaskHandler;
use App\Tasks\Handlers\PeriodicityGapTaskHandler;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\Feature\Tasks\MeetingTaskTestHelpers;

pest()->use(RefreshDatabase::class, MeetingTaskTestHelpers::class);

beforeEach(function (): void {
    Notification::fake();
    config(['queue.default' => 'sync']);
});

test('repopulating meetings uses one set of agenda and vote queries to refresh task progress', function (): void {
    $tasks = [];
    for ($i = 0; $i < 2; $i++) {
        [$meeting, $task] = $this->createMeetingWithCompletionTask(2);
        [$complete, $incomplete] = $meeting->agendaItems;
        $complete->updateQuietly(['type' => AgendaItemType::Informational]);
        $incomplete->updateQuietly(['type' => AgendaItemType::Voting]);
        $tasks[] = $task;
    }

    $this->travelTo($tasks[0]->taskable->start_time->copy()->subMinute());

    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();
        $queries = collect(DB::getQueryLog())->pluck('query')->map(fn (string $sql): string => str_replace(['"', '`'], '', strtolower($sql)));
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect($queries->filter(fn (string $sql): bool => str_contains($sql, 'from agenda_items ')))->toHaveCount(1)
        ->and($queries->filter(fn (string $sql): bool => str_contains($sql, 'from votes ')))->toHaveCount(1);

    foreach ($tasks as $task) {
        expect($task->refresh()->getProgress())->toBe(['current' => 1, 'total' => 2, 'percentage' => 50]);
    }
});

test('removing an empty outcome vote completes the task once', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1, InstitutionScope::Vusa);
    $item = $meeting->agendaItems->sole();
    $item->update(['type' => AgendaItemType::Voting]);
    $empty = Vote::factory()->additional()->for($item, 'agendaItem')->create();
    $recorded = Vote::factory()->additional()->for($item, 'agendaItem')->create(['decision' => 'positive']);
    expect($task->fresh()->completed_at)->toBeNull();

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $meeting->institutions->sole()->tenant))
        ->patch(route('agendaItems.update', $item), ['votes' => [['id' => $recorded->id, 'decision' => 'positive']]])
        ->assertSessionHasNoErrors();

    expect($empty->fresh())->toBeNull()
        ->and($task->fresh()->completed_at)->not->toBeNull();

    $item->touch();

    Notification::assertSentToTimes($task->users->sole(), TaskAutoCompletedNotification::class, 1);
});

test('removing the only outcome vote reopens the same task', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1, InstitutionScope::Vusa);
    $item = $meeting->agendaItems->sole();
    $item->update(['type' => AgendaItemType::Voting]);
    $vote = Vote::factory()->for($item, 'agendaItem')->create(['decision' => 'positive']);
    expect($task->fresh()->completed_at)->not->toBeNull();

    $vote->delete();

    expect($task->fresh()->completed_at)->toBeNull()
        ->and($task->fresh()->getProgress())->toBe(['current' => 0, 'total' => 1, 'percentage' => 0]);
});

test('a moved meeting restaffs its open task and moves the deadline', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1);
    $oldRep = $task->users->sole();
    $duty = $oldRep->duties()->firstOrFail();
    $oldRep->dutiables()->where('duty_id', $duty->id)->sole()->update(['end_date' => today()->toDateString()]);
    $newRep = User::factory()->create();
    Dutiable::factory()->forDuty($duty)->forUser($newRep)->create(['start_date' => today()->addDay(), 'end_date' => null]);

    $start = now()->addDays(3);
    $meeting->update(['start_time' => $start]);

    expect($task->fresh()->users->modelKeys())->toBe([$newRep->id])
        ->and($task->fresh()->due_date->toDateString())->toBe($start->copy()->addDays(7)->toDateString());
});

test('audited institution edits reconcile agenda scope and the affected institution activity', function (): void {
    $this->travelTo('2026-03-16 12:00');
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1, InstitutionScope::Vusa);
    $item = $meeting->agendaItems->sole();
    $item->update(['type' => AgendaItemType::Voting]);
    Vote::factory()->for($item, 'agendaItem')->create(['decision' => 'positive']);
    expect($task->fresh()->completed_at)->not->toBeNull();

    $external = Institution::factory()->for(Tenant::query()->where('type', 'padalinys')->firstOrFail())->create([
        'is_active' => true, 'meeting_periodicity_days' => 14,
    ]);
    $external->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create());
    $duty = Duty::factory()->for($external)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $rep = User::factory()->create();
    Dutiable::factory()->forDuty($duty)->forUser($rep)->create(['start_date' => today()->subYear(), 'end_date' => null]);
    Meeting::factory()->hasAttached($external)->create(['start_time' => now()->subMonths(3)]);
    $gap = app(PeriodicityGapTaskHandler::class)->findOrCreate($external, collect([$rep]), today()->addWeek());
    $request = InstitutionActivityRequest::factory()->for($external)->create([
        'recipient_id' => $rep->id, 'task_id' => $gap->id, 'period_start' => today()->subDays(30), 'period_end' => today(),
    ]);

    $meeting->attachAudited('institutions', $external->id);

    expect($task->fresh()->completed_at)->toBeNull()
        ->and($task->fresh()->users->modelKeys())->toContain($rep->id)
        ->and($gap->fresh()->completed_at)->not->toBeNull()
        ->and($request->fresh()->meeting_id)->toBe($meeting->id)
        ->and($request->fresh()->isOpen())->toBeFalse()
        ->and($meeting->fresh()->toSearchableArray()['institution_ids'])->toContain($external->id);

    $meeting->detachAudited('institutions', $external->id);

    expect($task->fresh()->completed_at)->not->toBeNull()
        ->and($task->fresh()->users->modelKeys())->not->toContain($rep->id)
        ->and($request->fresh()->isOpen())->toBeTrue()
        ->and($external->tasks()->where('action_type', ActionType::PeriodicityGap)->whereNull('completed_at')->exists())->toBeTrue()
        ->and($meeting->fresh()->toSearchableArray()['institution_ids'])->not->toContain($external->id);
});

test('a date change resolves the new activity window and releases the old one', function (): void {
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => today()->subWeek()->setTime(10, 0)]);
    $previous = InstitutionActivityRequest::factory()->for($institution)->create([
        'period_start' => today()->subDays(10), 'period_end' => today()->subDays(5),
    ]);
    $next = InstitutionActivityRequest::factory()->for($institution)->create([
        'period_start' => today()->subDays(3), 'period_end' => today(),
    ]);
    event(new MeetingFullyCreated($meeting));
    expect($previous->fresh()->isOpen())->toBeFalse()
        ->and($next->fresh()->isOpen())->toBeTrue();

    $meeting->update(['start_time' => today()->subDay()->setTime(10, 0)]);

    expect($previous->fresh()->isOpen())->toBeTrue()
        ->and($previous->fresh()->meeting_id)->toBeNull()
        ->and($next->fresh()->isOpen())->toBeFalse()
        ->and($next->fresh()->meeting_id)->toBe($meeting->id);
});

test('moving a meeting into a staffed term does not recreate its cancelled agenda task', function (): void {
    [$meeting, $task] = $this->createMeetingWithCreationTask();
    $task->update(['completed_at' => now(), 'cancelled_at' => now()]);
    $representative = $task->users->sole();
    $task->users()->detach();

    $meeting->update(['start_time' => now()->addDay()]);
    expect(ResolveTaskAssignees::forMeeting($meeting)->pluck('id')->all())->toBe([$representative->id])
        ->and($meeting->tasks()->sole()->id)->toBe($task->id)
        ->and($task->fresh()->cancelled_at)->not->toBeNull();
});

test('a representative term creates recent missing agenda work and refreshes it when the term ends', function (): void {
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $duty = Duty::factory()->for($institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $rep = User::factory()->create();
    $recent = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subDays(10)]);
    $old = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subYear()]);
    foreach ([$recent, $old] as $meeting) {
        event(new MeetingFullyCreated($meeting));
        expect($meeting->tasks()->exists())->toBeFalse();
    }

    $assignments = app(DutyAssignmentService::class);
    $term = $assignments->startTerm($duty, $rep->id, null, ['start_date' => today()->subYears(2)]);

    $task = $recent->tasks()->sole();
    expect($task->users->modelKeys())->toBe([$rep->id])
        ->and($old->tasks()->exists())->toBeFalse();

    DB::transaction(fn () => $assignments->endTerms(Dutiable::query()->whereKey($term->id), today()->subWeeks(2)));
    $term->refresh();
    expect($task->users()->exists())->toBeFalse();

    $term->update(['end_date' => $recent->start_time->toDateString()]);
    expect($task->fresh()->users->modelKeys())->toBe([$rep->id]);
});

test('a term entered 110 days late refreshes an existing open agenda task', function (): void {
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $duty = Duty::factory()->for($institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $rep = User::factory()->create();
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subDays(110)]);
    $task = $meeting->tasks()->save(Task::factory()->make(['action_type' => ActionType::AgendaCreation, 'completed_at' => null]));

    app(DutyAssignmentService::class)->startTerm($duty, $rep->id, null, ['start_date' => today()->subDays(120)]);

    expect($task->fresh()->users->modelKeys())->toBe([$rep->id])
        ->and($meeting->tasks()->sole()->id)->toBe($task->id);
});

test('adding a complete item refreshes a finished agenda task silently', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1);
    $meeting->agendaItems->sole()->update(['type' => AgendaItemType::Informational]);
    $completedAt = $task->fresh()->completed_at;
    expect($completedAt)->not->toBeNull();

    $this->travel(1)->hours();
    Notification::fake();
    AgendaItem::factory()->deferred()->for($meeting)->create();

    $task->refresh();
    expect($task->completed_at->eq($completedAt))->toBeTrue()
        ->and($task->getProgress())->toBe(['current' => 2, 'total' => 2, 'percentage' => 100])
        ->and($meeting->tasks()->where('action_type', ActionType::AgendaCompletion)->sole()->id)->toBe($task->id);
    Notification::assertNothingSent();
});

test('repopulation keeps a completed agenda task and gives a missing one seven days', function (): void {
    [$complete, $completedTask] = $this->createMeetingWithCompletionTask(1);
    $complete->agendaItems->sole()->update(['type' => AgendaItemType::Informational]);
    expect($completedTask->fresh()->completed_at)->not->toBeNull();

    [$incomplete, $missingTask] = $this->createMeetingWithCompletionTask(1);
    $missingTask->delete();
    Notification::fake();

    $this->travelTo($complete->start_time->copy()->subMinute());
    $this->artisan('tasks:repopulate', ['model' => 'meeting', '--force' => true])->assertSuccessful();

    expect($complete->tasks()->where('action_type', ActionType::AgendaCompletion)->sole()->id)->toBe($completedTask->id)
        ->and($incomplete->tasks()->where('action_type', ActionType::AgendaCompletion)->sole()->due_date->toDateString())
        ->toBe($incomplete->start_time->addDays(7)->toDateString());
    Notification::assertNothingSent();
});

test('repopulation skips an already complete meeting without a task in dry-run and live runs', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1);
    $meeting->agendaItems->sole()->updateQuietly(['type' => AgendaItemType::Informational]);
    $task->delete();
    Notification::fake();

    $this->travelTo($meeting->start_time->copy()->subMinute());
    $this->artisan('tasks:repopulate', ['model' => 'meeting', '--dry-run' => true])
        ->doesntExpectOutputToContain('Would create agenda completion task')
        ->expectsOutputToContain('Created: 0, Skipped: 1')
        ->assertSuccessful();

    $this->artisan('tasks:repopulate', ['model' => 'meeting'])
        ->expectsOutputToContain('Created: 0, Skipped: 1')
        ->assertSuccessful();

    expect($meeting->tasks()->where('action_type', ActionType::AgendaCompletion)->exists())->toBeFalse();
    Notification::assertNothingSent();
});

test('repopulation closes a past agenda task that only lacked the student benefit', function (): void {
    [$filled, $filledTask] = $this->createMeetingWithCompletionTask(1, InstitutionScope::University);
    [$unfilled, $unfilledTask] = $this->createMeetingWithCompletionTask(1, InstitutionScope::University);
    [$withoutTask, $deletedTask] = $this->createMeetingWithCompletionTask(1, InstitutionScope::University);
    $deletedTask->delete();

    foreach ([[$filled, 'positive'], [$unfilled, null]] as [$meeting, $studentVote]) {
        $item = $meeting->agendaItems->sole();
        $item->updateQuietly(['type' => AgendaItemType::Voting]);
        DB::table('votes')->insert([
            'id' => (string) str()->ulid(),
            'agenda_item_id' => $item->id,
            'is_main' => true,
            'decision' => 'positive',
            'student_vote' => $studentVote,
            'student_benefit' => null,
        ]);
    }

    Notification::fake();
    $this->travelTo($filled->start_time->copy()->addMonth());

    $this->artisan('tasks:repopulate', ['model' => 'meeting', '--dry-run' => true])
        ->expectsOutputToContain("Would complete agenda task of past meeting #{$filled->id}")
        ->assertSuccessful();
    expect($filledTask->fresh()->completed_at)->toBeNull();

    $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();

    expect($filledTask->fresh()->completed_at)->not->toBeNull()
        ->and($unfilledTask->fresh()->completed_at)->toBeNull()
        ->and($withoutTask->tasks()->exists())->toBeFalse();
    Notification::assertSentTimes(MeetingAgendaCompletedNotification::class, 0);
    Notification::assertNotSentTo(
        $filledTask->users,
        TaskAutoCompletedNotification::class,
        fn (TaskAutoCompletedNotification $notification): bool => ! $notification->skipDigest,
    );
});

test('removing the last agenda item replaces open completion work with creation work', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1);
    $meeting->agendaItems->sole()->delete();

    expect($task->fresh())->toBeNull()
        ->and($meeting->tasks()->whereNull('completed_at')->sole()->action_type)->toBe(ActionType::AgendaCreation);
});

describe('MeetingTaskSubscriber', function (): void {
    describe('agenda creation task', function (): void {
        test('creates agenda creation task when meeting is created with student reps', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $institution = Institution::factory()
                ->for($tenant)
                ->create();

            $duty = Duty::factory()->for($institution)->create();
            grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

            // Create user assigned to duty (active now)
            $user = User::factory()->create();
            $user->duties()->attach($duty, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Create meeting for this institution (no agenda items yet)
            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create([
                    'start_time' => now(),
                ]);

            // Dispatch the event (simulating what the controller does after full setup)
            event(new MeetingFullyCreated($meeting));

            // Check that creation task was created
            $creationTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCreation)
                ->first();

            expect($creationTask)->not->toBeNull()
                ->and($creationTask->users)->toHaveCount(1)
                ->and($creationTask->users->first()->id)->toBe($user->id)
                ->and($creationTask->completed_at)->toBeNull();
        });

        test('completes creation task when first agenda item is added', function (): void {
            [$meeting, $creationTask] = $this->createMeetingWithCreationTask();

            expect($creationTask->completed_at)->toBeNull();

            // Add first agenda item (without votes, so naturally incomplete)
            AgendaItem::factory()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            $creationTask->refresh();

            expect($creationTask->completed_at)->not->toBeNull();
        });

        test('creates completion task when first agenda item is added', function (): void {
            [$meeting, $creationTask] = $this->createMeetingWithCreationTask();

            // Add first agenda item (without votes, so naturally incomplete)
            AgendaItem::factory()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            // Check that completion task was created
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->first();

            expect($completionTask)->not->toBeNull()
                ->and($completionTask->metadata['items_total'])->toBe(1)
                ->and($completionTask->metadata['items_completed'])->toBe(0);
        });

        test('does not create any task when no student reps exist', function (): void {
            $tenant = Tenant::query()->first()
                ?? Tenant::factory()->create();

            $institution = Institution::factory()
                ->for($tenant)
                ->create();

            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            event(new MeetingFullyCreated($meeting));

            $tasks = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->get();

            expect($tasks)->toBeEmpty();
        });
    });

    describe('agenda completion task progress', function (): void {
        test('updates progress when agenda item is completed', function (): void {
            // Set up meeting with completion task
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask();

            expect($completionTask->metadata['items_completed'])->toBe(0);

            // Complete one agenda item by setting type and adding a vote with all required fields
            $agendaItem = $meeting->agendaItems->first();
            $agendaItem->update(['type' => AgendaItemType::Voting]);
            Vote::create([
                'agenda_item_id' => $agendaItem->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => 'positive',
                'student_benefit' => 'positive',
            ]);

            // Trigger the handler to update progress
            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            expect($completionTask->metadata['items_completed'])->toBe(1)
                ->and($completionTask->completed_at)->toBeNull();
        });

        test('auto-completes task when all agenda items are completed', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(agendaItemCount: 2);

            // Complete all agenda items by setting type and adding votes
            foreach ($meeting->agendaItems as $agendaItem) {
                $agendaItem->update(['type' => AgendaItemType::Voting]);
                Vote::create([
                    'agenda_item_id' => $agendaItem->id,
                    'is_main' => true,
                    'student_vote' => 'positive',
                    'decision' => 'positive',
                    'student_benefit' => 'positive',
                ]);
            }

            // Trigger the handler to update progress
            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            expect($completionTask->completed_at)->not->toBeNull()
                ->and($completionTask->metadata['items_completed'])->toBe(2);
        });

        test('updates total items when agenda item is added', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(agendaItemCount: 2);

            expect($completionTask->metadata['items_total'])->toBe(2);

            // Add another agenda item (without votes, so naturally incomplete)
            AgendaItem::factory()
                ->create([
                    'meeting_id' => $meeting->id,
                    'order' => 3,
                ]);

            $completionTask->refresh();

            expect($completionTask->metadata['items_total'])->toBe(3);
        });

        test('a VU SA body counts a decision-only vote as complete', function (): void {
            // Parlamentas and friends never fill student_vote/student_benefit — demanding them
            // pinned every internal meeting's task at 0%.
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(
                agendaItemCount: 2,
                scope: InstitutionScope::Vusa,
            );

            $agendaItem = $meeting->agendaItems->first();
            $agendaItem->update(['type' => AgendaItemType::Voting]);
            Vote::create([
                'agenda_item_id' => $agendaItem->id,
                'is_main' => true,
                'decision' => 'positive',
            ]);

            app(AgendaCompletionTaskHandler::class)->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            expect($completionTask->metadata['items_completed'])->toBe(1)
                ->and($completionTask->completed_at)->toBeNull();
        });

        test('a VU SA body auto-completes once every item has a decision', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(
                agendaItemCount: 2,
                scope: InstitutionScope::Vusa,
            );

            foreach ($meeting->agendaItems as $agendaItem) {
                $agendaItem->update(['type' => AgendaItemType::Voting]);
                Vote::create([
                    'agenda_item_id' => $agendaItem->id,
                    'is_main' => true,
                    'decision' => 'positive',
                ]);
            }

            app(AgendaCompletionTaskHandler::class)->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            expect($completionTask->metadata['items_completed'])->toBe(2)
                ->and($completionTask->completed_at)->not->toBeNull();
        });

        test('an external body still needs the student perspective fields', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(
                agendaItemCount: 1,
                scope: InstitutionScope::University,
            );

            $agendaItem = $meeting->agendaItems->first();
            $agendaItem->update(['type' => AgendaItemType::Voting]);
            Vote::create([
                'agenda_item_id' => $agendaItem->id,
                'is_main' => true,
                'decision' => 'positive',
            ]);

            app(AgendaCompletionTaskHandler::class)->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            expect($completionTask->metadata['items_completed'])->toBe(0)
                ->and($completionTask->completed_at)->toBeNull();
        });

        test('updates total items when agenda item is deleted', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(agendaItemCount: 3);

            expect($completionTask->metadata['items_total'])->toBe(3);

            // Delete one agenda item
            $meeting->agendaItems->first()->delete();

            $completionTask->refresh();

            expect($completionTask->metadata['items_total'])->toBe(2);
        });
    });

    describe('notifications', function (): void {
        test('notifies overseers when meeting is created', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();

            // Create an admin who coordinates the padalinys
            $duty = Duty::factory()->for($institution)->create();
            ResponsibilityGrant::factory()->forDuty($duty)->forTenant($duty->institution->tenant)->create();

            $admin = User::factory()->create();
            $admin->duties()->attach($duty, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Create meeting
            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            // Dispatch the event (simulating what the controller does after full setup)
            event(new MeetingFullyCreated($meeting));

            Notification::assertSentTo($admin, MeetingCreatedNotification::class);
        });

        test('notifies overseers when all agenda items are completed', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();

            // Create a coordinator of the padalinys
            $coordinatorDuty = Duty::factory()->for($institution)->create();
            ResponsibilityGrant::factory()->forDuty($coordinatorDuty)->forTenant($coordinatorDuty->institution->tenant)->create();

            $coordinator = User::factory()->create();
            $coordinator->duties()->attach($coordinatorDuty, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            $repDuty = Duty::factory()->for($institution)->create();
            grantPurpose($repDuty, ResponsibilityPurpose::StudentRepresentation);

            $rep = User::factory()->create();
            $rep->duties()->attach($repDuty, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Create meeting with agenda items
            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            $agendaItem = AgendaItem::factory()
                ->voting()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            // Clear previous notifications (from meeting creation)
            Notification::fake();

            // Complete the agenda item by adding a vote with all required fields
            Vote::create([
                'agenda_item_id' => $agendaItem->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => 'positive',
                'student_benefit' => 'positive',
            ]);

            // Dispatch the model event to trigger the task handler
            // (The observer on Vote model should handle this, but we can also manually trigger)
            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            Notification::assertSentTo($coordinator, MeetingAgendaCompletedNotification::class);
        });

        test('does not send duplicate notifications to same user with multiple roles', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            // Create two institutions for the same tenant
            $institution1 = Institution::factory()->for($tenant)->create();
            $institution2 = Institution::factory()->for($tenant)->create();

            // Create a user who coordinates the padalinys of both institutions
            $duty1 = Duty::factory()->for($institution1)->create();
            ResponsibilityGrant::factory()->forDuty($duty1)->forTenant($duty1->institution->tenant)->create();

            $duty2 = Duty::factory()->for($institution2)->create();
            ResponsibilityGrant::factory()->forDuty($duty2)->forTenant($duty2->institution->tenant)->create();

            $admin = User::factory()->create();
            $admin->duties()->attach([$duty1->id, $duty2->id], [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Create meeting attached to both institutions
            $meeting = Meeting::factory()
                ->hasAttached([$institution1, $institution2])
                ->create(['start_time' => now()]);

            // Dispatch the event (simulating what the controller does after full setup)
            event(new MeetingFullyCreated($meeting));

            // User should only receive one notification despite having multiple qualifying roles
            Notification::assertSentToTimes($admin, MeetingCreatedNotification::class, 1);
        });

        test('a secretary who carries the agenda task hears about the meeting once, not from the task', function (): void {
            $institution = Institution::factory()->for(Tenant::query()->first())->create();
            $cadence = Cadence::factory()->create([
                'institution_id' => $institution->id,
                'start_date' => now()->subMonth()->toDateString(),
                'end_date' => now()->addMonth()->toDateString(),
            ]);
            $secretary = User::factory()->create();
            InstitutionSecretary::create(['institution_id' => $institution->id, 'cadence_id' => $cadence->id, 'user_id' => $secretary->id]);

            $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()]);
            event(new MeetingFullyCreated($meeting));

            Notification::assertSentToTimes($secretary, MeetingCreatedNotification::class, 1);
            Notification::assertNotSentTo($secretary, TaskAssignedNotification::class);
        });

        test('a rep carrying the agenda tasks gets one meeting notice and no task notices', function (): void {
            [$meeting, $creationTask] = $this->createMeetingWithCreationTask();
            $rep = $creationTask->users->first();

            AgendaItem::factory()->create(['meeting_id' => $meeting->id, 'order' => 1]);

            Notification::assertSentToTimes($rep, MeetingCreatedNotification::class, 1);
            Notification::assertNotSentTo($rep, TaskAssignedNotification::class);
        });

        test('whoever created the meeting is not told about it', function (): void {
            $institution = Institution::factory()->for(Tenant::query()->first())->create();
            $duty = Duty::factory()->for($institution)->create();
            grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
            $creator = User::factory()->create();
            $colleague = User::factory()->create();
            $creator->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);
            $colleague->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);

            $this->actingAs($creator);
            $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()]);
            event(new MeetingFullyCreated($meeting));

            Notification::assertNotSentTo($creator, MeetingCreatedNotification::class);
            Notification::assertSentTo($colleague, MeetingCreatedNotification::class);
        });

        test('notifies followers when meeting is created', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution);

            // Create a follower who is not an admin
            $follower = User::factory()->create();
            $follower->followedInstitutions()->attach($institution);

            // Create meeting
            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            // Dispatch the event
            event(new MeetingFullyCreated($meeting));

            // They asked to hear about it, so a follower's notice pushes, unlike the overseers'.
            Notification::assertSentTo(
                $follower,
                MeetingCreatedNotification::class,
                fn ($notification, array $channels): bool => in_array(WebPushChannel::class, $channels, true),
            );
        });

        test('a follower who turned followed-institution push off gets the notice without a push', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution);
            $follower = User::factory()->create(['notification_preferences' => ['types' => ['followed_institution_activity' => ['push' => false]]]]);
            $follower->followedInstitutions()->attach($institution);

            $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()]);
            event(new MeetingFullyCreated($meeting));

            Notification::assertSentTo(
                $follower,
                MeetingCreatedNotification::class,
                fn ($notification, array $channels): bool => in_array('database', $channels, true)
                    && ! in_array(WebPushChannel::class, $channels, true),
            );
        });

        test('does not notify users who unfollowed the institution', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution);

            // The user opted out before the meeting was created.
            $formerFollower = User::factory()->create();
            $formerFollower->followedInstitutions()->attach($institution);
            app(InstitutionSubscriptionService::class)->unfollow($formerFollower, $institution);

            // Create meeting
            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            // Dispatch the event
            event(new MeetingFullyCreated($meeting));

            Notification::assertNotSentTo($formerFollower, MeetingCreatedNotification::class);
        });

        test('follower only receives one notification even if they follow multiple meeting institutions', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution1 = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution1);
            $institution2 = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution2);

            // Create a follower who follows both institutions
            $follower = User::factory()->create();
            $follower->followedInstitutions()->attach([$institution1->id, $institution2->id]);

            // Create meeting attached to both institutions
            $meeting = Meeting::factory()
                ->hasAttached([$institution1, $institution2])
                ->create(['start_time' => now()]);

            // Dispatch the event
            event(new MeetingFullyCreated($meeting));

            Notification::assertSentToTimes($follower, MeetingCreatedNotification::class, 1);
        });

        test('user who is both institution manager and follower only receives one notification', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution);

            // Create a duty coordinating the padalinys
            $duty = Duty::factory()->for($institution)->create();
            ResponsibilityGrant::factory()->forDuty($duty)->forTenant($duty->institution->tenant)->create();

            $manager = User::factory()->create();
            $manager->duties()->attach($duty, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Manager also follows the institution
            $manager->followedInstitutions()->attach($institution);

            // Create meeting
            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            // Dispatch the event
            event(new MeetingFullyCreated($meeting));

            Notification::assertSentToTimes($manager, MeetingCreatedNotification::class, 1);
            // Their seat, not the follow, is why they hear about it: no push.
            Notification::assertSentTo(
                $manager,
                MeetingCreatedNotification::class,
                fn ($notification, array $channels): bool => ! in_array(WebPushChannel::class, $channels, true),
            );
        });

        test('agenda completion pushes to followers too', function (): void {
            $follower = User::factory()->create();
            $meeting = Meeting::factory()->create();

            expect(new MeetingAgendaCompletedNotification($meeting)->viaFollow()->via($follower))->toContain(WebPushChannel::class)
                ->and(new MeetingAgendaCompletedNotification($meeting)->via($follower))->not->toContain(WebPushChannel::class);
        });
    });

    describe('GetInstitutionFollowersToNotify', function (): void {
        test('stops notifying a follower whose duty was ended', function (): void {
            $follower = makeTenantUserWithRole(ResponsibilitySeeder::REPRESENTATION);
            $duty = $follower->duties()->first();
            $follower->followedInstitutions()->attach($duty->institution_id);

            $before = Meeting::factory()->hasAttached($duty->institution)->create(['start_time' => now()]);
            expect(GetInstitutionFollowersToNotify::execute($before)->pluck('id'))->toContain($follower->id);

            $duty->pivot->end_date = now()->subDay();
            $duty->pivot->save();
            // A later request or queued job starts without this request's resolved permissions.
            app()->forgetScopedInstances();

            $after = Meeting::factory()->hasAttached($duty->institution)->create(['start_time' => now()]);
            expect(GetInstitutionFollowersToNotify::execute($after))->toBeEmpty();
        });

        test('stops notifying a follower the moment their duty runs out on its own', function (): void {
            $tenant = Tenant::query()->first();
            // Access through a cached permission (meetings.read.padalinys), not as a participant
            // of the followed institution — the participant check is a live query anyway.
            $follower = makeUser($tenant);
            $duty = $follower->duties()->first();
            $duty->givePermissionTo('meetings.read.padalinys');
            // The end date is the last day in office, so today's date ends access at midnight.
            $duty->pivot->end_date = now()->toDateString();
            $duty->pivot->save();

            $followed = Institution::factory()->for($tenant)->create();
            $follower->followedInstitutions()->attach($followed);

            $this->travelTo(now()->endOfDay()->subMinutes(10));
            $before = Meeting::factory()->hasAttached($followed)->create(['start_time' => now()]);
            expect(GetInstitutionFollowersToNotify::execute($before)->pluck('id'))->toContain($follower->id);

            // Fifteen minutes on — well inside the permission caches' hour — and past the end.
            // No event marks it; the caches were set to expire at that boundary.
            $this->travel(15)->minutes();
            app()->forgetScopedInstances();

            $after = Meeting::factory()->hasAttached($followed)->create(['start_time' => now()]);
            expect(GetInstitutionFollowersToNotify::execute($after))->toBeEmpty();
        });

        test('leaves out followers who may not read the meeting', function (): void {
            $institution = Institution::factory()->for(Tenant::query()->first())->create();
            $follower = User::factory()->create();
            $follower->followedInstitutions()->attach($institution);

            $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()]);

            expect(GetInstitutionFollowersToNotify::execute($meeting))->toBeEmpty();
        });

        test('returns only current followers of the institution', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution);

            // Create a follower
            $follower = User::factory()->create();
            $follower->followedInstitutions()->attach($institution);

            // The former follower opted out.
            $formerFollower = User::factory()->create();
            $formerFollower->followedInstitutions()->attach($institution);
            app(InstitutionSubscriptionService::class)->unfollow($formerFollower, $institution);

            $meeting = Meeting::factory()
                ->hasAttached($institution)
                ->create(['start_time' => now()]);

            $followers = GetInstitutionFollowersToNotify::execute($meeting);

            expect($followers)->toHaveCount(1)
                ->and($followers->first()->id)->toBe($follower->id);
        });

        test('returns unique followers across multiple institutions', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution1 = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution1);
            $institution2 = Institution::factory()->for($tenant)->create();
            publishInstitutionMeetings($institution2);

            // Create a user who follows both institutions
            $follower = User::factory()->create();
            $follower->followedInstitutions()->attach([$institution1->id, $institution2->id]);

            $meeting = Meeting::factory()
                ->hasAttached([$institution1, $institution2])
                ->create(['start_time' => now()]);

            $followers = GetInstitutionFollowersToNotify::execute($meeting);

            // Should only return the follower once (deduplicated)
            expect($followers)->toHaveCount(1)
                ->and($followers->first()->id)->toBe($follower->id);
        });
    });

    describe('GetMeetingOverseers', function (): void {
        test('returns unique overseers from institution managers', function (): void {
            $tenant = Tenant::query()->where('type', '!=', 'pkp')->first()
                ?? Tenant::factory()->create(['type' => 'padalinys']);

            $institution1 = Institution::factory()->for($tenant)->create();
            $institution2 = Institution::factory()->for($tenant)->create();

            // Create manager for first institution
            $duty1 = Duty::factory()->for($institution1)->create();
            ResponsibilityGrant::factory()->forDuty($duty1)->forTenant($duty1->institution->tenant)->create();
            $manager1 = User::factory()->create();
            $manager1->duties()->attach($duty1, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Create manager for second institution
            $duty2 = Duty::factory()->for($institution2)->create();
            ResponsibilityGrant::factory()->forDuty($duty2)->forTenant($duty2->institution->tenant)->create();
            $manager2 = User::factory()->create();
            $manager2->duties()->attach($duty2, [
                'start_date' => now()->subMonth(),
                'end_date' => null,
            ]);

            // Create meeting attached to both institutions
            $meeting = Meeting::factory()
                ->hasAttached([$institution1, $institution2])
                ->create(['start_time' => now()]);

            $overseers = GetMeetingOverseers::execute($meeting);

            expect($overseers)->toHaveCount(2)
                ->and($overseers->pluck('id'))->toContain($manager1->id, $manager2->id);
        });
    });

    describe('AgendaCompletionTaskHandler', function (): void {
        test('findOrCreate returns existing task if one exists', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask();

            $handler = app(AgendaCompletionTaskHandler::class);
            $foundTask = $handler->findExistingTask($meeting);

            expect($foundTask)->not->toBeNull()
                ->and($foundTask->id)->toBe($completionTask->id);
        });

    });

    describe('AgendaCreationTaskHandler', function (): void {
        test('findExistingTask returns the creation task', function (): void {
            [$meeting, $creationTask] = $this->createMeetingWithCreationTask();

            $handler = app(AgendaCreationTaskHandler::class);
            $foundTask = $handler->findExistingTask($meeting);

            expect($foundTask)->not->toBeNull()
                ->and($foundTask->id)->toBe($creationTask->id);
        });

        test('completeForMeeting marks creation task as completed', function (): void {
            [$meeting, $creationTask] = $this->createMeetingWithCreationTask();

            expect($creationTask->completed_at)->toBeNull();

            $handler = app(AgendaCreationTaskHandler::class);
            $handler->completeForMeeting($meeting);

            $creationTask->refresh();

            expect($creationTask->completed_at)->not->toBeNull();
        });
    });

    describe('agenda item type completion rules', function (): void {
        test('informational agenda items are counted as complete without votes', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            AgendaItem::factory()
                ->informational()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            AgendaItem::factory()
                ->informational()
                ->create(['meeting_id' => $meeting->id, 'order' => 2]);

            // Get the latest completed task (tasks auto-complete for informational items)
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->latest('id')
                ->firstOrFail();

            // Task should be auto-completed with correct counts
            // Note: The latest task has 2 items (created after second item was added)
            expect($completionTask->metadata['items_total'])->toBe(2)
                ->and($completionTask->metadata['items_completed'])->toBe(2)
                ->and($completionTask->completed_at)->not->toBeNull();
        });

        test('deferred agenda items are counted as complete without votes', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            AgendaItem::factory()
                ->deferred()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            AgendaItem::factory()
                ->deferred()
                ->create(['meeting_id' => $meeting->id, 'order' => 2]);

            // Get the latest completed task (tasks auto-complete for deferred items)
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->latest('id')
                ->firstOrFail();

            // Task should be auto-completed with correct counts
            // Note: The latest task has 2 items (created after second item was added)
            expect($completionTask->metadata['items_total'])->toBe(2)
                ->and($completionTask->metadata['items_completed'])->toBe(2)
                ->and($completionTask->completed_at)->not->toBeNull();
        });

        test('voting agenda items without main vote are counted as incomplete', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            AgendaItem::factory()
                ->voting()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            // Get fresh task
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->firstOrFail();

            $meeting->refresh();

            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            // Voting item without vote is incomplete
            expect($completionTask->metadata['items_total'])->toBe(1)
                ->and($completionTask->metadata['items_completed'])->toBe(0)
                ->and($completionTask->completed_at)->toBeNull();
        });

        test('voting agenda items with incomplete main vote are counted as incomplete', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            $agendaItem = AgendaItem::factory()
                ->voting()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            // Create incomplete vote (missing student_vote)
            Vote::create([
                'agenda_item_id' => $agendaItem->id,
                'is_main' => true,
                'student_vote' => null, // Missing required field
                'decision' => 'positive',
                'student_benefit' => 'positive',
            ]);

            // Get fresh task
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->firstOrFail();

            $meeting->refresh();

            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            // Voting item with incomplete vote is incomplete
            expect($completionTask->metadata['items_total'])->toBe(1)
                ->and($completionTask->metadata['items_completed'])->toBe(0)
                ->and($completionTask->completed_at)->toBeNull();
        });

        test('voting agenda items with complete main vote are counted as complete', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            $agendaItem = AgendaItem::factory()
                ->voting()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            // Create complete vote
            Vote::create([
                'agenda_item_id' => $agendaItem->id,
                'is_main' => true,
                'student_vote' => 'positive',
                'decision' => 'positive',
                'student_benefit' => 'positive',
            ]);

            // Get fresh task
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->firstOrFail();

            $meeting->refresh();

            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            // Voting item with complete vote is complete
            expect($completionTask->metadata['items_total'])->toBe(1)
                ->and($completionTask->metadata['items_completed'])->toBe(1)
                ->and($completionTask->completed_at)->not->toBeNull();
        });

        test('mixed agenda items complete when each type meets its requirements', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            // Add informational item (no vote needed)
            AgendaItem::factory()
                ->informational()
                ->create(['meeting_id' => $meeting->id, 'order' => 1]);

            // Add deferred item (no vote needed)
            AgendaItem::factory()
                ->deferred()
                ->create(['meeting_id' => $meeting->id, 'order' => 2]);

            // Add voting item with complete vote
            $votingItem = AgendaItem::factory()
                ->voting()
                ->create(['meeting_id' => $meeting->id, 'order' => 3]);

            Vote::create([
                'agenda_item_id' => $votingItem->id,
                'is_main' => true,
                'student_vote' => 'negative',
                'decision' => 'positive',
                'student_benefit' => 'negative',
            ]);

            // Get fresh task
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->firstOrFail();

            $meeting->refresh();

            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            // All 3 items should be complete
            expect($completionTask->metadata['items_total'])->toBe(3)
                ->and($completionTask->metadata['items_completed'])->toBe(3)
                ->and($completionTask->completed_at)->not->toBeNull();
        });

        test('agenda items with null type are counted as incomplete', function (): void {
            [$meeting] = $this->createMeetingWithCompletionTask(agendaItemCount: 0);

            // Add an item with null type
            AgendaItem::factory()
                ->create([
                    'meeting_id' => $meeting->id,
                    'order' => 1,
                    'type' => null,
                ]);

            // Get fresh task
            $completionTask = Task::query()
                ->where('taskable_type', MorphMap::alias(Meeting::class))
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->firstOrFail();

            $meeting->refresh();

            $handler = app(AgendaCompletionTaskHandler::class);
            $handler->updateProgressForMeeting($meeting);

            $completionTask->refresh();

            // Item with null type is incomplete
            expect($completionTask->metadata['items_total'])->toBe(1)
                ->and($completionTask->metadata['items_completed'])->toBe(0)
                ->and($completionTask->completed_at)->toBeNull();
        });
    });

    describe('due dates', function (): void {
        test('creating the agenda is due 3 days after the meeting', function (): void {
            [$meeting, $creationTask] = $this->createMeetingWithCreationTask();

            expect($creationTask->due_date->toDateString())->toBe($meeting->start_time->addDays(3)->toDateString());
        });

        test('filling in an agenda recorded with the meeting is due 7 days after it', function (): void {
            [$meeting, $completionTask] = $this->createMeetingWithCompletionTask(1);

            expect($completionTask->due_date->toDateString())->toBe($meeting->start_time->addDays(7)->toDateString());
        });

        test('an agenda added later is due 7 days after the meeting', function (): void {
            [$meeting] = $this->createMeetingWithCreationTask();

            AgendaItem::factory()->create(['meeting_id' => $meeting->id, 'order' => 1]);

            $completionTask = Task::query()
                ->where('taskable_id', $meeting->id)
                ->where('action_type', ActionType::AgendaCompletion)
                ->firstOrFail();

            expect($completionTask->due_date->toDateString())->toBe($meeting->start_time->addDays(7)->toDateString());
        });
    });

    test('recording the vote on the agenda item page advances the task', function (): void {
        [$meeting, $task] = $this->createMeetingWithCompletionTask(1);
        $item = $meeting->agendaItems->first();

        $editor = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $meeting->institutions->first()->tenant);
        asUser($editor)
            ->patch(route('agendaItems.update', $item), [
                'type' => AgendaItemType::Voting->value,
                'votes' => [[
                    'is_main' => true,
                    'decision' => 'positive',
                    'student_vote' => 'positive',
                    'student_benefit' => 'positive',
                ]],
            ])
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $task->refresh();

        expect($task->metadata['items_completed'])->toBe(1)
            ->and($task->completed_at)->not->toBeNull();
    });
});

/** Anyone may follow an active institution, so a follower hears only about meetings they may read. */
function publishInstitutionMeetings(Institution $institution): void
{
    $type = InstitutionType::factory()->create();
    $settings = app(MeetingSettings::class);
    $settings->fill(['public_meeting_institution_type_ids' => [...$settings->public_meeting_institution_type_ids, $type->id]])->save();
    $institution->types()->attach($type);
}

describe('restoring a trashed meeting', function (): void {
    $agendaTasks = fn (Meeting $meeting) => Task::query()
        ->where('taskable_type', MorphMap::alias(Meeting::class))
        ->where('taskable_id', $meeting->id)
        ->whereIn('action_type', [ActionType::AgendaCreation, ActionType::AgendaCompletion]);

    test('brings back the agenda creation task of a meeting without an agenda', function () use ($agendaTasks): void {
        [$meeting] = $this->createMeetingWithCreationTask();

        $meeting->delete();
        expect($agendaTasks($meeting)->count())->toBe(0);

        $meeting->restore();

        expect($agendaTasks($meeting)->sole())
            ->action_type->toBe(ActionType::AgendaCreation)
            ->completed_at->toBeNull();
    });

    test('brings back the completion task with the agenda progress', function () use ($agendaTasks): void {
        [$meeting] = $this->createMeetingWithCompletionTask(2);

        $meeting->delete();
        $meeting->restore();

        expect($agendaTasks($meeting)->sole())
            ->action_type->toBe(ActionType::AgendaCompletion)
            ->completed_at->toBeNull()
            ->and($agendaTasks($meeting)->sole()->metadata['items_total'])->toBe(2);
    });

    test('keeps the completed task, creates no duplicate, and mails nobody for a meeting whose agenda is filled in', function () use ($agendaTasks): void {
        [$meeting, $task] = $this->createMeetingWithCompletionTask(2);
        $meeting->agendaItems->each->update(['type' => AgendaItemType::Informational]);
        $completedAt = $task->fresh()->completed_at;

        $meeting->delete();
        Notification::fake();
        $meeting->restore();

        $kept = $agendaTasks($meeting)->sole();
        expect($kept->id)->toBe($task->id)
            ->and($kept->completed_at->equalTo($completedAt))->toBeTrue();
        Notification::assertNothingSent();
    });

    test('does not revive a cancelled agenda task or create a new one', function () use ($agendaTasks): void {
        [$meeting, $task] = $this->createMeetingWithCreationTask();
        $cancelledAt = now()->startOfSecond();
        $task->update(['completed_at' => $cancelledAt, 'cancelled_at' => $cancelledAt]);

        $meeting->delete();
        Notification::fake();
        $meeting->restore();

        $kept = $agendaTasks($meeting)->sole();
        expect($kept->id)->toBe($task->id)
            ->and($kept->cancelled_at?->equalTo($cancelledAt))->toBeTrue()
            ->and($kept->completed_at?->equalTo($cancelledAt))->toBeTrue();
        Notification::assertNothingSent();
    });

    test('reopens a kept completed task without duplicating it and refreshes its assignees when the agenda is incomplete', function () use ($agendaTasks): void {
        [$meeting, $task] = $this->createMeetingWithCompletionTask(1, InstitutionScope::Vusa);
        $item = $meeting->agendaItems->sole();
        $item->update(['type' => AgendaItemType::Voting]);
        Vote::factory()->for($item, 'agendaItem')->create(['decision' => 'positive']);
        expect($task->fresh()->completed_at)->not->toBeNull();

        $meeting->delete();

        $institution = $meeting->institutions->sole();
        $cadence = Cadence::factory()->for($institution)->create([
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);
        $secretary = User::factory()->create();
        InstitutionSecretary::create([
            'institution_id' => $institution->id,
            'cadence_id' => $cadence->id,
            'user_id' => $secretary->id,
        ]);
        // Switching to an external body requires student_vote, making the agenda incomplete.
        $institution->types()->sync([InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create()->id]);

        $meeting->restore();

        $reopened = $agendaTasks($meeting)->sole();
        expect($reopened->id)->toBe($task->id)
            ->and($reopened->completed_at)->toBeNull()
            ->and($reopened->users()->pluck('users.id')->all())->toBe([$secretary->id]);
    });
});
