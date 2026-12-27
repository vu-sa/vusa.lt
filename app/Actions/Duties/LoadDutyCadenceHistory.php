<?php

namespace App\Actions\Duties;

use App\Actions\Cadences\ResolveCadenceForDuty;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\DutySuccession;
use App\Models\User;
use App\Support\Dutiables\ServedCadences;
use App\Support\MorphMap;
use Illuminate\Support\Collection;

final class LoadDutyCadenceHistory
{
    /** @return Collection<string, Duty> */
    public static function duties(Duty $origin): Collection
    {
        return Duty::withTrashed()->where('institution_id', $origin->institution_id)->get(['id', 'institution_id'])->keyBy('id');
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
        $queue = [[$root, null, 0]];
        while ($queue !== []) {
            [$node, $boundary, $depth] = array_shift($queue);
            if ($depth >= $maxDepth) {
                continue;
            }

            $incoming = $links->get($node, collect())->filter(fn (DutySuccession $link) => $boundary === null || $link->effective_on->toDateString() <= $boundary);
            if ($node !== $root && $incoming->contains('predecessor_id', $root)) {
                continue;
            }

            foreach ($incoming->groupBy('predecessor_id') as $id => $edges) {
                if ($id === $root || isset($boundaries[$id])) {
                    continue;
                }
                $date = $edges->max(fn (DutySuccession $edge) => $edge->effective_on->toDateString());
                $boundaries[$id] = $date;
                $queue[] = [$id, $date, $depth + 1];
            }
        }

        return $boundaries;
    }

    /** @return array{terms: array<string, list<array{id: string, ordinal: int}>>, cadences: Collection<int, Cadence>} */
    public static function execute(Duty $origin, Collection $userIds, ?Collection $links = null, ?Collection $institutionDuties = null): array
    {
        if ($userIds->isEmpty()) {
            return ['terms' => [], 'cadences' => collect()];
        }

        $institutionDuties ??= self::duties($origin);
        $links ??= self::predecessorLinks();

        $boundaries = [];
        foreach ($institutionDuties->keys() as $root) {
            foreach (self::predecessorBoundaries($root, $links) as $id => $date) {
                $boundaries[$id] = max($date, $boundaries[$id] ?? $date);
            }
        }

        $predecessors = Duty::withTrashed()->whereKey(array_values(array_diff(array_keys($boundaries), $institutionDuties->keys()->all())))
            ->get(['id', 'institution_id']);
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
