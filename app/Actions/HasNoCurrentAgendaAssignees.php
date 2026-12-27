<?php

namespace App\Actions;

use App\Actions\Cadences\ResolveCadenceForInstitution;
use App\Models\Cadence;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletingScope;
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

        return $meeting->institutions
            ->every(fn (Institution $institution): bool => self::mayStillFinish($institution, $memo)->intersect($assigneeIds)->isEmpty());
    }

    /**
     * Holders and secretaries whose term ended within the grace period, runs now or (for a duty) is yet to begin.
     *
     * @return Collection<int, string>
     */
    private static function mayStillFinish(Institution $institution, Collection $memo): Collection
    {
        $graceDate = today()->subDays(self::GRACE_DAYS)->toDateString();
        $key = $institution->id.':'.$graceDate;
        if (! $memo->has($key)) {
            $holders = Dutiable::query()
                ->where(fn (Builder $term) => $term->whereNull('end_date')->orWhereDate('end_date', '>=', $graceDate))
                ->where('dutiable_type', MorphMap::alias(User::class))
                ->whereHas('duty', fn (Builder $duty) => $duty->whereBelongsTo($institution))
                ->distinct()
                ->pluck('dutiable_id');

            $candidates = ResolveCadenceForInstitution::candidatesFor(collect([$institution->id]))[$institution->id];
            $cadences = collect(range(0, self::GRACE_DAYS))
                ->map(fn (int $daysAgo): ?Cadence => $candidates->first(fn (Cadence $cadence): bool => $cadence->contains(today()->subDays($daysAgo))))
                ->filter();
            $secretaries = InstitutionSecretary::query()
                ->whereBelongsTo($institution)
                ->whereIn('cadence_id', $cadences->pluck('id')->unique())
                ->pluck('user_id');

            $memo->put($key, $holders->merge($secretaries)->unique()->values());
        }

        return $memo->get($key);
    }
}
