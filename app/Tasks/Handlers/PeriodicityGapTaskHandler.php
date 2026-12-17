<?php

namespace App\Tasks\Handlers;

use App\Actions\ActivityRequests\ResolveActivityRequestEligibility;
use App\Actions\ActivityRequests\ResolveActivityRequestRecipients;
use App\Actions\ResolveTaskAssignees;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\InstitutionActivityStatus;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\AcademicCalendarService;
use App\Services\InstitutionActivityStatusService;
use App\Services\RepStatisticsScope;
use App\Support\MorphMap;
use App\Tasks\DTOs\CreateTaskData;
use App\Tasks\Enums\ActionType;
use App\ValueObjects\InstitutionActivityStatusData;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Handles Periodicity Gap tasks for institutions approaching their
 * meeting periodicity threshold without a scheduled meeting.
 */
class PeriodicityGapTaskHandler extends BaseTaskHandler
{
    /**
     * @param  Collection<int, User>  $users
     */
    public function findOrCreate(
        Institution $institution,
        Collection $users,
        Carbon $dueDate,
        ?InstitutionActivityStatusData $activityStatus = null,
    ): Task {
        $existingTask = $this->findExistingTask($institution);

        if ($existingTask) {
            // Update assignees if representatives changed
            $this->syncUsers($existingTask, $users);

            return $existingTask;
        }

        $data = new CreateTaskData(
            name: __('tasks.periodicity_gap.name', ['institution' => $institution->name]),
            taskable: $institution,
            users: $users,
            dueDate: $dueDate->toDateString(),
            actionType: ActionType::PeriodicityGap,
            metadata: [
                'periodicity_days' => $institution->meeting_periodicity_days,
                'activity_status' => $activityStatus?->status->value,
                'effective_days_since_activity' => $activityStatus?->effectiveDaysSinceActivity,
            ],
            description: __('tasks.periodicity_gap.description'),
        );

        return $this->create($data);
    }

    public function reconcileAfterMeetingChange(Institution $institution, ?User $actor): void
    {
        $status = app(InstitutionActivityStatusService::class)->resolve($institution);
        $task = $this->findExistingTask($institution);

        if (! $status->status->requiresAction()) {
            if ($task !== null) {
                $this->completeForActivity($task, __('tasks.periodicity_gap.completed_meeting_created'), $actor);
            }

            return;
        }

        if (! RepStatisticsScope::counts($institution)) {
            return;
        }

        if ($status->status === InstitutionActivityStatus::NoActivity) {
            $roles = app(ResolveActivityRequestRecipients::class)->forInstitutions(collect([$institution->id]))[$institution->id];
            $tenureStart = collect($roles['secretaries'] ?: $roles['representatives'])->min('held_since');
            $status = app(ResolveActivityRequestEligibility::class)->status($institution, $tenureStart);
        }

        if (! in_array($status->status, [InstitutionActivityStatus::Overdue, InstitutionActivityStatus::Approaching], true)) {
            return;
        }

        $users = ResolveTaskAssignees::forInstitution($institution);
        if ($users->isEmpty()) {
            return;
        }

        if ($task === null) {
            $this->findOrCreate($institution, $users, $this->dueDateFor($status), $status);

            return;
        }

        $this->syncUsers($task, $users);
        $task->update(['metadata' => [
            ...($task->metadata ?? []),
            'periodicity_days' => $status->periodicityDays,
            'activity_status' => $status->status->value,
            'effective_days_since_activity' => $status->effectiveDaysSinceActivity,
        ]]);
    }

    public function dueDateFor(InstitutionActivityStatusData $status): Carbon
    {
        $daysUntilOverdue = $status->status === InstitutionActivityStatus::Overdue
            ? 0
            : $status->periodicityDays - ($status->effectiveDaysSinceActivity ?? $status->periodicityDays) + 1;

        return Carbon::instance(app(AcademicCalendarService::class)->addEffectiveDays(today(), max(0, $daysUntilOverdue) + 7));
    }

    public function completeForInstitution(Institution $institution, ?string $reason = null, ?User $completedBy = null): bool
    {
        $institution->unsetRelation('meetings')->unsetRelation('checkIns');
        $status = app(InstitutionActivityStatusService::class)->resolve($institution);
        if ($status->status->requiresAction()) {
            return false;
        }
        $task = $this->findExistingTask($institution);

        if (! $task) {
            return false;
        }

        $this->completeForActivity($task, $reason, $completedBy);

        return true;
    }

    private function completeForActivity(Task $task, ?string $reason, ?User $completedBy): void
    {
        $task->getConnection()->transaction(function () use ($task, $reason, $completedBy): void {
            if (Task::query()->whereKey($task->id)->whereNull('completed_at')->lockForUpdate()->first(['id']) === null) {
                return;
            }

            $this->complete($task, $reason, $completedBy);
            $this->resolveCoveredQuestions($task);
        });
    }

    private function resolveCoveredQuestions(Task $task): void
    {
        // Questions stay open while the answer would still add something: an unreported part of the period
        // or, for records, an unfinished agenda or an unreported time after the last meeting.
        $open = InstitutionActivityRequest::query()->open()->where('task_id', $task->id)->with('institution')->get();
        $open->where('campaign_type', InstitutionActivityCampaign::MissingMeetings)
            ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);
        $closable = $open->filter(fn (InstitutionActivityRequest $request): bool => $request->campaign_type === InstitutionActivityCampaign::MissingMeetings
            ? $request->incompleteMeetings()->isEmpty() && $request->uncoveredAfterLastMeeting() === []
            : $request->uncoveredPeriods() === []);
        InstitutionActivityRequest::query()->whereKey($closable->modelKeys())
            ->update(['resolved_at' => now(), 'resolution_source' => 'task_completed']);
    }

    /**
     * Its open questions expire with it rather than resolve: no activity was reported.
     */
    public function cancelTask(Task $task): void
    {
        $this->cancel($task);

        InstitutionActivityRequest::query()->open()->where('task_id', $task->id)->update(['expires_at' => now()]);
    }

    public function findExistingTask(Institution $institution): ?Task
    {
        return Task::query()
            ->with('users')
            ->where('taskable_type', MorphMap::alias(Institution::class))
            ->where('taskable_id', $institution->getKey())
            ->where('action_type', ActionType::PeriodicityGap)
            ->whereNull('completed_at')
            ->first();
    }

    public function hasExistingTask(Institution $institution): bool
    {
        return $this->findExistingTask($institution) !== null;
    }

    /**
     * @param  Collection<int, User>  $users
     */
    protected function syncUsers(Task $task, Collection $users): void
    {
        $task->users()->sync($users->pluck('id'));
    }
}
