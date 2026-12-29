<?php

namespace App\Actions\Duties;

use App\Actions\Cadences\ResolveCadenceForDuty;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\DutySuccession;
use App\Models\User;
use App\Services\DutyAccessService;
use App\Support\Dutiables\ServedCadences;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class LoadDutyCadenceHistory
{
    /** @return Collection<string, Duty> */
    public static function duties(Duty $origin, ?User $viewer): Collection
    {
        $query = Duty::withTrashed()->where('institution_id', $origin->institution_id);
        if ($viewer !== null) {
            app(DutyAccessService::class)->visibleDuties($query, $viewer);
        }

        // Whoever opened the duty may read its own history, whatever the list shows them.
        return $query->get(['id', 'institution_id', 'cadence_institution_id'])->keyBy('id')->put($origin->id, $origin);
    }

    /**
     * @param  list<string>  $ids
     * @return Builder<Duty>
     */
    public static function visiblePredecessors(array $ids, ?User $viewer): Builder
    {
        $query = Duty::whereKey($ids);

        return $viewer === null ? $query : app(DutyAccessService::class)->visibleDuties($query, $viewer);
    }

    /** @return Collection<array-key, Collection<int, DutySuccession>> keyed by successor duty ID */
    public static function predecessorLinks(): Collection
    {
        return DutySuccession::query()->orderBy('id')
            ->get(['id', 'successor_id', 'predecessor_id', 'effective_on'])->toBase()->groupBy('successor_id');
    }

    /** @return array<string, string> keyed by predecessor duty ID */
    public static function predecessorBoundaries(string $root, Collection $links, int $maxDepth = PHP_INT_MAX): array
    {
        $boundaries = [];
        $expanded = [];
        $queue = [[$root, null, 0]];
        while ($queue !== []) {
            [$node, $boundary, $depth] = array_shift($queue);
            if ($depth >= $maxDepth || (isset($expanded[$node]) && $expanded[$node] >= $boundary)) {
                continue;
            }

            $incoming = $links->get($node, collect())->filter(fn (DutySuccession $link) => $boundary === null || $link->effective_on->toDateString() <= $boundary);
            if ($node !== $root && $incoming->contains('predecessor_id', $root)) {
                continue;
            }
            $expanded[$node] = $boundary;

            foreach ($incoming as $edge) {
                $id = $edge->predecessor_id;
                if ($id === $root) {
                    continue;
                }

                $date = $edge->effective_on->toDateString();
                $boundaries[$id] = max($date, $boundaries[$id] ?? $date);
                $queue[] = [$id, $date, $depth + 1];
            }
        }

        return $boundaries;
    }

    /** @return array{terms: array<string, list<array{id: string, ordinal: int}>>, cadences: Collection<int, Cadence>} */
    public static function execute(Duty $origin, Collection $userIds, ?User $viewer, ?Collection $links = null): array
    {
        if ($userIds->isEmpty()) {
            return ['terms' => [], 'cadences' => collect()];
        }

        $institutionDuties = self::duties($origin, $viewer);
        $links ??= self::predecessorLinks();

        $boundaries = [];
        foreach ($institutionDuties->keys() as $root) {
            foreach (self::predecessorBoundaries($root, $links) as $id => $date) {
                $boundaries[$id] = max($date, $boundaries[$id] ?? $date);
            }
        }

        $predecessorIds = array_values(array_diff(array_keys($boundaries), $institutionDuties->keys()->all()));
        $predecessors = self::visiblePredecessors($predecessorIds, $viewer)->get(['id', 'institution_id', 'cadence_institution_id']);
        $pools = ResolveCadenceForDuty::applicableForDuties($institutionDuties->values()->concat($predecessors));
        $today = today()->toDateString();
        $terms = Dutiable::whereIn('duty_id', array_keys($pools))->whereIn('dutiable_id', $userIds)
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->get(['id', 'dutiable_id', 'duty_id', 'start_date', 'end_date']);

        $byTerm = [];
        foreach ($terms->groupBy('dutiable_id') as $personTerms) {
            $served = collect();
            $memberships = [];
            foreach ($personTerms as $term) {
                $start = $term->start_date->toDateString();
                if (! $institutionDuties->has($term->duty_id) && $start >= $boundaries[$term->duty_id]) {
                    continue;
                }

                $cadences = ServedCadences::forTerm($pools[$term->duty_id], $start, $term->end_date?->toDateString(), $today);
                $memberships[$term->id] = $cadences;
                $served = $served->concat($cadences);
            }

            $ordinals = ServedCadences::ordinals($served);
            foreach ($memberships as $termId => $cadences) {
                $byTerm[$termId] = $cadences->map(fn (Cadence $cadence) => [
                    'id' => $cadence->id, 'ordinal' => $ordinals[$cadence->id],
                ])->all();
            }
        }

        return ['terms' => $byTerm, 'cadences' => collect($pools)->collapse()->unique('id')->values()];
    }
}
