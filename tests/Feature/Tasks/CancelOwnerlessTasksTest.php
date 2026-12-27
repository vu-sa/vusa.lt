<?php

use App\Enums\AgendaItemType;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Tasks\Enums\ActionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Tasks\MeetingTaskTestHelpers;

pest()->use(RefreshDatabase::class, MeetingTaskTestHelpers::class);

test('previews and silently cancels an ownerless agenda task at a trashed institution only once', function (): void {
    [$meeting, $task] = $this->createMeetingWithCreationTask();
    $task->users->sole()->dutiables()->sole()->update(['end_date' => today()]);
    $meeting->institutions()->sole()->delete();
    $this->travel(31)->days();
    Notification::fake();

    $this->artisan('tasks:cancel-ownerless', ['--dry-run' => true])
        ->expectsOutputToContain("Would cancel: {$task->name}")
        ->expectsOutput('Ownerless agenda tasks to cancel: 1')
        ->assertSuccessful();

    $task->refresh();
    expect($task->completed_at)->toBeNull()->and($task->cancelled_at)->toBeNull();

    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();

    $task->refresh();
    expect($task->cancelled_at)->not->toBeNull()
        ->and($task->completed_at->equalTo($task->cancelled_at))->toBeTrue();
    $cancelledAt = $task->cancelled_at;

    $this->travel(1)->days();
    $this->artisan('tasks:cancel-ownerless')
        ->expectsOutput('Ownerless agenda tasks cancelled: 0')
        ->assertSuccessful();

    expect($task->fresh()->cancelled_at->equalTo($cancelledAt))->toBeTrue();
    Notification::assertNothingSent();
});

test('keeps agenda tasks that still have a holder, are within grace, or are outside the cancellation rules', function (string $reason): void {
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $start = $reason === 'future meeting' ? now()->addDay() : now()->subMonths(3);
    $meeting = Meeting::factory()->create([
        'start_time' => $start,
        'end_time' => $start->copy()->addHour(),
    ]);
    if ($reason !== 'no institutions') {
        $meeting->institutions()->attach($institution);
    }

    $action = $reason === 'manual' ? ActionType::Manual : ActionType::AgendaCompletion;
    $task = Task::factory()->forMeeting($meeting)->withActionType($action)->create();

    if ($reason !== 'unassigned') {
        $assignee = User::factory()->create();
        $task->users()->attach($assignee);
    }

    if (in_array($reason, ['current member', 'upcoming member', 'grace member', 'short grace member'], true)) {
        $duty = Duty::factory()->for($institution)->create();
        [$from, $until] = match ($reason) {
            'upcoming member' => [today()->addWeek(), null],
            'grace member' => [today()->subYear(), today()->subDays(30)],
            'short grace member' => [today()->subDays(20), today()->subDays(5)],
            default => [today()->subYear(), null],
        };
        $assignee->duties()->attach($duty, ['start_date' => $from, 'end_date' => $until]);
    }

    if (in_array($reason, ['current secretary', 'grace secretary', 'short grace secretary'], true)) {
        $cadence = Cadence::factory()->create([
            'institution_id' => $institution->id,
            'start_date' => $reason === 'short grace secretary' ? today()->subDays(20) : today()->subMonths(2),
            'end_date' => $reason === 'current secretary' ? today()->addMonth() : today()->subDay(),
        ]);
        InstitutionSecretary::create([
            'institution_id' => $institution->id, 'cadence_id' => $cadence->id, 'user_id' => $assignee->id,
        ]);
    }

    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();

    $task->refresh();
    expect($task->completed_at)->toBeNull()->and($task->cancelled_at)->toBeNull();
})->with([
    'current member', 'current secretary', 'upcoming member', 'grace member', 'short grace member',
    'grace secretary', 'short grace secretary',
    'future meeting', 'unassigned', 'manual', 'no institutions',
]);

test('cancels the agenda from a ten-day term only after the last grace day', function (): void {
    $this->travelTo('2026-05-11 10:00:00');
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $duty = Duty::factory()->for($institution)->create();
    $assignee = User::factory()->create();
    Dutiable::factory()->forDuty($duty)->forUser($assignee)->create([
        'start_date' => '2026-05-01', 'end_date' => '2026-05-10',
    ]);
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-05-05 10:00:00']);
    $task = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create();
    $task->users()->attach($assignee);

    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();
    expect($task->fresh()->cancelled_at)->toBeNull();

    $this->travelTo('2026-06-09 10:00:00');
    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();
    expect($task->fresh()->cancelled_at)->toBeNull();

    $this->travelTo('2026-06-10 10:00:00');
    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();
    expect($task->fresh()->cancelled_at)->not->toBeNull();
});

test('a joint meeting keeps its task if any assignee still serves at one of its institutions', function (): void {
    $institutions = Institution::factory()->for(Tenant::query()->firstOrFail())->count(2)->create();
    $meeting = Meeting::factory()->hasAttached($institutions)->create(['start_time' => now()->subMonths(2)]);
    $task = Task::factory()->forMeeting($meeting)->withActionType(ActionType::AgendaCompletion)->create();
    $assignees = User::factory()->count(2)->create();
    $task->users()->attach($assignees);
    $duty = Duty::factory()->for($institutions->last())->create();
    $assignees->last()->duties()->attach($duty, ['start_date' => today()->subDay(), 'end_date' => null]);

    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();

    $task->refresh();
    expect($task->completed_at)->toBeNull()->and($task->cancelled_at)->toBeNull();
});

test('a cancelled creation task stays closed when repopulating or adding the first agenda item', function (): void {
    [$meeting, $task] = $this->createMeetingWithCreationTask();
    $task->users->sole()->dutiables()->sole()->update(['end_date' => today()]);
    $this->travel(31)->days();
    Notification::fake();

    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();
    $task->refresh();
    expect($task->cancelled_at)->not->toBeNull();

    $this->travelTo($meeting->start_time->copy()->subMinute());
    $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();
    expect($meeting->tasks()->sole()->id)->toBe($task->id);

    AgendaItem::factory()->create(['meeting_id' => $meeting->id]);
    $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();

    $remaining = $meeting->tasks()->sole();
    expect($remaining->id)->toBe($task->id)
        ->and($remaining->completed_at->equalTo($task->completed_at))->toBeTrue()
        ->and($remaining->cancelled_at->equalTo($task->cancelled_at))->toBeTrue();
    Notification::assertNothingSent();
});

test('a cancelled completion task stays closed through agenda edits and repopulation', function (): void {
    [$meeting, $task] = $this->createMeetingWithCompletionTask(1);
    $task->users->sole()->dutiables()->sole()->update(['end_date' => today()]);
    $this->travel(31)->days();
    Notification::fake();

    $this->artisan('tasks:cancel-ownerless')->assertSuccessful();
    $task->refresh();
    expect($task->cancelled_at)->not->toBeNull();

    $item = $meeting->agendaItems()->sole();
    $item->update(['title' => ['lt' => 'Atnaujinta darbotvarkė']]);
    $this->travelTo($meeting->start_time->copy()->subMinute());
    $this->artisan('tasks:repopulate', ['model' => 'meeting'])->assertSuccessful();

    $remaining = $meeting->tasks()->sole();
    expect($remaining->id)->toBe($task->id)
        ->and($remaining->completed_at?->equalTo($task->completed_at))->toBeTrue()
        ->and($remaining->cancelled_at->equalTo($task->cancelled_at))->toBeTrue();

    $item->update(['type' => AgendaItemType::Informational]);

    expect($meeting->tasks()->sole()->completed_at->equalTo($task->completed_at))->toBeTrue();
    Notification::assertNothingSent();
});
