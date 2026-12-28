<?php

namespace App\Tasks\Synchronizers;

use App\Actions\ActivityRequests\ResolveActivityRequestEligibility;
use App\Actions\ActivityRequests\ResolveActivityRequestRecipients;
use App\Actions\ActivityRequests\SendInstitutionActivityRequests;
use App\Actions\ResolveTaskAssignees;
use App\Enums\InstitutionActivityStatus;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Task;
use App\Models\User;
use App\Services\RepStatisticsScope;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\PeriodicityGapTaskHandler;
use App\ValueObjects\InstitutionActivityStatusData;
use Closure;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** Run daily by `tasks:repopulate institution`. */
class InstitutionActivityTaskSynchronizer
{
    private bool $dryRun = false;

    /** @var Closure(string): mixed */
    private Closure $report;

    /** @var list<array{task: Task, institution: Institution, recipients: Collection<int, User>}> */
    private array $pendingAsks = [];

    /** @var array{completed: int, cancelled: int, reassigned: int, overdue: int, questions: int|null} */
    private array $outcomes = ['completed' => 0, 'cancelled' => 0, 'reassigned' => 0, 'overdue' => 0, 'questions' => null];

    public function __construct(
        private readonly PeriodicityGapTaskHandler $periodicityGapHandler,
        private readonly ResolveActivityRequestEligibility $activityEligibility,
        private readonly ResolveActivityRequestRecipients $activityRecipients,
        private readonly SendInstitutionActivityRequests $activityRequests,
    ) {}

    /**
     * Create periodicity gap tasks for institutions approaching their threshold, reconcile the open
     * ones, and ask "Ar vyko posėdis?" once an institution turns overdue.
     *
     * @param  Closure(string): mixed  $report  one line per changed task
     * @param  Closure(EloquentCollection<int, Institution>): iterable<Institution>  $track  lets the command draw progress
     * @return array{created: int, skipped: int, completed: int, cancelled: int, reassigned: int, overdue: int, questions: int|null}
     */
    public function synchronize(bool $dryRun, Closure $report, Closure $track): array
    {
        $this->dryRun = $dryRun;
        $this->report = $report;
        $this->pendingAsks = [];
        $this->outcomes = ['completed' => 0, 'cancelled' => 0, 'reassigned' => 0, 'overdue' => 0, 'questions' => null];
        $created = 0;
        $skipped = 0;
        $institutions = RepStatisticsScope::institutions()
            ->with(['types', 'meetings:id,start_time', 'checkIns'])
            ->get();

        $existingTasks = Task::query()
            ->with('users')
            ->where('taskable_type', MorphMap::alias(Institution::class))
            ->whereIn('taskable_id', $institutions->modelKeys())
            ->where('action_type', ActionType::PeriodicityGap)
            ->whereNull('completed_at')
            ->get()
            ->keyBy('taskable_id');
        $audienceMemo = collect();

        $candidates = $this->activityRecipients->forInstitutions($institutions->pluck('id'));
        foreach ($track($institutions) as $institution) {
            $roles = $candidates[$institution->id];
            $tenureStart = collect($roles['secretaries'] ?: $roles['representatives'])->min('held_since');
            $activityStatus = $this->activityEligibility->status($institution, $tenureStart);
            $existingTask = $existingTasks->get($institution->getKey());

            if ($existingTask) {
                $skipped++;
                $this->reconcilePeriodicityTask($existingTask, $institution, $activityStatus, $audienceMemo);

                continue;
            }

            $created += (int) $this->createPeriodicityTask($institution, $activityStatus, $audienceMemo);
        }

        $this->cancelTasksOfInactiveInstitutions($institutions->modelKeys());

        $this->outcomes['overdue'] += count($this->pendingAsks);
        if (! $this->dryRun) {
            $before = InstitutionActivityRequest::query()->count();
            $this->activityRequests->forTasks($this->pendingAsks);
            $this->outcomes['questions'] = InstitutionActivityRequest::query()->count() - $before;
        }

        return ['created' => $created, 'skipped' => $skipped, ...$this->outcomes];
    }

    /**
     * A task for an institution approaching or past its threshold; overdue ones are also asked.
     *
     * @param  Collection<string, Collection<int, User>>  $audienceMemo
     */
    private function createPeriodicityTask(
        Institution $institution,
        InstitutionActivityStatusData $activityStatus,
        Collection $audienceMemo,
    ): bool {
        $isOverdue = $activityStatus->status === InstitutionActivityStatus::Overdue;
        if (! $isOverdue && $activityStatus->status !== InstitutionActivityStatus::Approaching) {
            return false;
        }

        // Administrators for the current term, else today's representatives.
        $representatives = ResolveTaskAssignees::forInstitution($institution);
        if ($representatives->isEmpty()) {
            return false;
        }

        ($this->report)(($this->dryRun ? 'Would create: ' : 'Created: ').$institution->name.($isOverdue ? ' (and ask)' : ''));
        if ($this->dryRun) {
            $this->outcomes['overdue'] += (int) $isOverdue;

            return true;
        }

        $task = $this->periodicityGapHandler->findOrCreate(
            institution: $institution,
            users: $representatives,
            dueDate: $this->periodicityGapHandler->dueDateFor($activityStatus),
            activityStatus: $activityStatus,
        );

        if ($isOverdue) {
            $this->askAboutActivity($task, $institution, $audienceMemo);
        }

        return true;
    }

    /**
     * Collected and sent together after the loop, so each assignee gets one email for the whole run.
     * Idempotent per task and recipient, so the daily run asks each assignee once.
     *
     * @param  Collection<string, Collection<int, User>>  $audienceMemo
     */
    private function askAboutActivity(Task $task, Institution $institution, Collection $audienceMemo): void
    {
        if ($this->dryRun) {
            ($this->report)("Overdue, would ask unless already asked: {$institution->name}");
            $this->outcomes['overdue']++;

            return;
        }

        $this->pendingAsks[] = ['task' => $task, 'institution' => $institution, 'recipients' => $task->notifiableUsers($audienceMemo)];
    }

    /**
     * An open task keeps the people from the day it was made. Once its gap is closed by a meeting or a
     * report it is completed; once only a new term made it moot (nothing was reported, but the new
     * people have not been in office long enough to owe anything) it is cancelled. While it stands,
     * it follows the current people, so its question never goes to last term's.
     *
     * @param  Collection<string, Collection<int, User>>  $audienceMemo
     */
    private function reconcilePeriodicityTask(
        Task $task,
        Institution $institution,
        InstitutionActivityStatusData $status,
        Collection $audienceMemo,
    ): void {
        if (! $status->status->requiresAction()) {
            $resolvedByActivity = ! $this->activityEligibility->status($institution)->status->requiresAction();
            $outcome = $resolvedByActivity ? 'completed' : 'cancelled';
            $this->outcomes[$outcome]++;
            ($this->report)(($this->dryRun ? 'Would mark ' : 'Marked ')."{$outcome}: {$institution->name}");

            if (! $this->dryRun) {
                $resolvedByActivity
                    ? $this->periodicityGapHandler->completeForInstitution($institution)
                    : $this->periodicityGapHandler->cancelTask($task);
            }

            return;
        }

        $current = ResolveTaskAssignees::forInstitution($institution)->pluck('id');
        if ($current->isNotEmpty() && $current->sort()->values()->all() !== $task->users->pluck('id')->sort()->values()->all()) {
            $this->outcomes['reassigned']++;
            ($this->report)(($this->dryRun ? 'Would reassign: ' : 'Reassigned: ').$institution->name);

            if (! $this->dryRun) {
                $task->users()->sync($current);
                $task->load('users');
            }
        }

        if ($status->status === InstitutionActivityStatus::Overdue) {
            $this->askAboutActivity($task, $institution, $audienceMemo);
        }
    }

    /**
     * A deactivated institution owes no more reports. Deleted ones drop their open tasks (HasTasks).
     *
     * @param  list<string>  $activeInstitutionIds
     */
    private function cancelTasksOfInactiveInstitutions(array $activeInstitutionIds): void
    {
        $tasks = Task::query()
            ->where('taskable_type', MorphMap::alias(Institution::class))
            ->where('action_type', ActionType::PeriodicityGap)
            ->whereNull('completed_at')
            ->whereNotIn('taskable_id', $activeInstitutionIds)
            ->get();

        foreach ($tasks as $task) {
            $this->outcomes['cancelled']++;
            ($this->report)(($this->dryRun ? 'Would mark' : 'Marked')." cancelled (institution inactive): {$task->name}");

            if (! $this->dryRun) {
                $this->periodicityGapHandler->cancelTask($task);
            }
        }
    }
}
