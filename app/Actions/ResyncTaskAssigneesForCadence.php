<?php

namespace App\Actions;

use App\Actions\Cadences\ResolveCadenceForInstitution;
use App\Models\Cadence;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Task;
use App\Models\User;
use App\Services\MeetingCompletionService;
use App\Services\Meetings\GanttTimelineBounds;
use App\Tasks\Enums\ActionType;
use App\Tasks\Handlers\BaseTaskHandler;
use App\Tasks\MeetingAgendaTaskRoster;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Recompute who carries the still-open tasks of one institution term.
 *
 * Run after the secretary roster for a term changes, or after the term's own dates
 * move. Because {@see ResolveTaskAssignees} falls back to date-scoped members on its own,
 * this handles both directions: nominating secretaries takes the task off the wider
 * membership, and removing the last one hands it back.
 *
 * Deliberately silent — assignees are synced through the relation rather than
 * {@see BaseTaskHandler::create()}, so no TaskCreated event and
 * no TaskAssignedNotification. Re-staffing a term should not send a burst of mail;
 * cutting mail down is the point of the feature.
 */
class ResyncTaskAssigneesForCadence
{
    /** A meeting recorded while the body had nobody gets its task once somebody can carry it, if it is this recent. */
    private const int CREATE_MISSING_DAYS = 90;

    /**
     * @return int the number of tasks whose assignees were rewritten
     */
    public static function execute(Institution $institution, Cadence $cadence): int
    {
        $window = ResolveCadenceForInstitution::candidatesFor(collect([$institution->id]))[$institution->id]->firstWhere('id', $cadence->id);
        if ($window === null) {
            return 0;
        }

        return self::refreshMeetingTasks([$institution->id], fn (Builder $query) => $query->whereBetween('start_time', [
            $window->start_date->startOfDay(),
            $window->end_date->endOfDay(),
        ])) + ($window->contains(today()) ? self::resyncPeriodicityGapTasks(collect([$institution->id])) : 0);
    }

    /** @param list<string|null> $sources */
    public static function sourcesChanged(array $sources): void
    {
        $sources = array_values(array_filter($sources));

        self::institutionWindowsChanged(Institution::query()
            ->whereIn('cadence_institution_id', $sources)
            ->orWhere(fn (Builder $query) => $query->whereNull('cadence_institution_id')->whereKey($sources))
            ->pluck('id'));
    }

    /**
     * @param  list<string>  $formerUserIds
     * @param  list<string>  $formerInstitutionIds
     */
    public static function sharedWindowsChanged(array $formerUserIds = [], array $formerInstitutionIds = []): void
    {
        ForgetUserAccess::execute($formerUserIds);
        self::institutionWindowsChanged(InstitutionSecretary::query()->distinct()->pluck('institution_id')->merge($formerInstitutionIds)->unique());
    }

    /** @param Collection<int, string> $institutionIds */
    public static function institutionWindowsChanged(Collection $institutionIds): int
    {
        GanttTimelineBounds::forget();

        if ($institutionIds->isEmpty()) {
            return 0;
        }

        ForgetUserAccess::execute(InstitutionSecretary::query()->whereIn('institution_id', $institutionIds)->distinct()->pluck('user_id'));

        // Sweep across both versions of the windows, including meetings that now sit outside every cadence.
        return self::refreshMeetingTasks($institutionIds->all()) + self::resyncPeriodicityGapTasks($institutionIds);
    }

    /** @param list<array{duty_id: string, start_date: string, end_date: ?string}> $windows */
    public static function forRepresentativeTerms(Institution $institution, array $windows): void
    {
        self::refreshMeetingTasks([$institution->id], function (Builder $query) use ($windows): void {
            $query->where(function (Builder $periods) use ($windows): void {
                foreach ($windows as $window) {
                    $periods->orWhere(fn (Builder $period) => $period
                        ->where('start_time', '>=', $window['start_date'])
                        ->when($window['end_date'], fn (Builder $ends, string $end) => $ends->where('start_time', '<', Carbon::parse($end)->addDay())));
                }
            });
        });
    }

    /** @param list<string> $institutionIds */
    private static function refreshMeetingTasks(array $institutionIds, ?callable $within = null): int
    {
        $createMissingFrom = today()->subDays(self::CREATE_MISSING_DAYS);
        $query = Meeting::query()
            ->whereHas('institutions', fn (Builder $institutions) => $institutions->whereKey($institutionIds))
            ->with(['agendaItems.votes', 'institutions.types', 'tasks' => fn ($tasks) => $tasks->whereIn('action_type', Task::AGENDA_ACTION_TYPES)->with('users')])
            ->withExists(['tasks as has_cancelled_agenda_task' => fn ($tasks) => $tasks->cancelledAgenda()])
            ->where(fn (Builder $meetings) => $meetings
                ->whereHas('tasks', fn (Builder $tasks) => $tasks->whereIn('action_type', Task::AGENDA_ACTION_TYPES)->whereNull('completed_at'))
                ->orWhere('start_time', '>=', $createMissingFrom));
        if ($within !== null) {
            $within($query);
        }

        $count = 0;
        $query->chunkById(100, function ($meetings) use ($createMissingFrom, &$count): void {
            $rosters = ResolveTaskAssignees::forMeetings($meetings);
            foreach ($meetings as $meeting) {
                $assignees = $rosters[$meeting->id];
                $openTasks = $meeting->tasks->whereNull('completed_at');
                foreach ($openTasks as $task) {
                    MeetingAgendaTaskRoster::refresh($task, $meeting, keepExistingWhenEmpty: false, assignees: $assignees);
                    $count++;
                }

                if ($meeting->start_time->gte($createMissingFrom)
                    && $openTasks->isEmpty() && $assignees->isNotEmpty() && ! $meeting->getAttribute('has_cancelled_agenda_task')
                    && app(MeetingCompletionService::class)->calculate($meeting) !== 'complete') {
                    self::createMissingAgendaTask($meeting, $assignees);
                }
            }
        });

        return $count;
    }

    /** @param Collection<int, User> $assignees */
    private static function createMissingAgendaTask(Meeting $meeting, Collection $assignees): void
    {
        DB::transaction(function () use ($meeting, $assignees): void {
            if (Meeting::query()->whereKey($meeting->id)->lockForUpdate()->first(['id']) === null) {
                return;
            }

            $action = $meeting->agendaItems->isEmpty() ? ActionType::AgendaCreation : ActionType::AgendaCompletion;
            if ($meeting->tasks()->where('action_type', $action)->whereNull('completed_at')->exists()
                || ($action === ActionType::AgendaCompletion && $meeting->tasks()->where('action_type', $action)->exists())) {
                return;
            }

            app(MeetingTaskSubscriber::class)->createAgendaTask($meeting, $assignees);
        });
    }

    /** @param Collection<int, string> $institutionIds */
    private static function resyncPeriodicityGapTasks(Collection $institutionIds): int
    {
        $tasks = Task::query()
            ->whereMorphedTo('taskable', Institution::class)
            ->whereIn('taskable_id', $institutionIds)
            ->where('action_type', ActionType::PeriodicityGap)
            ->whereNull('completed_at')
            ->get();

        $rosters = ResolveTaskAssignees::forInstitutions($tasks->pluck('taskable_id'));
        foreach ($tasks as $task) {
            $task->users()->sync($rosters[$task->taskable_id]->pluck('id'));
        }

        return $tasks->count();
    }
}
