<?php

namespace App\Actions;

use App\Models\Cadence;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Task;
use App\Models\User;
use App\Services\MeetingCompletionService;
use App\Support\MorphMap;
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
    /**
     * @return int the number of tasks whose assignees were rewritten
     */
    public static function execute(Institution $institution, Cadence $cadence): int
    {
        return self::within($institution, $cadence, $cadence->start_date, $cadence->end_date);
    }

    /**
     * Re-staff every institution the term staffs, over an explicit window.
     *
     * The window is passed in rather than read off the cadence because a term whose dates
     * just moved has to be swept where it *was* as well as where it is now: a meeting that
     * fell out of it needs handing back to the membership just as much as one that fell in
     * needs handing to the secretaries.
     *
     * @param  Collection<int, Institution>  $institutions
     * @return int the number of tasks whose assignees were rewritten
     */
    public static function forTerm(Cadence $cadence, Collection $institutions, Carbon $from, Carbon $to): int
    {
        return $institutions->sum(fn (Institution $institution) => self::within($institution, $cadence, $from, $to));
    }

    /**
     * Re-staff every term the institution has secretaries on — for when the ladder it
     * follows switches between the shared one and its own overrides.
     *
     * @return int the number of tasks whose assignees were rewritten
     */
    public static function forInstitution(Institution $institution): int
    {
        return Cadence::query()
            ->whereHas('secretaryAssignments', fn ($query) => $query->where('institution_id', $institution->getKey()))
            ->get()
            ->sum(fn (Cadence $cadence) => self::execute($institution, $cadence));
    }

    /**
     * The institutions whose tasks a term can move by appearing, moving or going: those with secretaries
     * on any term of the same ladder. An unstaffed term counts too, because where two overlap the earlier
     * one applies. Everywhere else the fallback to date-scoped members already holds.
     *
     * @return Collection<int, Institution>
     */
    public static function institutionsAffectedBy(Cadence $cadence): Collection
    {
        return Institution::query()
            ->whereHas('secretaryAssignments', fn ($query) => $query
                ->whereHas('cadence', fn ($cadences) => $cadences->forInstitution($cadence->institution_id)))
            ->get();
    }

    private static function within(Institution $institution, Cadence $cadence, Carbon $from, Carbon $to): int
    {
        return self::resyncMeetingTasks($institution, $from, $to)
            + self::resyncPeriodicityGapTask($institution, $cadence);
    }

    /** @param list<array{duty_id: string, start_date: string, end_date: ?string}> $windows */
    public static function forRepresentativeTerms(Institution $institution, array $windows): void
    {
        self::refreshMeetingTasks($institution, function (Builder $query) use ($windows): void {
            $query->where(function (Builder $periods) use ($windows): void {
                foreach ($windows as $window) {
                    $periods->orWhere(fn (Builder $period) => $period
                        ->where('start_time', '>=', $window['start_date'])
                        ->when($window['end_date'], fn (Builder $ends, string $end) => $ends->where('start_time', '<', Carbon::parse($end)->addDay())));
                }
            });
        }, createMissingFrom: today()->subDays(90));
    }

    private static function resyncMeetingTasks(Institution $institution, Carbon $from, Carbon $to): int
    {
        return self::refreshMeetingTasks($institution, fn (Builder $query) => $query->whereBetween('start_time', [
            $from->copy()->startOfDay(),
            $to->copy()->endOfDay(),
        ]));
    }

    private static function refreshMeetingTasks(Institution $institution, callable $within, ?Carbon $createMissingFrom = null): int
    {
        $query = Meeting::query()
            ->whereHas('institutions', fn (Builder $institutions) => $institutions->whereKey($institution->id))
            ->with(['institutions', 'tasks' => fn ($tasks) => $tasks->whereIn('action_type', Task::AGENDA_ACTION_TYPES)->with('users')]);
        $within($query);

        $openAgendaTasks = fn (Builder $tasks) => $tasks->whereIn('action_type', Task::AGENDA_ACTION_TYPES)->whereNull('completed_at');
        if ($createMissingFrom !== null) {
            $query->with(['agendaItems.votes', 'institutions.types'])
                ->withExists(['tasks as has_cancelled_agenda_task' => fn ($tasks) => $tasks->cancelledAgenda()])
                ->where(fn (Builder $meetings) => $meetings->whereHas('tasks', $openAgendaTasks)->orWhere('start_time', '>=', $createMissingFrom));
        } else {
            $query->whereHas('tasks', $openAgendaTasks);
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

                if ($createMissingFrom !== null && $meeting->start_time->gte($createMissingFrom)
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

    /**
     * A periodicity-gap task is about the institution right now, so it is only in
     * scope when the term being edited is the one we are currently in.
     */
    private static function resyncPeriodicityGapTask(Institution $institution, Cadence $cadence): int
    {
        if (! $cadence->contains(Carbon::today())) {
            return 0;
        }

        $task = Task::query()
            ->where('taskable_type', MorphMap::alias(Institution::class))
            ->where('taskable_id', $institution->getKey())
            ->where('action_type', ActionType::PeriodicityGap)
            ->whereNull('completed_at')
            ->first();

        if ($task === null) {
            return 0;
        }

        $task->users()->sync(ResolveTaskAssignees::forInstitution($institution)->pluck('id'));

        return 1;
    }
}
