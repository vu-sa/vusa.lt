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
        self::loadEligible($meeting->institutions->pluck('id'), $memo);

        return $meeting->institutions->every(fn (Institution $institution): bool => $memo[$institution->id]->intersect($assigneeIds)->isEmpty());
    }

    /** @param Collection<int, string> $institutionIds */
    public static function loadEligible(Collection $institutionIds, Collection $memo): void
    {
        $missing = $institutionIds->unique()->reject(fn (string $id): bool => $memo->has($id))->values();
        if ($missing->isEmpty()) {
            return;
        }

        $today = today();
        $graceDate = $today->copy()->subDays(self::GRACE_DAYS)->toDateString();
        $holders = Dutiable::query()
            ->where(fn (Builder $term) => $term->whereNull('end_date')->orWhereDate('end_date', '>=', $graceDate))
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereHas('duty', fn (Builder $duty) => $duty->whereIn('institution_id', $missing))
            ->with('duty:id,institution_id')->get(['duty_id', 'dutiable_id'])
            ->groupBy(fn (Dutiable $term): string => (string) $term->duty?->institution_id);

        $windows = ResolveCadenceForInstitution::candidatesFor($missing);
        $nominations = InstitutionSecretary::query()->whereIn('institution_id', $missing)->get()->groupBy('institution_id');

        foreach ($missing as $id) {
            $cadences = collect(range(0, self::GRACE_DAYS))
                ->map(fn (int $daysAgo): ?Cadence => $windows[$id]->last(fn (Cadence $cadence): bool => $cadence->contains($today->copy()->subDays($daysAgo))))
                ->filter()->pluck('id')->unique();
            $secretaries = $nominations->get($id, collect())->whereIn('cadence_id', $cadences)->pluck('user_id');
            $memo->put($id, $holders->get($id, collect())->pluck('dutiable_id')->merge($secretaries)->unique()->values());
        }
    }
}
