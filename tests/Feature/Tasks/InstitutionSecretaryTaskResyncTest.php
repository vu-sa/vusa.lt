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
    $this->cadence = Cadence::factory()->forYear(2025)->create();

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
    $new = Cadence::factory()->forYear(2026)->create();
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

test('a moved source meeting resyncs follower tasks on both sides of the changed boundary', function (): void {
    $source = Institution::factory()->for($this->tenant)->create();
    $this->institution->update(['cadence_institution_id' => $source->id]);
    $opening = Meeting::factory()->hasAttached($source)->create(['start_time' => '2025-12-01 10:00']);
    $source->cadenceStarts()->create(['cadence_id' => $this->cadence->id, 'date' => '2025-12-01', 'meeting_id' => $opening->id]);
    asUser($this->admin)->put(route('institutions.secretaries.update', $this->institution), [
        'cadence_id' => $this->cadence->id, 'user_ids' => [$this->nominee->id],
    ])->assertRedirect();
    $carriers = fn (): array => $this->task->fresh()->users()->pluck('users.id')->all();
    expect($carriers())->toBe([$this->member->id]);

    $opening->update(['start_time' => '2025-10-15 10:00']);
    expect($carriers())->toBe([$this->nominee->id]);

    $opening->update(['start_time' => '2025-12-01 10:00']);
    expect($carriers())->toBe([$this->member->id]);

    $this->institution->update(['cadence_institution_id' => null]);
    expect($carriers())->toBe([$this->nominee->id]);
});

test('nominating a secretary creates the agenda task of a recent meeting nobody could carry', function (string $day, bool $created): void {
    $this->travelTo('2026-06-01 12:00');
    $empty = Institution::factory()->for($this->institution->tenant)->create();
    $cadence = $this->cadence;
    $meeting = Meeting::factory()->hasAttached($empty)->create(['start_time' => "{$day} 15:00"]);
    AgendaItem::factory()->for($meeting)->create();
    expect($meeting->tasks()->exists())->toBeFalse();

    foreach ([1, 2] as $attempt) {
        asUser($this->admin)->put(route('institutions.secretaries.update', $empty), [
            'cadence_id' => $cadence->id, 'user_ids' => [$this->nominee->id],
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    expect($meeting->tasks()->with('users')->get()->map(fn (Task $task) => $task->users->modelKeys())->all())
        ->toBe($created ? [[$this->nominee->id]] : []);
})->with(['within 90 days' => ['2026-03-03', true], 'older' => ['2026-03-02', false]]);
