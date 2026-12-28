<?php

use App\Enums\MailingListSyncStatus;
use App\Models\Meeting;
use App\Models\Task;
use App\Models\User;
use App\Notifications\AccessChangedNotification;
use App\Notifications\DutyExpiringNotification;
use App\Notifications\MeetingCreatedNotification;
use App\Notifications\TaskOverdueNotification;
use App\Notifications\TaskReminderNotification;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Scenarios\FakeMailman;
use Tests\Support\Scenarios\ScenarioClock;
use Tests\Support\Scenarios\YearlyHandover;

pest()->use(RefreshDatabase::class);

/*
 * 15 May      the coordinator assigns next term's reps: early access, but not members yet and no mail
 * 31 May      leaving reps are reminded 30 days ahead; the re-elected one is not
 * 28 June     both bodies meet and leave the agenda unfinished
 * 30 June     the last day still counts
 * 1 July      access moves over, each change announced once; who sat in an old meeting may still finish its record
 * 1–12 July   only the re-elected rep is chased about the old agenda
 * 5 July      a new meeting reaches current reps only
 * 30–31 July  30 days after the last holder left, the council's old task is cancelled; the committee's stays
 */

const DAILY_TERM_JOBS = ['task-reminders', 'duty-expiry-reminders', 'access-change-notices', 'cancel-ownerless-agenda-tasks', 'task-overdue-reminders'];

/** How many notifications of one class a person has received. */
function received(User $user, string $class): int
{
    return $user->notifications()->where('type', $class)->count();
}

/** @return array<string, int> */
function receivedByAll(YearlyHandover $story, string $class): array
{
    return collect(['leaving', 'leavingKeepsSenate', 'leavingCommittee', 'reelected', 'incoming', 'incomingCommittee'])
        ->mapWithKeys(fn (string $person): array => [$person => received($story->{$person}, $class)])
        ->filter()->all();
}

function canOpen(User $user, mixed $record): bool
{
    return Gate::forUser($user->fresh())->allows('view', $record->fresh());
}

/** Records a meeting through the real route, as the given person. */
function recordMeeting(User $as, array $payload): Meeting
{
    asUser($as->fresh())->post(route('meetings.store'), $payload)->assertSessionHasNoErrors()->assertSessionMissing('error');

    return Meeting::query()->latest('created_at')->latest('id')->firstOrFail();
}

function agendaTask(Meeting $meeting): Task
{
    return $meeting->tasks()->where('action_type', ActionType::AgendaCompletion)->sole();
}

test('a yearly change of term hands access, tasks and mail to the right people', function (): void {
    $clock = new ScenarioClock($this);
    $clock->jumpTo('2027-05-15 12:00');
    $story = new YearlyHandover(Carbon::parse('2027-07-01'));

    // 15 May: next term is assigned.
    foreach ($story->nextTermSeats() as [$user, $duty]) {
        asUser($story->coordinator)->post(route('dutiables.store'), $story->nextTermPayload($user, $duty))
            ->assertSessionHasNoErrors()->assertSessionMissing('error');
    }

    $clock->jumpTo('2027-05-16 12:00');
    expect(canOpen($story->incoming, $story->council))->toBeTrue('an elected rep reads the body before their term')
        ->and($story->councilSeat->current_users()->pluck('users.id')->all())->toBe([$story->leaving->id]);

    // 31 May: 30 days before the end.
    $clock->advanceTo('2027-05-31 12:00', DAILY_TERM_JOBS);
    expect(receivedByAll($story, DutyExpiringNotification::class))
        ->toBe(['leaving' => 1, 'leavingKeepsSenate' => 1, 'leavingCommittee' => 1]);

    // 28 June: the last meetings of the term.
    $clock->advanceTo('2027-06-28 18:00', DAILY_TERM_JOBS);
    $oldCouncil = recordMeeting($story->leaving, $story->meetingPayload($story->council, Carbon::parse('2027-06-28 15:00')));
    $oldCommittee = recordMeeting($story->leavingCommittee, $story->meetingPayload($story->committee, Carbon::parse('2027-06-28 16:00')));

    expect(agendaTask($oldCouncil)->users()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$story->leaving->id, $story->leavingKeepsSenate->id])
        ->and(agendaTask($oldCommittee)->users()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$story->leavingCommittee->id, $story->reelected->id])
        ->and(receivedByAll($story, MeetingCreatedNotification::class))
        ->toBe(['leavingKeepsSenate' => 1, 'reelected' => 1]);

    // 30 June, late evening: still their term.
    $clock->advanceTo('2027-06-30 23:59', DAILY_TERM_JOBS);
    expect(canOpen($story->leaving, $story->council))->toBeTrue('the last day still counts')
        ->and(canOpen($story->leaving, $oldCouncil))->toBeTrue()
        ->and(receivedByAll($story, AccessChangedNotification::class))->toBeEmpty();

    $remindersBefore = receivedByAll($story, TaskReminderNotification::class);

    // 1 July, just past midnight, before any job has run.
    $clock->jumpTo('2027-07-01 00:01');
    expect(canOpen($story->leaving, $story->council))->toBeFalse('access ends with the term, not with a nightly job')
        ->and(canOpen($story->leavingKeepsSenate, $story->council))->toBeFalse()
        ->and(canOpen($story->leavingKeepsSenate, $story->senate))->toBeTrue()
        ->and(canOpen($story->reelected, $story->committee))->toBeTrue()
        ->and(Gate::forUser($story->leaving->fresh())->allows('update', $oldCouncil->fresh()))->toBeTrue('who sat in a meeting may still finish its record')
        ->and($story->councilSeat->current_users()->pluck('users.id')->all())->toBe([$story->incoming->id])
        ->and($story->councilSeatLeftEmpty->current_users()->exists())->toBeFalse()
        ->and(ownOpenTasks($story->leaving))->toBe([agendaTask($oldCouncil)->id], 'the last agenda stays on the list of who can still finish it');

    asUser($story->leaving->fresh())
        ->post(route('meetings.store'), $story->meetingPayload($story->council, Carbon::parse('2027-07-02 15:00')))
        ->assertForbidden();

    $clock->advanceTo('2027-07-01 12:00', DAILY_TERM_JOBS);
    $announced = receivedByAll($story, AccessChangedNotification::class);
    expect($announced)->toMatchArray(['leaving' => 1, 'leavingKeepsSenate' => 1, 'leavingCommittee' => 1, 'incoming' => 1, 'incomingCommittee' => 1]);

    $clock->rerun(DAILY_TERM_JOBS);
    $clock->advanceTo('2027-07-04 12:00', DAILY_TERM_JOBS);
    expect(receivedByAll($story, AccessChangedNotification::class))->toBe($announced);

    // 5 July: the new term's first meetings.
    $clock->jumpTo('2027-07-05 13:00');
    $noticesBefore = receivedByAll($story, MeetingCreatedNotification::class);
    $newCouncil = recordMeeting($story->incoming, $story->meetingPayload($story->council, Carbon::parse('2027-07-05 10:00')));
    $newCommittee = recordMeeting($story->incomingCommittee, $story->meetingPayload($story->committee, Carbon::parse('2027-07-05 11:00')));

    expect(agendaTask($newCouncil)->users()->pluck('users.id')->all())->toBe([$story->incoming->id])
        ->and(agendaTask($newCommittee)->users()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$story->incomingCommittee->id, $story->reelected->id])
        ->and(receivedByAll($story, MeetingCreatedNotification::class))
        ->toBe([...$noticesBefore, 'reelected' => $noticesBefore['reelected'] + 1]);

    // The old agendas fell due on 5 July; only the re-elected rep still hears about one.
    $clock->advanceTo('2027-07-12 15:00', DAILY_TERM_JOBS);
    $overdue = receivedByAll($story, TaskOverdueNotification::class);
    $remindersAfter = receivedByAll($story, TaskReminderNotification::class);
    expect($overdue)->toHaveKey('reelected')->not->toHaveKeys(['leaving'])->not->toHaveKeys(['leavingKeepsSenate'])->not->toHaveKeys(['leavingCommittee']);
    foreach (['leaving', 'leavingKeepsSenate', 'leavingCommittee'] as $person) {
        expect($remindersAfter[$person] ?? 0)->toBe($remindersBefore[$person] ?? 0, "{$person} was reminded after the term ended");
    }

    // 30 days of grace, then the council's paperwork is written off.
    $clock->advanceTo('2027-07-30 12:00', DAILY_TERM_JOBS);
    expect(agendaTask($oldCouncil)->cancelled_at)->toBeNull()
        ->and(ownOpenTasks($story->leaving))->toBe([agendaTask($oldCouncil)->id]);

    $clock->advanceTo('2027-07-31 12:00', DAILY_TERM_JOBS);
    expect(agendaTask($oldCouncil)->cancelled_at)->not->toBeNull()
        ->and(ownOpenTasks($story->leaving))->toBeEmpty()
        ->and(agendaTask($oldCommittee)->cancelled_at)->toBeNull()
        ->and(ownOpenTasks($story->leavingCommittee))->toBe([], 'a task the re-elected rep still has leaves the other list')
        ->and(agendaTask($oldCommittee)->completed_at)->toBeNull()
        ->and(agendaTask($newCouncil)->cancelled_at)->toBeNull();
});

/*
 * 15 May      next term is assigned; neither list changes
 * 28 June     the senate meets: its agenda task goes to the nominated secretary, not the senate rep
 * 30 June     leaving reps are still on both lists
 * 1 July      the reps' list (2 of 4 leave) follows by itself; the council's (2 of 2 leave) waits for a review
 *             once an admin confirms it, only the new rep is left
 * 5 July      the senate has no secretary for the new term: the task goes to its rep, June's stays with the secretary
 */
test('mailing lists and a term secretary follow the change of term', function (): void {
    $mailman = new FakeMailman;
    $clock = new ScenarioClock($this);
    $clock->jumpTo('2027-05-15 12:00');
    $story = new YearlyHandover(Carbon::parse('2027-07-01'));
    $secretary = $story->nominateSenateSecretary();
    ['reps' => $reps, 'council' => $council] = $story->mailingLists();
    $admin = makeAdminUser($story->tenant);
    $emails = fn (User ...$people): array => collect($people)->pluck('email')->sort()->values()->all();
    $repsBefore = $emails($story->leaving, $story->leavingKeepsSenate, $story->leavingCommittee, $story->reelected);
    $councilBefore = $emails($story->leaving, $story->leavingKeepsSenate);
    $clock->advanceTo('2027-05-16 12:00', ['sync-mailing-lists']);
    expect($mailman->roster($reps))->toBe($repsBefore)->and($mailman->roster($council))->toBe($councilBefore);

    foreach ($story->nextTermSeats() as [$user, $duty]) {
        asUser($story->coordinator)->post(route('dutiables.store'), $story->nextTermPayload($user, $duty))
            ->assertSessionHasNoErrors()->assertSessionMissing('error');
    }
    expect($mailman->roster($reps))->toBe($repsBefore)->and($mailman->roster($council))->toBe($councilBefore);

    $clock->jumpTo('2027-06-28 18:00');
    $june = recordMeeting($story->coordinator, $story->meetingPayload($story->senate, Carbon::parse('2027-06-28 15:00')));
    expect(agendaTask($june)->users()->pluck('users.id')->all())->toBe([$secretary->id]);

    $clock->advanceTo('2027-06-30 23:59', ['sync-mailing-lists']);
    expect($mailman->roster($reps))->toBe($repsBefore)->and($mailman->roster($council))->toBe($councilBefore);

    $clock->advanceTo('2027-07-01 12:00', ['sync-mailing-lists']);
    expect($mailman->roster($reps))->toBe($emails($story->leavingKeepsSenate, $story->reelected, $story->incoming, $story->incomingCommittee))
        ->and($mailman->roster($council))->toBe($councilBefore)
        ->and($council->fresh()->last_sync_status)->toBe(MailingListSyncStatus::NeedsReview);

    $token = asUserWithInertia($admin)->get(route('mailingLists.show', $council), [
        'X-Inertia-Partial-Component' => 'Admin/MailingLists/ShowMailingList',
        'X-Inertia-Partial-Data' => 'diff',
    ])->assertOk()->json('props.diff.preview_token');
    asUser($admin)->post(route('mailingLists.sync', $council), ['preview_token' => $token])->assertSessionMissing('error');
    expect($mailman->roster($council))->toBe($emails($story->incoming))
        ->and($council->fresh()->last_sync_status)->toBe(MailingListSyncStatus::Synced);

    $clock->jumpTo('2027-07-05 18:00');
    $july = recordMeeting($story->coordinator, $story->meetingPayload($story->senate, Carbon::parse('2027-07-05 15:00')));
    expect(agendaTask($july)->users()->pluck('users.id')->all())->toBe([$story->leavingKeepsSenate->id])
        ->and(agendaTask($june)->users()->pluck('users.id')->all())->toBe([$secretary->id]);
});

/** @return list<string> */
function ownOpenTasks(User $user): array
{
    return collect(asUser($user->fresh())->getJson(route('api.v1.admin.tasks.index'))->assertOk()->json('data.items'))
        ->whereNull('completed_at')->pluck('id')->all();
}

test('a scenario fails when it names a job the schedule no longer has', function (): void {
    expect(fn () => new ScenarioClock($this)->advanceTo(now()->addDay(), ['renamed-job']))
        ->toThrow(RuntimeException::class, 'renamed-job');
});
