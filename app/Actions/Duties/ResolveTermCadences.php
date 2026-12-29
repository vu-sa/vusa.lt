<?php

namespace App\Actions\Duties;

use App\Actions\Cadences\ResolveCadenceForDuty;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Support\Dutiables\ServedCadences;
use Illuminate\Support\Collection;

/** Which cadences each started term was served in, for a history that spans several duties. */
final class ResolveTermCadences
{
    /**
     * @param  Collection<int, Duty>  $duties  the terms' duties
     * @param  Collection<int, Dutiable>  $terms
     * @return array{terms: array<string, list<array{id: string}>>, cadences: list<array{id: string, label: string, start_date: string, end_date: string}>}
     */
    public static function execute(Collection $duties, Collection $terms): array
    {
        $pools = ResolveCadenceForDuty::applicableForDuties($duties->unique('id')->values());
        $today = today()->toDateString();
        $served = [];
        $cadences = [];

        foreach ($terms as $term) {
            $start = $term->start_date->toDateString();
            $end = $term->end_date?->toDateString();
            if ($start > $today || ! isset($pools[$term->duty_id])) {
                continue;
            }

            // A term still running counts up to today, so it never lists cadences that have not begun.
            $rows = ServedCadences::forTerm($pools[$term->duty_id], $start, $end !== null && $end < $today ? $end : null, $today);
            $served[$term->id] = $rows->map(fn (Cadence $cadence): array => ['id' => $cadence->id])->values()->all();
            foreach ($rows as $cadence) {
                $cadences[$cadence->id] ??= [
                    'id' => $cadence->id,
                    'label' => $cadence->label,
                    'start_date' => $cadence->start_date->toDateString(),
                    'end_date' => $cadence->end_date->toDateString(),
                ];
            }
        }

        return ['terms' => $served, 'cadences' => array_values($cadences)];
    }
}
