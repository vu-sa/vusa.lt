<?php

use App\Actions\ResolveTaskAssignees;
use App\Enums\ResponsibilityPurpose;
use App\Events\MeetingFullyCreated;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeUser($this->tenant);
    $this->admin->assignRole(config('permission.super_admin_role_name'));

    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->cadence = Cadence::factory()->forYear(2025)->create(['institution_id' => $this->institution->id]);

    $duty = Duty::factory()->for($this->institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

    $this->member = User::factory()->create();
    $this->member->duties()->attach($duty, ['start_date' => '2019-01-01', 'end_date' => null]);

    $this->nominee = User::factory()->create();

    $this->meeting = Meeting::factory()->hasAttached($this->institution)->create([
        'start_time' => '2025-11-01 10:00:00',
    ]);
    AgendaItem::factory()->create(['meeting_id' => $this->meeting->id]);
    $this->meeting->load('agendaItems');

    event(new MeetingFullyCreated($this->meeting));

    $this->task = Task::query()
        ->where('taskable_type', MorphMap::alias(Meeting::class))
        ->where('taskable_id', $this->meeting->id)
        ->where('action_type', ActionType::AgendaCompletion)
        ->firstOrFail();
});

test('the open task starts with the members active at the meeting date', function (): void {
    expect($this->task->users()->pluck('users.id')->all())->toBe([$this->member->id]);
});

test('a meeting on a shared cadence day uses the newer secretary roster', function (): void {
    $this->travelTo('2026-07-01 14:00:00');
    $this->cadence->update(['end_date' => '2026-07-01']);
    $new = Cadence::factory()->forYear(2026)->create(['institution_id' => $this->institution->id]);
    InstitutionSecretary::create([
        'institution_id' => $this->institution->id, 'cadence_id' => $this->cadence->id, 'user_id' => $this->member->id,
    ]);
    InstitutionSecretary::create([
        'institution_id' => $this->institution->id, 'cadence_id' => $new->id, 'user_id' => $this->nominee->id,
    ]);
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()]);

    expect(ResolveTaskAssignees::forMeeting($meeting)->pluck('id')->all())->toBe([$this->nominee->id]);
});

test('nominating a secretary takes the open task off the membership', function (): void {
    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [$this->nominee->id],
    ])->assertRedirect();

    expect($this->task->fresh()->users()->pluck('users.id')->all())->toBe([$this->nominee->id]);
});

test('emptying the roster hands the open task back to the members', function (): void {
    InstitutionSecretary::create([
        'institution_id' => $this->institution->id,
        'cadence_id' => $this->cadence->id,
        'user_id' => $this->nominee->id,
    ]);

    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [],
    ])->assertRedirect();

    expect($this->task->fresh()->users()->pluck('users.id')->all())->toBe([$this->member->id]);
});

test('re-staffing clears an open roster when nobody was eligible at the meeting date', function (): void {
    $duty = $this->member->duties()->firstOrFail();
    $this->member->duties()->updateExistingPivot($duty->id, ['start_date' => '2026-01-01']);

    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [],
    ])->assertRedirect();

    expect($this->task->fresh()->users)->toBeEmpty();
});

test('a completed task is left alone', function (): void {
    $this->task->update(['completed_at' => now()]);

    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [$this->nominee->id],
    ])->assertRedirect();

    expect($this->task->fresh()->users()->pluck('users.id')->all())->toBe([$this->member->id]);
});

test('a meeting outside the edited term keeps its own assignees', function (): void {
    $oldMeeting = Meeting::factory()->hasAttached($this->institution)->create([
        'start_time' => '2021-03-01 10:00:00',
    ]);
    AgendaItem::factory()->create(['meeting_id' => $oldMeeting->id]);
    $oldMeeting->load('agendaItems');
    event(new MeetingFullyCreated($oldMeeting));

    $oldTask = Task::query()
        ->where('taskable_id', $oldMeeting->id)
        ->where('action_type', ActionType::AgendaCompletion)
        ->firstOrFail();

    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [$this->nominee->id],
    ])->assertRedirect();

    expect($oldTask->fresh()->users()->pluck('users.id')->all())->toBe([$this->member->id]);
});

test('re-syncing sends nobody a task-assigned notification', function (): void {
    // Cutting mail down is the point of the feature; re-staffing a term must not
    // itself produce a burst of it.
    Notification::fake();

    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [$this->nominee->id],
    ])->assertRedirect();

    Notification::assertNotSentTo($this->nominee, TaskAssignedNotification::class);
});

describe('switching between the shared ladder and own terms', function (): void {
    beforeEach(function (): void {
        // Start the institution on the shared ladder, with the nominee carrying the task.
        $this->cadence->update(['institution_id' => null]);

        asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
            'cadence_id' => $this->cadence->id,
            'user_ids' => [$this->nominee->id],
        ])->assertRedirect();
    });

    test('an own term that leaves the meeting uncovered hands the task back to the members', function (): void {
        Cadence::factory()->forYear(2026)->create(['institution_id' => $this->institution->id]);

        expect($this->task->fresh()->users()->pluck('users.id')->all())->toBe([$this->member->id]);
    });

    test('dropping the last own term gives the task back to the shared roster', function (): void {
        $override = Cadence::factory()->forYear(2026)->create(['institution_id' => $this->institution->id]);

        asUser($this->admin)->delete(route('settings.cadences.destroy', $override))->assertRedirect();

        expect($this->task->fresh()->users()->pluck('users.id')->all())->toBe([$this->nominee->id]);
    });
});

test('an unstaffed term that comes to overlap the staffed one takes the task, and gives it back', function (bool $shared): void {
    $owner = $shared ? null : $this->institution->id;
    $this->cadence->update(['institution_id' => $owner]);
    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id,
        'user_ids' => [$this->nominee->id],
    ])->assertRedirect();
    $carriers = fn (): array => $this->task->fresh()->users()->pluck('users.id')->all();
    $dates = fn (string $start, string $end): array => ['institution_id' => $owner, 'start_date' => $start, 'end_date' => $end];

    // Of two terms covering the 2025-11-01 meeting, the one that starts first applies.
    asUser($this->admin)->post(route('settings.cadences.store'), $dates('2025-06-01', '2025-12-31'))->assertSessionHasNoErrors();
    expect($carriers())->toBe([$this->member->id], 'after adding');

    $overlapping = Cadence::query()->whereDate('start_date', '2025-06-01')->sole();
    asUser($this->admin)->patch(route('settings.cadences.update', $overlapping), $dates('2025-06-01', '2025-09-30'))->assertSessionHasNoErrors();
    expect($carriers())->toBe([$this->nominee->id], 'after shortening');

    asUser($this->admin)->patch(route('settings.cadences.update', $overlapping), $dates('2025-06-01', '2025-12-31'))->assertSessionHasNoErrors();
    expect($carriers())->toBe([$this->member->id], 'after extending');

    asUser($this->admin)->delete(route('settings.cadences.destroy', $overlapping))->assertRedirect();
    expect($carriers())->toBe([$this->nominee->id], 'after deleting');
})->with(['shared terms' => true, 'own terms' => false]);
