<?php

use App\Enums\MailingListSourceType;
use App\Enums\MailingListSyncStatus;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\MailingList;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TaskReminderNotification;
use Database\Seeders\TypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\AssertionFailedError;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\Support\Scenarios\FakeMailman;
use Tests\Support\Scenarios\ScenarioClock;
use Tests\Support\Scenarios\TermRules;

pest()->use(RefreshDatabase::class);

/*
 * Random but repeatable edits of terms, cadences, secretaries and meetings across a change of term, through the
 * real routes and daily jobs. Task assignees and list members are stored copies; TermRules says what they should be.
 *
 * SIMULATION_SEED and SIMULATION_STEPS control longer runs (tests/README.md "Simulations").
 */

const NIGHTLY_JOBS = ['sync-mailing-lists', 'task-reminders', 'duty-expiry-reminders', 'access-change-notices', 'cancel-ownerless-agenda-tasks'];

/** @return array<string, array{meeting: string, closed: bool, cancelled: ?string, users: list<string>}> */
function agendaTasks(): array
{
    $users = DB::table('task_user')->orderBy('user_id')->get()->groupBy('task_id')->map(fn ($rows) => $rows->pluck('user_id')->all());

    return DB::table('tasks')->where('taskable_type', 'meeting')->orderBy('id')->get()->mapWithKeys(fn (object $task): array => [$task->id => [
        'meeting' => $task->taskable_id, 'closed' => $task->completed_at !== null,
        'cancelled' => $task->cancelled_at === null ? null : substr($task->cancelled_at, 0, 10), 'users' => $users[$task->id] ?? [],
    ]])->all();
}

function changeAccepted(TestResponse $response): bool
{
    if ($response->isForbidden()) {
        return false;
    }
    $response->assertRedirect();

    return ! session()->has('error') && ! session()->has('errors');
}

/**
 * What a sync leaves on a list: all of it, or nothing when more than half would go or nobody is left.
 *
 * @param  list<string>  $roster
 * @param  list<string>  $wanted
 */
function syncStops(array $roster, array $wanted): bool
{
    $leaving = array_diff($roster, $wanted);

    return $leaving !== [] && ($wanted === [] || count($leaving) > count($roster) / 2);
}

test('random edits around a change of term keep access, tasks and lists right', function (): void {
    $seed = (int) (getenv('SIMULATION_SEED') ?: 36);
    $steps = (int) (getenv('SIMULATION_STEPS') ?: 160);
    $random = new Randomizer(new Mt19937($seed));
    $pick = fn (array $options): mixed => $options === [] ? null : array_values($options)[$random->getInt(0, count($options) - 1)];
    $chance = fn (int $oneIn): bool => $random->getInt(1, $oneIn) === 1;

    $mailman = new FakeMailman;
    $clock = new ScenarioClock($this);
    $clock->jumpTo('2027-05-20 12:00');

    $tenant = Tenant::query()->firstOrFail();
    $admin = makeAdminUser($tenant);
    $coordinator = makeTenantUser('studentu-atstovu-koordinavimas', $tenant);
    foreach ([2026, 2027] as $year) {
        Cadence::factory()->forYear($year)->create();
    }
    $bodies = Institution::factory()->count(3)->for($tenant)->create()->modelKeys();
    $repType = DutyType::query()->findOrFail(TypeSeeder::STUDENT_REPRESENTATIVE_DUTY_TYPE_ID);
    $duties = collect($bodies)->map(function (string $body) use ($repType): string {
        $duty = Duty::factory()->create(['institution_id' => $body, 'email' => null]);
        $duty->types()->attach($repType);

        return $duty->id;
    })->all();
    // The last body changes hands in May instead of July.
    Cadence::factory()->create(['institution_id' => $bodies[2], 'start_date' => '2027-05-25', 'end_date' => '2028-05-24']);

    $people = User::factory()->count(9)->sequence(fn ($sequence) => ['email' => "asmuo{$sequence->index}@vusa.test"])->create();
    $names = $people->mapWithKeys(fn (User $user, int $index): array => [$user->id => "P{$index}"])->all();
    $emails = $people->pluck('email', 'id')->all();
    foreach ($people->take(7) as $index => $user) {
        $user->duties()->attach($duties[$index % 3], ['start_date' => '2026-07-01', 'end_date' => '2027-06-30']);
    }

    $excluded = $people[0]->id;
    $allReps = MailingList::factory()->managed()->for($tenant)->create();
    $allReps->sources()->create(['type' => MailingListSourceType::DutyType, 'source_id' => $repType->id]);
    $bodyList = MailingList::factory()->managed()->for($tenant)->create();
    $bodyList->sources()->create(['type' => MailingListSourceType::Institution, 'source_id' => $bodies[0]]);
    $bodyList->sources()->create(['type' => MailingListSourceType::Email, 'email' => 'sekretoriatas@vusa.test']);
    $bodyList->exclusions()->create(['email' => $people[0]->email, 'user_id' => $excluded]);

    $wanted = function (TermRules $rules, string $day) use ($allReps, $bodyList, $bodies, $emails, $excluded): array {
        $withoutExcluded = array_filter($rules->terms, fn (array $term): bool => $term['user'] !== $excluded);
        $body = array_filter($rules->addressesOn($bodies[0], $day, $emails), fn (string $email): bool => $email !== $emails[$excluded]
            && ! in_array($email, array_column(array_diff_key($rules->terms, $withoutExcluded), 'email'), true));
        $body[] = 'sekretoriatas@vusa.test';
        sort($body);

        return [$allReps->id => $rules->addressesOn(null, $day, $emails), $bodyList->id => $body];
    };
    $rosters = fn (): array => [$allReps->id => $mailman->roster($allReps), $bodyList->id => $mailman->roster($bodyList)];
    $expectedRosters = [$allReps->id => [], $bodyList->id => []];
    $syncLists = function (TermRules $rules, string $day) use (&$expectedRosters, $wanted): void {
        foreach ($wanted($rules, $day) as $list => $addresses) {
            $expectedRosters[$list] = syncStops($expectedRosters[$list], $addresses) ? $expectedRosters[$list] : $addresses;
        }
    };

    $log = [];
    $seen = [];
    $day = fn (int $from, int $to): string => today()->addDays($random->getInt($from, $to))->toDateString();
    // Mostly tidy cadence dates, sometimes any day at all.
    $termDates = fn (): array => match ($random->getInt(1, 5)) {
        1, 2 => [($year = today()->month >= 7 ? today()->year + 1 : today()->year).'-07-01', ($year + 1).'-06-30'],
        3 => [$start = $day(-60, 20), Carbon::parse($start)->addDays($random->getInt(3, 60))->toDateString()],
        4 => [$day(-60, 40), null],
        default => [today()->toDateString(), (today()->month >= 7 ? today()->year + 1 : today()->year).'-06-30'],
    };

    for ($step = 1; $step <= $steps; $step++) {
        $clock->jumpTo(now());
        session()->forget(['error', 'errors', 'success']);
        $before = TermRules::read($bodies);
        $tasksBefore = agendaTasks();
        $today = today()->toDateString();
        $stopped = array_filter([$allReps, $bodyList], fn (MailingList $list): bool => syncStops($expectedRosters[$list->id], $wanted($before, $today)[$list->id]));
        $action = $step === 1 ? 'wait' : $pick(['assign', 'assign', 'assign', 'edit term', 'edit term', 'delete term', 'meet', 'meet', 'meet', 'move meeting',
            'nominate', 'nominate', 'add cadence', 'move cadence', 'delete cadence', $stopped === [] ? 'wait' : 'review list', 'review list', 'wait', 'wait', 'wait', 'wait']);
        $body = $pick($bodies);
        // Now and then someone without the right to do it.
        $outsider = $action !== 'wait' && $chance(8) ? $people[$random->getInt(0, 8)]->fresh() : null;
        $actor = $outsider ?? $coordinator;
        $response = null;
        $expected = ['terms' => $before->terms, 'cadences' => $before->cadences, 'meetings' => $before->meetings];
        $accept = $outsider === null;
        $newRow = null;
        $line = "{$action} ";

        if ($action === 'wait') {
            $days = $random->getInt(1, 14);
            $line .= "{$days} d → ".today()->addDays($days)->toDateString();
            $notificationsBefore = DB::table('notifications')->pluck('id')->all();
            for ($i = 1; $i <= $days; $i++) {
                $syncLists($before, today()->addDays($i)->toDateString());
            }
            $clock->advanceTo(today()->addDays($days)->setTime(12, 0), NIGHTLY_JOBS);
        } elseif ($action === 'assign') {
            $user = $pick($people->modelKeys());
            $duty = $pick($duties);
            [$start, $end] = $termDates();
            $newRow = ['user' => $user, 'duty' => $duty, 'body' => $bodies[array_search($duty, $duties, true)], 'start' => $start, 'end' => $end,
                'email' => $chance(4) ? "pareigos{$step}@vusa.test" : null];
            $accept = $accept && $before->collision($user, $duty, $start, $end) === null;
            $line .= "{$names[$user]} {$start} – ".($end ?? '…');
            $response = asUser($actor)->post(route('dutiables.store'), [
                'user_id' => $user, 'duty_id' => $duty, 'start_date' => $start, 'end_date' => $end, 'additional_email' => $newRow['email'],
            ]);
        } elseif (in_array($action, ['edit term', 'delete term'], true) && ($id = $pick(array_keys($before->terms))) !== null) {
            $term = $before->terms[$id];
            $line .= "{$names[$term['user']]} {$term['start']} – ".($term['end'] ?? '…');
            if ($action === 'delete term') {
                unset($expected['terms'][$id]);
                $response = asUser($actor)->delete(route('dutiables.destroy', $id), ['stay' => true]);
            } else {
                $start = $chance(4) ? $day(-90, 30) : $term['start'];
                $end = $chance(5) ? null : $day(-20, 90);
                $line .= " to {$start} – ".($end ?? '…');
                $accept = $accept && ($end === null || $end >= $start) && $before->collision($term['user'], $term['duty'], $start, $end, $id) === null;
                $expected['terms'][$id] = [...$term, 'start' => $start, 'end' => $end];
                $response = asUser($actor)->patch(route('dutiables.update', $id), ['start_date' => $start, 'end_date' => $end]);
            }
        } elseif ($action === 'meet') {
            $date = $day(-25, 15);
            $line .= $date;
            // An elected rep may already record meetings; one who has left may not.
            $accept = $outsider === null || $before->hasUnendedTerm($actor->id, $body, $today);
            $newRow = ['body' => $body, 'day' => $date];
            $response = asUser($actor)->post(route('meetings.store'), [
                'institution_id' => $body, 'start_time' => "{$date} 15:00:00", 'agendaItems' => [['title' => "Klausimas {$step}", 'order' => 1]],
            ]);
        } elseif ($action === 'move meeting' && ($id = $pick(array_keys($before->meetings))) !== null) {
            $date = $day(-60, 40);
            $anchors = array_filter([...array_column($before->cadences, 'start_meeting'), ...array_column($before->cadences, 'end_meeting')]);
            if ($anchors !== [] && $chance(2)) {
                $id = $pick($anchors);
                $date = Carbon::parse($before->meetings[$id]['day'])->addDays($random->getInt(-15, 15))->toDateString();
            }
            $body = $before->meetings[$id]['body'];
            $line .= "{$before->meetings[$id]['day']} to {$date}";
            $accept = $outsider === null || $before->hasUnendedTerm($actor->id, $body, $today)
                || in_array($actor->id, $before->repsOn($body, $before->meetings[$id]['day']), true);
            $expected['meetings'][$id]['day'] = $date;
            foreach ($before->cadences as $cadenceId => $cadence) {
                // A cadence follows the meetings it is anchored to, unless that would turn it inside out.
                $start = $cadence['start_meeting'] === $id ? $date : $cadence['start'];
                $end = $cadence['end_meeting'] === $id ? Carbon::parse($date)->subDay()->toDateString() : $cadence['end'];
                if ($start < $end) {
                    $expected['cadences'][$cadenceId] = [...$cadence, 'start' => $start, 'end' => $end];
                }
            }
            // Nor may it make a body's cadences overlap: then none of them move.
            foreach ([null, ...$bodies] as $owner) {
                $ladder = array_filter($expected['cadences'], fn (array $cadence): bool => $cadence['body'] === $owner);
                if (array_any($ladder, fn (array $cadence, string $key): bool => TermRules::overlapsAny($ladder, $cadence, $key))) {
                    $expected['cadences'] = array_replace($expected['cadences'], array_intersect_key($before->cadences, $ladder));
                }
            }
            if ($expected['cadences'] !== $before->cadences) {
                $seen['anchor moved'] = true;
            }
            $response = asUser($actor)->patch(route('meetings.update', $id), ['start_time' => "{$date} 15:00:00"]);
        } elseif ($action === 'nominate') {
            $cadence = $pick(array_keys($chance(6) ? $before->cadences : $before->cadencesOf($body)));
            if ($cadence === null) {
                continue;
            }
            $users = $random->getInt(0, 3) === 0 ? [] : [$pick($people->modelKeys())];
            $accept = $accept && isset($before->cadencesOf($body)[$cadence]);
            $line .= implode(',', array_map(fn (string $user): string => $names[$user], $users))." for {$before->cadences[$cadence]['start']}";
            $response = asUser($actor)->put(route('institutions.secretaries.update', $body), ['cadence_id' => $cadence, 'user_ids' => $users]);
        } elseif (in_array($action, ['add cadence', 'move cadence', 'delete cadence'], true)) {
            $id = $action === 'add cadence' ? null : $pick(array_keys($before->cadences));
            if ($action !== 'add cadence' && $id === null) {
                continue;
            }
            $owner = $id === null ? ($chance(3) ? null : $body) : $before->cadences[$id]['body'];
            // The shared ladder belongs to whoever manages the settings.
            $actor = $outsider ?? ($owner === null ? $admin : $coordinator);
            if ($action === 'delete cadence') {
                $line .= $before->cadences[$id]['start'];
                unset($expected['cadences'][$id]);
                $response = asUser($actor)->delete(route('settings.cadences.destroy', $id));
            } else {
                $start = $chance(2) ? $day(-120, 60) : $pick(['2026-07-01', '2027-07-01', '2028-07-01']);
                $end = Carbon::parse($start)->addDays($random->getInt(-5, 380))->toDateString();
                $anchors = ['start_meeting' => null, 'end_meeting' => null];
                $siblings = array_filter($before->cadences, fn (array $other, string $key): bool => $key !== $id && $other['body'] === $owner, ARRAY_FILTER_USE_BOTH);
                $closing = array_filter(array_column($siblings, 'end_meeting'));
                // Usually a tidy edit: shorten a cadence, or add one where the others end.
                if (! $chance(3) && $id !== null) {
                    $start = Carbon::parse($before->cadences[$id]['start'])->addDays($random->getInt(0, 20))->toDateString();
                    $end = Carbon::parse($before->cadences[$id]['end'])->subDays($random->getInt(0, 40))->toDateString();
                    $within = array_filter($before->meetings, fn (array $meeting): bool => $meeting['day'] > Carbon::parse($start)->addDay()->toDateString() && $meeting['day'] <= $end);
                    if ($owner !== null && $within !== []) {
                        $anchors['end_meeting'] = $pick(array_keys($within));
                        $end = Carbon::parse($before->meetings[$anchors['end_meeting']]['day'])->subDay()->toDateString();
                    }
                } elseif ($chance(2) && $siblings !== []) {
                    $start = Carbon::parse(max(array_column($siblings, 'end')))->addDays($random->getInt(1, 10))->toDateString();
                    $end = Carbon::parse($start)->addDays($random->getInt(20, 380))->toDateString();
                }
                if ($closing !== [] && array_filter($anchors) === [] && $chance(2)) {
                    $anchors['start_meeting'] = $pick($closing);
                    $start = $before->meetings[$anchors['start_meeting']]['day'];
                    $end = Carbon::parse($start)->addDays($random->getInt(20, 380))->toDateString();
                } elseif ($owner !== null && array_filter($anchors) === [] && $chance(3) && $before->meetings !== []) {
                    $side = $pick(['start', 'end']);
                    $anchors["{$side}_meeting"] = $pick(array_keys($before->meetings));
                    $anchorDay = $before->meetings[$anchors["{$side}_meeting"]]['day'];
                    $side === 'start' ? $start = $anchorDay : $end = Carbon::parse($anchorDay)->subDay()->toDateString();
                }
                $line .= ($id === null ? '' : "{$before->cadences[$id]['start']} – {$before->cadences[$id]['end']} to ")."{$start} – {$end}".(array_filter($anchors) === [] ? '' : ' (anchored)');
                $row = ['body' => $owner, 'start' => $start, 'end' => $end, ...$anchors];
                $accept = $accept && $end > $start && ! TermRules::overlapsAny($siblings, $row);
                $id === null ? $newRow = $row : $expected['cadences'][$id] = $row;
                $payload = ['institution_id' => $owner, 'start_date' => $start, 'end_date' => $end,
                    'start_meeting_id' => $anchors['start_meeting'], 'end_meeting_id' => $anchors['end_meeting']];
                $response = $id === null
                    ? asUser($actor)->post(route('settings.cadences.store'), $payload)
                    : asUser($actor)->patch(route('settings.cadences.update', $id), $payload);
            }
            $line .= $owner === null ? ' shared' : ' own';
        } elseif ($action === 'review list') {
            $list = $pick($stopped ?: [$allReps, $bodyList]);
            $token = asUserWithInertia($admin)->get(route('mailingLists.show', $list), [
                'X-Inertia-Partial-Component' => 'Admin/MailingLists/ShowMailingList', 'X-Inertia-Partial-Data' => 'diff',
            ])->json('props.diff.preview_token');
            $seen[$stopped === [] ? 'review list:nothing to do' : 'review list:stopped'] = true;
            $actor = $outsider ?? $admin;
            $response = asUser($actor)->post(route('mailingLists.sync', $list), ['preview_token' => $token]);
            if ($accept) {
                $expectedRosters[$list->id] = $wanted($before, $today)[$list->id];
            }
        } else {
            continue;
        }

        $bodyNumber = array_search($newRow['body'] ?? $body, $bodies, true);
        $log[] = "#{$step} {$today} {$line} [body {$bodyNumber}]".($outsider === null ? '' : " by {$names[$outsider->id]}").($accept ? '' : ', expecting refusal');

        try {
            $after = TermRules::read($bodies);
            $tasks = agendaTasks();

            if ($response !== null) {
                $accepted = changeAccepted($response);
                expect($accepted)->toBe($accept, $accepted ? 'Accepted, but the rules say no' : 'Refused, but the rules say yes');
                $seen[$action.($accepted ? ':accepted' : ':refused')] = true;
            }
            if (! $accept) {
                expect($after)->toEqual($before, 'A refused action changed something')->and($tasks)->toBe($tasksBefore, 'A refused action changed a task');
            } else {
                $stored = ['terms' => $after->terms, 'cadences' => $after->cadences, 'meetings' => $after->meetings];
                if ($newRow !== null) {
                    $kind = ['assign' => 'terms', 'meet' => 'meetings', 'add cadence' => 'cadences'][$action];
                    $added = array_diff_key($stored[$kind], $expected[$kind]);
                    expect(array_values($added))->toBe([$newRow]);
                    $stored[$kind] = array_intersect_key($stored[$kind], $expected[$kind]);
                }
                expect($stored)->toBe($expected);
            }

            // Access: a duty or a secretary's cadence still running or yet to begin opens the body.
            $today = today()->toDateString();
            foreach ($people as $user) {
                $mayRead = $after->hasUnendedTerm($user->id, $body, $today)
                    || $after->hasUnendedNomination($user->id, $body, $today);
                ScenarioClock::startFreshRequest();
                expect(Gate::forUser($user->fresh())->allows('view', Institution::query()->findOrFail($body)))->toBe($mayRead, "Access of {$names[$user->id]}");
            }
            $holders = Duty::query()->findOrFail($duties[array_search($body, $bodies, true)])->current_users()->pluck('users.id')->unique()->sort()->values()->all();
            expect($holders)->toBe($after->repsOn($body, $today), 'Who holds the seat today');

            // Tasks.
            foreach ($after->meetings as $id => $meeting) {
                if ($meeting['day'] >= today()->subDays(90)->toDateString() && $after->assigneesOn($meeting['body'], $meeting['day']) !== []) {
                    expect(in_array($id, array_column($tasks, 'meeting'), true))->toBeTrue("The {$meeting['day']} meeting has someone to carry it, but no task");
                }
            }
            foreach ($tasks as $id => $task) {
                $meeting = $after->meetings[$task['meeting']];
                if (! $task['closed']) {
                    $label = fn (array $users): string => implode(',', array_map(fn (string $user): string => $names[$user], $users)) ?: 'nobody';
                    $should = $after->assigneesOn($meeting['body'], $meeting['day']);
                    expect($task['users'])->toBe($should, "Task of the {$meeting['day']} meeting is with {$label($task['users'])}, not {$label($should)}");
                }
                if (($tasksBefore[$id]['cancelled'] ?? null) !== null) {
                    expect($task['cancelled'])->toBe($tasksBefore[$id]['cancelled'], 'A cancelled task came back');
                } elseif ($task['cancelled'] !== null) {
                    $seen['task cancelled'] = true;
                    foreach ($task['users'] as $user) {
                        expect($after->mayStillFinish($user, $meeting['body'], $task['cancelled']))
                            ->toBeFalse("The {$meeting['day']} meeting's task was cancelled on {$task['cancelled']}, though {$names[$user]} could still finish it");
                    }
                } elseif ($action === 'wait' && $task['users'] !== [] && $meeting['day'] < $today) {
                    expect(array_any($task['users'], fn (string $user): bool => $after->mayStillFinish($user, $meeting['body'], $today)))
                        ->toBeTrue("The {$meeting['day']} meeting's task is still open 30 days after its last assignee left");
                }
            }

            // Reminders.
            if ($action === 'wait') {
                $reminders = DB::table('notifications')->whereNotIn('id', $notificationsBefore)->where('type', TaskReminderNotification::class)->get();
                foreach ($reminders as $reminder) {
                    $meeting = $after->meetings[$tasks[json_decode($reminder->data, true)['object']['id']]['meeting']];
                    foreach ([$meeting['day'], substr($reminder->created_at, 0, 10)] as $date) {
                        expect($after->belongsOn($reminder->notifiable_id, $meeting['body'], $date))->toBeTrue("{$names[$reminder->notifiable_id]} was reminded, but did not belong on {$date}");
                    }
                    $seen['reminded'] = true;
                }
            }

            // Lists: every change of terms is followed by a sync, and so is every night.
            if ($accept && in_array($action, ['assign', 'edit term', 'delete term'], true)) {
                $syncLists($after, $today);
            }
            expect($rosters())->toBe($expectedRosters);
            foreach ([$allReps, $bodyList] as $list) {
                if ($action === 'wait') {
                    $stopped = syncStops($expectedRosters[$list->id], $wanted($after, $today)[$list->id]);
                    expect($list->fresh()->last_sync_status)->toBe($stopped ? MailingListSyncStatus::NeedsReview : MailingListSyncStatus::Synced);
                }
            }

            if ($action === 'wait' && $chance(3)) {
                $notifications = DB::table('notifications')->count();
                $clock->rerun(NIGHTLY_JOBS);
                expect(TermRules::read($bodies))->toEqual($after)->and(agendaTasks())->toBe($tasks)->and($rosters())->toBe($expectedRosters)
                    ->and(DB::table('notifications')->count())->toBe($notifications, 'Repeating the daily jobs sent something again');
            }
        } catch (Throwable $failure) {
            throw new AssertionFailedError("Seed {$seed}, step {$step} on ".today()->toDateString().": {$failure->getMessage()}\n".implode("\n", array_slice($log, -25)), previous: $failure);
        }
    }

    // A run that never got to try something proves nothing about it. Other seeds may miss a rare case.
    if (getenv('SIMULATION_SEED') === false && $steps >= 160) {
        expect(today()->toDateString())->toBeGreaterThan('2027-07-31')
            ->and(array_keys($seen))->toContain('assign:accepted', 'assign:refused', 'edit term:accepted', 'edit term:refused', 'delete term:accepted',
                'meet:accepted', 'move meeting:accepted', 'nominate:accepted', 'nominate:refused', 'add cadence:accepted', 'add cadence:refused',
                'move cadence:accepted', 'move cadence:refused', 'delete cadence:accepted', 'anchor moved', 'review list:stopped', 'task cancelled', 'reminded');
    }
});
