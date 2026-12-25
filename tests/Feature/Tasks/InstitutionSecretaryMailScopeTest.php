<?php

use App\Enums\AgendaItemType;
use App\Enums\NotificationType;
use App\Enums\ResponsibilityPurpose;
use App\Events\MeetingFullyCreated;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\NotificationDigestQueue;
use App\Models\Pivots\AgendaItem;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\MeetingCreatedNotification;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskAutoCompletedNotification;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;

/**
 * Nominating a secretary is meant to keep a sitting of a large body out of every
 * member's inbox (O22). These assert the whole way through: assignment, the mail scheduled for
 * it, and the mail scheduled when it auto-completes.
 *
 * Notifications are deliberately NOT faked — "a mail is scheduled" means a row in
 * `notification_digest_queue`, which only QueueNotificationForDigest writes, off a real send.
 */
pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['queue.default' => 'sync']);

    $this->institution = Institution::factory()->for(Tenant::query()->first())->create();

    $this->cadence = Cadence::factory()->create([
        'institution_id' => $this->institution->id,
        'start_date' => now()->subMonths(6)->toDateString(),
        'end_date' => now()->addMonths(6)->toDateString(),
    ]);

    $duty = Duty::factory()->for($this->institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);

    // Three people who hold a seat right now, and would all be mailed without a nomination.
    $this->members = User::factory()->count(3)->create();
    $this->members->each(fn (User $member) => $member->duties()->attach($duty, [
        'start_date' => now()->subYear()->toDateString(),
        'end_date' => null,
    ]));

    $this->secretary = User::factory()->create();
});

function nominateSecretary(Institution $institution, Cadence $cadence, User $user): void
{
    InstitutionSecretary::create([
        'institution_id' => $institution->id,
        'cadence_id' => $cadence->id,
        'user_id' => $user->id,
    ]);
}

function meetingNeedingItsAgendaFilled(Institution $institution): Meeting
{
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()]);

    // DutyType null, so the item counts as unfilled and the task stays open.
    AgendaItem::factory()->count(2)->sequentialOrder()->create(['meeting_id' => $meeting->id]);

    $meeting->load('agendaItems');
    event(new MeetingFullyCreated($meeting));

    return $meeting;
}

function agendaCompletionTaskFor(Meeting $meeting): Task
{
    return Task::query()
        ->where('taskable_type', MorphMap::alias(Meeting::class))
        ->where('taskable_id', $meeting->id)
        ->where('action_type', ActionType::AgendaCompletion)
        ->firstOrFail();
}

/**
 * Fill every agenda item so the completion task auto-completes on the last save.
 */
function fillEveryAgendaItem(Meeting $meeting): void
{
    $meeting->agendaItems()->get()->each(function (AgendaItem $item): void {
        $item->type = AgendaItemType::Informational;
        $item->save();
    });
}

/**
 * The mail scheduled for one person, by notification class.
 *
 * @return array<int, string>
 */
function scheduledMailFor(User $user): array
{
    return NotificationDigestQueue::query()
        ->where('user_id', $user->id)
        ->pluck('notification_class')
        ->all();
}

/**
 * The notification classes stored for one person. A task due within a week is act-tier: it is
 * mailed at once and never enters the digest queue, so this is where it shows up.
 *
 * @return array<int, string>
 */
function receivedBy(User $user): array
{
    return $user->notifications()->pluck('type')->all();
}

test('the secretary carries the task alone and is the only one mailed about it', function (): void {
    nominateSecretary($this->institution, $this->cadence, $this->secretary);

    $meeting = meetingNeedingItsAgendaFilled($this->institution);

    expect(agendaCompletionTaskFor($meeting)->users()->pluck('users.id')->all())
        ->toBe([$this->secretary->id])
        ->and(receivedBy($this->secretary))->toContain(MeetingCreatedNotification::class)
        ->not->toContain(TaskAssignedNotification::class);

    $this->members->each(fn (User $member) => expect(receivedBy($member))
        ->not->toContain(MeetingCreatedNotification::class));
});

test('auto-completing the agenda tells the secretary, not the members', function (): void {
    nominateSecretary($this->institution, $this->cadence, $this->secretary);

    $meeting = meetingNeedingItsAgendaFilled($this->institution);
    NotificationDigestQueue::query()->delete();

    fillEveryAgendaItem($meeting);

    expect(agendaCompletionTaskFor($meeting)->completed_at)->not->toBeNull()
        ->and(receivedBy($this->secretary))->toContain(TaskAutoCompletedNotification::class);

    $this->members->each(fn (User $member) => expect(receivedBy($member))->not->toContain(TaskAutoCompletedNotification::class)
        ->and(scheduledMailFor($member))->toBeEmpty());
});

test('a repopulated completion keeps the bell without adding a digest in the queue worker', function (): void {
    nominateSecretary($this->institution, $this->cadence, $this->secretary);
    $this->secretary->update(['notification_preferences' => [
        'types' => [NotificationType::TaskAutoCompleted->value => ['email' => 'digest']],
    ]]);

    $meeting = meetingNeedingItsAgendaFilled($this->institution);
    $meeting->agendaItems()->toBase()->update(['type' => AgendaItemType::Informational->value]);

    $queue = Queue::fake([SendQueuedNotifications::class]);
    $this->travelTo($meeting->start_time->copy()->subMinute());
    $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();

    $jobs = $queue->pushed(SendQueuedNotifications::class, fn ($job) => $job->notification instanceof TaskAutoCompletedNotification
        && $job->channels === ['database']);
    expect($jobs)->toHaveCount(1)
        ->and(agendaCompletionTaskFor($meeting)->completed_at)->not->toBeNull();

    unserialize(serialize($jobs->sole()))->handle(app(ChannelManager::class));

    expect(receivedBy($this->secretary))->toContain(TaskAutoCompletedNotification::class)
        ->and(scheduledMailFor($this->secretary))->not->toContain(TaskAutoCompletedNotification::class);
});

test('repopulating an already complete meeting without a task creates nothing and notifies nobody', function (): void {
    nominateSecretary($this->institution, $this->cadence, $this->secretary);
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()]);
    AgendaItem::factory()->createQuietly(['meeting_id' => $meeting->id, 'type' => AgendaItemType::Informational]);

    $queue = Queue::fake([SendQueuedNotifications::class]);
    $this->travelTo($meeting->start_time->copy()->subMinute());
    $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();

    expect($meeting->tasks()->exists())->toBeFalse();
    $queue->assertNotPushed(SendQueuedNotifications::class);
});

test('a task reopened after the nomination is re-staffed, and mails only the secretary', function (): void {
    // The production case: the task was assigned and completed while the body still
    // carried it collectively, so the nomination could not touch it — the re-sync leaves
    // completed tasks alone. Reopening it must not revive that roster.
    $meeting = meetingNeedingItsAgendaFilled($this->institution);
    $task = agendaCompletionTaskFor($meeting);

    expect($task->users()->pluck('users.id')->all())
        ->toEqualCanonicalizing($this->members->pluck('id')->all());

    fillEveryAgendaItem($meeting);
    expect($task->fresh()->completed_at)->not->toBeNull();

    nominateSecretary($this->institution, $this->cadence, $this->secretary);
    expect($task->fresh()->users()->pluck('users.id')->all())
        ->toEqualCanonicalizing($this->members->pluck('id')->all());

    // A voting item with no vote behind it is unfilled again, which reopens the task.
    $reopener = $meeting->agendaItems()->first();
    $reopener->type = AgendaItemType::Voting;
    $reopener->save();

    expect($task->fresh()->completed_at)->toBeNull()
        ->and($task->fresh()->users()->pluck('users.id')->all())->toBe([$this->secretary->id]);

    NotificationDigestQueue::query()->delete();

    $reopener->type = AgendaItemType::Informational;
    $reopener->save();

    expect($task->fresh()->completed_at)->not->toBeNull()
        ->and(receivedBy($this->secretary))->toContain(TaskAutoCompletedNotification::class);

    $this->members->each(fn (User $member) => expect(scheduledMailFor($member))->toBeEmpty());
});

test('extending a term over a meeting hands its open task to the secretary', function (): void {
    nominateSecretary($this->institution, $this->cadence, $this->secretary);

    // Held after the term ends, so it falls back to the membership.
    $meeting = Meeting::factory()->hasAttached($this->institution)->create([
        'start_time' => now()->addMonths(9),
    ]);
    AgendaItem::factory()->create(['meeting_id' => $meeting->id]);
    $meeting->load('agendaItems');
    event(new MeetingFullyCreated($meeting));

    $task = agendaCompletionTaskFor($meeting);
    expect($task->users()->pluck('users.id')->all())
        ->toEqualCanonicalizing($this->members->pluck('id')->all());

    $this->cadence->update(['end_date' => now()->addYear()->toDateString()]);

    expect($task->fresh()->users()->pluck('users.id')->all())->toBe([$this->secretary->id]);
});

test('an empty roster on reopen keeps the prior assignees', function (): void {
    $meeting = meetingNeedingItsAgendaFilled($this->institution);
    $task = agendaCompletionTaskFor($meeting);
    fillEveryAgendaItem($meeting);
    expect($task->fresh()->completed_at)->not->toBeNull();

    $meeting->updateQuietly(['start_time' => now()->subYears(2)]);
    $item = $meeting->agendaItems()->firstOrFail();
    $item->update(['type' => AgendaItemType::Voting]);

    expect($task->fresh()->completed_at)->toBeNull()
        ->and($task->users()->pluck('users.id')->all())->toEqualCanonicalizing($this->members->pluck('id')->all());
});
