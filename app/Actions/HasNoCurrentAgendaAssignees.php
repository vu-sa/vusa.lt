<?php

namespace App\Actions;

use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class HasNoCurrentAgendaAssignees
{
    /** How long after a term ends its agendas can still be finished; {@see Task::fromPastTermOf()} lists them as long. */
    public const int GRACE_DAYS = 30;

    public static function execute(Task $task, ?Collection $memo = null): bool
    {
        $meeting = $task->taskable;
        if (! $meeting instanceof Meeting || $meeting->start_time->isFuture()) {
            return false;
        }

        $assigneeIds = $task->assigneeIds();
        if ($assigneeIds === []) {
            return false;
        }

        $meeting->loadMissing(['institutions' => fn (BelongsToMany $institutions) => $institutions->getQuery()->withoutGlobalScope(SoftDeletingScope::class)]);
        if ($meeting->institutions->isEmpty()) {
            return false;
        }

        $memo ??= collect();
        $today = today();
        $graceDate = $today->copy()->subDays(self::GRACE_DAYS);

        foreach ($meeting->institutions as $institution) {
            if (self::holdersOn($institution, $today, $memo)->intersect($assigneeIds)->isNotEmpty()
                || self::holdersOn($institution, $graceDate, $memo)->intersect($assigneeIds)->isNotEmpty()
                || self::holdersNotEndedBefore($institution, $graceDate, $memo)->intersect($assigneeIds)->isNotEmpty()) {
                return false;
            }
        }

        return true;
    }

    /** @return Collection<int, string> */
    private static function holdersOn(Institution $institution, Carbon $date, Collection $memo): Collection
    {
        $key = $institution->id.':'.$date->toDateString();
        if (! $memo->has($key)) {
            $memo->put($key, GetInstitutionMembers::execute($institution, $date)
                ->merge(GetInstitutionSecretaries::execute($institution, $date))->pluck('id'));
        }

        return $memo->get($key);
    }

    /** @return Collection<int, string> */
    private static function holdersNotEndedBefore(Institution $institution, Carbon $graceDate, Collection $memo): Collection
    {
        $key = $institution->id.':not-ended-before:'.$graceDate->toDateString();
        if (! $memo->has($key)) {
            $memo->put($key, Dutiable::query()
                ->where(fn (Builder $terms) => $terms->whereNull('end_date')->orWhereDate('end_date', '>=', $graceDate))
                ->where('dutiable_type', MorphMap::alias(User::class))
                ->whereHas('duty', fn (Builder $duty) => $duty->whereBelongsTo($institution))
                ->distinct()
                ->pluck('dutiable_id'));
        }

        return $memo->get($key);
    }
}
