<?php

namespace App\Tasks\Subscribers;

use App\Actions\ResolveMeetingNotificationAudience;
use App\Actions\ResolveTaskAssignees;
use App\Events\MeetingFullyCreated;
use App\Events\SearchRelationChanged;
use App\Listeners\ResolveInstitutionActivityRequests;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Task;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\MeetingAgendaCompletedNotification;
use App\Notifications\MeetingCreatedNotification;
use App\Services\AgendaItemPresenter;
use App\Services\CheckInService;
use App\Services\InstitutionActivityStatusService;
use App\Services\MeetingCompletionService;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\AgendaCompletionTaskHandler;
use App\Tasks\Handlers\AgendaCreationTaskHandler;
use App\Tasks\Handlers\PeriodicityGapTaskHandler;
use App\Tasks\MeetingAgendaTaskRoster;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class MeetingTaskSubscriber
{
    public function __construct(
        protected AgendaCreationTaskHandler $creationHandler,
        protected AgendaCompletionTaskHandler $completionHandler,
        protected PeriodicityGapTaskHandler $periodicityGapHandler,
        protected MeetingCompletionService $completionService,
    ) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(
            MeetingFullyCreated::class,
            [self::class, 'handleMeetingCreated']
        );

        $events->listen(SearchRelationChanged::class, [self::class, 'handleInstitutionsChanged']);
        $events->listen('eloquent.deleted: '.Vote::class, [self::class, 'handleVoteDeleted']);

        $events->listen(
            'eloquent.restored: '.Meeting::class,
            [self::class, 'handleMeetingRestored']
        );

        $events->listen(
            'eloquent.saved: '.AgendaItem::class,
            [self::class, 'handleAgendaItemSaved']
        );

        $events->listen(
            'eloquent.created: '.AgendaItem::class,
            [self::class, 'handleAgendaItemCreated']
        );

        $events->listen(
            'eloquent.deleted: '.AgendaItem::class,
            [self::class, 'handleAgendaItemDeleted']
        );
    }

    public function handleMeetingCreated(MeetingFullyCreated $event): void
    {
        $meeting = $event->meeting;

        $meeting->load(['institutions.tenant', 'agendaItems']);

        /** @var User|null $creator */
        $creator = $event->recordedBy ?? Auth::user();

        $agendaTask = $this->createAgendaTask($meeting);

        app(ResolveInstitutionActivityRequests::class)->meetingChanged($meeting, $meeting->institutions->modelKeys());

        foreach ($meeting->institutions as $institution) {
            $this->periodicityGapHandler->completeForInstitution(
                institution: $institution,
                reason: __('tasks.periodicity_gap.completed_meeting_created'),
                completedBy: $creator,
            );
        }

        ['overseers' => $overseers, 'followers' => $followers] = ResolveMeetingNotificationAudience::split($meeting);

        // The agenda task itself sends no notice (HandleTaskCreated), so its carriers hear about the meeting here.
        $taskCarriers = $agendaTask?->notifiableUsers() ?? collect();
        $overseers = $overseers->merge($taskCarriers)->unique('id')->values();
        $followers = $followers->reject(fn (User $user): bool => $taskCarriers->contains('id', $user->id));

        $privateItems = $meeting->agendaItems->where('is_private', true);
        $shouldHear = fn (User $user): bool => ! $user->is($creator)
            && $privateItems->every(fn (AgendaItem $item): bool => AgendaItemPresenter::canRead($item, $user));
        $overseers = $overseers->filter($shouldHear);
        $followers = $followers->filter($shouldHear);

        if ($overseers->isNotEmpty()) {
            Notification::send($overseers, new MeetingCreatedNotification($meeting));
        }

        if ($followers->isNotEmpty()) {
            Notification::send($followers, new MeetingCreatedNotification($meeting)->viaFollow());
        }
    }

    /**
     * Trashing drops only open tasks (HasTasks), so kept cancelled or completed tasks survive.
     * Reopen a kept completed task (refreshing its roster) if the agenda is now incomplete; otherwise create one.
     */
    public function handleMeetingRestored(Meeting $meeting): void
    {
        $meeting->load(['institutions.tenant', 'institutions.types', 'agendaItems.votes']);

        if ($meeting->tasks()->cancelledAgenda()->exists() || $this->completionService->calculate($meeting) === 'complete') {
            return;
        }

        if ($meeting->agendaItems->isNotEmpty() && $this->completionHandler->reopenIfNeeded($meeting, $meeting->agendaItems) !== null) {
            return;
        }

        $this->createAgendaTask($meeting);
    }

    /** @param SupportCollection<int, User>|null $representatives */
    public function createAgendaTask(Meeting $meeting, ?SupportCollection $representatives = null): ?Task
    {
        if ($meeting->tasks()->cancelledAgenda()->exists()) {
            return null;
        }

        $representatives ??= ResolveTaskAssignees::forMeeting($meeting);

        if ($representatives->isEmpty()) {
            return null;
        }

        if ($meeting->agendaItems->isEmpty()) {
            return $this->creationHandler->findOrCreate(
                name: __('Sukurti posėdžio darbotvarkės klausimus'),
                meeting: $meeting,
                users: $representatives,
                dueDate: $meeting->start_time->addDays(3)->toDateString(),
            );
        }

        return $this->completionHandler->findOrCreate(
            name: __('Užpildyti darbotvarkės klausimų informaciją'),
            meeting: $meeting,
            users: $representatives,
            dueDate: $meeting->start_time->addDays(7)->toDateString(),
            agendaItems: $meeting->agendaItems->loadMissing('votes'),
        );
    }

    public function handleAgendaItemSaved(AgendaItem $agendaItem): void
    {
        if (! AgendaItem::isIgnoringTouch()) {
            $this->refreshAgendaProgress($agendaItem->meeting);
        }
    }

    public function handleVoteDeleted(Vote $vote): void
    {
        if (! AgendaItem::isIgnoringTouch()) {
            $this->refreshAgendaProgress($vote->agendaItem->meeting);
        }
    }

    public function handleMeetingRescheduled(Meeting $meeting): void
    {
        $meeting->load('institutions');
        $this->refreshAgendaProgress($meeting, refreshSchedule: true);
        $this->refreshInstitutionActivity($meeting, $meeting->institutions);
    }

    public function handleInstitutionsChanged(SearchRelationChanged $event): void
    {
        $meeting = $event->model;
        if (! $meeting instanceof Meeting || $event->relation !== 'institutions' || $meeting->trashed()) {
            return;
        }

        $meeting->load('institutions');
        if ($meeting->wasRecentlyCreated && $meeting->institutions->modelKeys() === $event->attachedIds) {
            return;
        }

        $this->refreshAgendaProgress($meeting, refreshSchedule: true);
        $this->refreshInstitutionActivity(
            $meeting,
            $meeting->institutions->whereIn('id', $event->attachedIds),
            Institution::query()->whereKey($event->detachedIds)->get(),
        );
    }

    /**
     * @param  Collection<int, Institution>  $attached
     * @param  Collection<int, Institution>|null  $detached
     */
    private function refreshInstitutionActivity(Meeting $meeting, Collection $attached, ?Collection $detached = null): void
    {
        $checkIns = app(CheckInService::class);
        foreach ($attached as $institution) {
            $checkIns->adjustForMeeting($institution, $meeting->start_time);
        }

        $affected = $attached->merge($detached ?? []);
        app(ResolveInstitutionActivityRequests::class)->meetingChanged($meeting, $attached->modelKeys(), $affected->modelKeys());

        $institutions = app(InstitutionActivityStatusService::class)
            ->withSummary(Institution::query()->whereKey($affected->modelKeys()))->get();
        foreach ($institutions as $institution) {
            $this->periodicityGapHandler->reconcileAfterMeetingChange($institution, Auth::user());
        }
    }

    public function refreshAgendaProgress(?Meeting $meeting, bool $refreshSchedule = false, bool $itemDeleted = false): void
    {
        if ($meeting === null || $meeting->trashed() || $meeting->isForceDeleting()) {
            return;
        }

        DB::transaction(function () use ($meeting, $refreshSchedule, $itemDeleted): void {
            if (Meeting::query()->whereKey($meeting->id)->lockForUpdate()->first(['id']) === null) {
                return;
            }

            $meeting->load('agendaItems.votes')->loadMissing('institutions');

            if ($meeting->agendaItems->isEmpty()) {
                if ($itemDeleted) {
                    $this->completionHandler->findExistingTask($meeting)?->delete();
                }

                if ($itemDeleted || $refreshSchedule) {
                    $task = $this->creationHandler->findExistingTask($meeting);
                    if ($task === null) {
                        $this->createAgendaTask($meeting);
                    } elseif ($refreshSchedule) {
                        $this->refreshTaskSchedule($task, $meeting, 3);
                    }
                }

                return;
            }

            $task = $this->completionHandler->findExistingTask($meeting);
            if ($refreshSchedule && $task !== null) {
                $this->refreshTaskSchedule($task, $meeting, 7);
            }
            if ($task === null && ! $meeting->tasks()->cancelledAgenda()->exists()) {
                $task = $this->completionHandler->reopenIfNeeded($meeting, $meeting->agendaItems, keepExistingWhenEmpty: ! $refreshSchedule)
                    ?? $this->ensureCompletionTaskExists($meeting);
            }

            /** @var User|null $actor */
            $actor = Auth::user();
            if ($task !== null && ! $task->isCompleted()
                && $this->completionHandler->updateProgressForMeeting($meeting, $actor, agendaItems: $meeting->agendaItems, task: $task)) {
                $this->notifyAudienceOfCompletion($meeting, $task, $actor);
            }
        });
    }

    private function refreshTaskSchedule(?Task $task, Meeting $meeting, int $days): void
    {
        if ($task === null || $task->isCompleted()) {
            return;
        }

        MeetingAgendaTaskRoster::refresh($task, $meeting, keepExistingWhenEmpty: false);
        $task->update(['due_date' => $meeting->start_time->addDays($days)->toDateString()]);
    }

    public function handleAgendaItemCreated(AgendaItem $agendaItem): void
    {
        if ($agendaItem->meeting !== null) {
            $this->creationHandler->completeForMeeting($agendaItem->meeting, Auth::user());
        }
    }

    public function handleAgendaItemDeleted(AgendaItem $agendaItem): void
    {
        $this->refreshAgendaProgress($agendaItem->meeting, itemDeleted: true);
    }

    protected function notifyAudienceOfCompletion(Meeting $meeting, Task $task, ?User $completedBy = null): void
    {
        $meeting->load(['institutions.tenant']);

        ['overseers' => $overseers, 'followers' => $followers] = ResolveMeetingNotificationAudience::split($meeting);

        // The task's own people already get TaskAutoCompleted, and the completer needs no news.
        $taskCarriers = $task->notifiableUsers();
        $privateItems = $meeting->agendaItems->where('is_private', true);
        $privateItems->each(fn (AgendaItem $item) => $item->setRelation('meeting', $meeting));
        $shouldHear = fn (User $user): bool => ! $user->is($completedBy)
            && ! $taskCarriers->contains('id', $user->id)
            && $privateItems->every(fn (AgendaItem $item): bool => AgendaItemPresenter::canRead($item, $user));
        $overseers = $overseers->filter($shouldHear);
        $followers = $followers->filter($shouldHear);

        if ($overseers->isNotEmpty()) {
            Notification::send($overseers, new MeetingAgendaCompletedNotification($meeting, $completedBy));
        }

        if ($followers->isNotEmpty()) {
            Notification::send($followers, new MeetingAgendaCompletedNotification($meeting, $completedBy)->viaFollow());
        }
    }

    protected function ensureCompletionTaskExists(Meeting $meeting): ?Task
    {
        // reopenIfNeeded would have handled any completed tasks that need reopening.
        $hasCompletedTask = Task::query()
            ->where('taskable_type', MorphMap::alias(Meeting::class))
            ->where('taskable_id', $meeting->getKey())
            ->where('action_type', ActionType::AgendaCompletion)
            ->whereNotNull('completed_at')
            ->exists();

        if ($hasCompletedTask) {
            return null;
        }

        $representatives = ResolveTaskAssignees::forMeeting($meeting);

        if ($representatives->isEmpty()) {
            return null;
        }

        return $this->completionHandler->findOrCreate(
            name: __('Užpildyti darbotvarkės klausimų informaciją'),
            meeting: $meeting,
            users: $representatives,
            dueDate: $meeting->start_time->addDays(7)->toDateString(),
            agendaItems: $meeting->agendaItems,
        );
    }
}
