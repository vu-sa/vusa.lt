<?php

namespace App\Actions\Dutiables;

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\Dutiables\BaseTermCoverage;
use App\Support\Dutiables\CadenceMatcher;
use App\Support\Dutiables\DutiableDiagnostic;
use App\Support\Dutiables\ExOfficioSeatDates;
use App\Support\Dutiables\StudyScopeKey;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Finds timeline anomalies over stored or staged periods. */
class AnalyzeDutiableTimeline
{
    /** Beyond this an off-boundary date reads as deliberate rather than as drift. */
    public const int OFF_CADENCE_MAX_DAYS = 45;

    public static function cadenceThreshold(Cadence $cadence): int
    {
        return $cadence->fromInstitutionStarts ? 90 : self::OFF_CADENCE_MAX_DAYS;
    }

    /**
     * @param  Collection<int, Dutiable>  $rows
     * @param  Collection<string, Collection<int, Cadence>>  $cadences
     * @param  array<string, array{start_date: string, end_date: string|null}>  $overrides
     *                                                                                      projected state, so the preview can diff "before" against "after"
     * @param  list<string>  $includeNestedOf
     * @param  Collection<int, Dutiable>|null  $relatedBaseRows
     * @return list<array<string, mixed>>
     */
    public static function execute(
        Collection $rows,
        Collection $cadences,
        array $overrides = [],
        array $includeNestedOf = [],
        ?User $viewer = null,
        ?Collection $relatedBaseRows = null,
    ): array {
        $periods = self::periods($rows, $overrides);

        $findings = [
            ...self::outsideBaseTerm($rows, $overrides, $rows->whereIn('id', $includeNestedOf)->concat($relatedBaseRows ?? []), $viewer),
            ...self::inverted($rows, $periods),
            ...self::overlapsAndBoundaries($rows, $periods),
            ...self::openEndedStale($rows, $periods, $cadences),
            ...self::exOfficioDrift($rows, $periods),
            ...self::offCadence($rows, $periods, $cadences),
            ...self::spansCadences($rows, $periods, $cadences),
            ...self::orphanDerivedSuspects($rows),
        ];

        return array_map(fn (DutiableDiagnostic $diagnostic) => $diagnostic->toArray(), $findings);
    }

    /** @return list<DutiableDiagnostic> */
    private static function outsideBaseTerm(Collection $rows, array $overrides, Collection $changedBases, ?User $viewer): array
    {
        new EloquentCollection($rows->all())->loadMissing('duty');
        $nested = $rows->filter(fn (Dutiable $row) => $row->duty?->base_duty_id !== null)
            ->concat(self::relatedNestedTerms($changedBases, $viewer))->unique('id');
        if ($nested->isEmpty()) {
            return [];
        }

        $key = fn (Dutiable $row, string $dutyId): string => "$dutyId:$row->dutiable_type:$row->dutiable_id";
        $periods = self::periods($nested, $overrides);
        $baseTerms = Dutiable::whereIn('duty_id', $nested->pluck('duty.base_duty_id')->unique())
            ->whereIn('dutiable_id', $nested->pluck('dutiable_id')->unique())
            ->get(['id', 'duty_id', 'dutiable_id', 'dutiable_type', 'start_date', 'end_date']);
        $baseTerms = $baseTerms->concat($changedBases->whereIn('id', array_keys($overrides)))->unique('id');
        $grouped = $baseTerms->groupBy(fn (Dutiable $row) => $key($row, $row->duty_id));
        $basePeriods = self::periods($baseTerms, $overrides);
        $findings = [];

        foreach ($nested as $row) {
            $period = $periods[$row->id];
            $coverage = $grouped->get($key($row, $row->duty->base_duty_id), collect())
                ->map(fn (Dutiable $base) => $basePeriods[$base->id]);

            if (! BaseTermCoverage::covers($coverage, $period['start'], $period['end'], tolerance: 1)) {
                $findings[] = new DutiableDiagnostic(
                    'outside_base_term', DutiableDiagnostic::SEVERITY_WARNING, [$row->id], $row->duty_id,
                );
            }
        }

        return $findings;
    }

    /** @return Collection<int, Dutiable> */
    private static function relatedNestedTerms(Collection $changed, ?User $viewer): Collection
    {
        if ($changed->isEmpty() || $viewer === null) {
            return collect();
        }

        $byBase = $changed->groupBy('duty_id');
        $children = Duty::query()->whereIn('base_duty_id', $byBase->keys())->get(['id', 'base_duty_id']);
        if ($children->isEmpty()) {
            return collect();
        }

        return Dutiable::whereIn('duty_id', $children->modelKeys())
            ->whereIn('dutiable_id', $changed->pluck('dutiable_id')->unique())
            ->with(['duty.institution', 'user'])->get()
            ->filter(fn (Dutiable $term) => $byBase->get($term->duty->base_duty_id, collect())
                ->contains(fn (Dutiable $base) => $base->dutiable_id === $term->dutiable_id && $base->dutiable_type === $term->dutiable_type)
                && $viewer->can('manageDutiable', $term));
    }

    /**
     * @param  Collection<int, Dutiable>  $rows
     * @param  array<string, array{start_date: string, end_date: string|null}>  $overrides
     * @return array<string, array{start: string, end: string|null}>
     */
    private static function periods(Collection $rows, array $overrides): array
    {
        $periods = [];

        foreach ($rows as $row) {
            $override = $overrides[$row->id] ?? null;

            $periods[$row->id] = [
                'start' => $override['start_date'] ?? $row->start_date->toDateString(),
                'end' => $override !== null ? $override['end_date'] : $row->end_date?->toDateString(),
            ];
        }

        return $periods;
    }

    /**
     * @param  Collection<int, Dutiable>  $rows
     * @param  array<string, array{start: string, end: string|null}>  $periods
     * @return list<DutiableDiagnostic>
     */
    private static function inverted(Collection $rows, array $periods): array
    {
        $findings = [];

        foreach ($rows as $row) {
            $period = $periods[$row->id];

            if ($period['end'] !== null && $period['end'] < $period['start']) {
                $findings[] = new DutiableDiagnostic(
                    'inverted', DutiableDiagnostic::SEVERITY_ERROR, [$row->id], $row->duty_id, $period,
                );
            }
        }

        return $findings;
    }

    /**
     * Two checks over the same walk, because both compare consecutive stints of one
     * holder on one duty.
     *
     * The grouping key includes `tenant_id`: an owning-tenant row and a cross-tenant
     * representative row for the same person are legitimately concurrent, and folding
     * them would be wrong (CollapseOverlappingDutiables groups the same way).
     *
     * @param  Collection<int, Dutiable>  $rows
     * @param  array<string, array{start: string, end: string|null}>  $periods
     * @return list<DutiableDiagnostic>
     */
    private static function overlapsAndBoundaries(Collection $rows, array $periods): array
    {
        $findings = [];
        new EloquentCollection($rows->all())->loadMissing(['duty:id,contacts_grouping', 'studyPrograms:id']);

        $groups = $rows->groupBy(fn (Dutiable $row) => implode('|', [$row->duty_id, $row->dutiable_id, $row->tenant_id]));

        foreach ($groups as $group) {
            $sorted = $group->sortBy(fn (Dutiable $row) => $periods[$row->id]['start'])->values();

            for ($i = 1; $i < $sorted->count(); $i++) {
                $earlier = $sorted[$i - 1];
                $later = $sorted[$i];

                $earlierEnd = $periods[$earlier->id]['end'];
                $laterStart = $periods[$later->id]['start'];

                if ($earlierEnd === null || $earlierEnd > $laterStart) {
                    if ($earlier->duty?->allowsConcurrentTerms()
                        && StudyScopeKey::forTerm($earlier) !== StudyScopeKey::forTerm($later)) {
                        continue;
                    }

                    $findings[] = new DutiableDiagnostic(
                        'overlap',
                        DutiableDiagnostic::SEVERITY_ERROR,
                        [$earlier->id, $later->id],
                        $earlier->duty_id,
                        ['suggested_end' => Carbon::parse($laterStart)->subDay()->toDateString()],
                    );

                    continue;
                }

                // One term ending the day the next begins is the 592-row habit the editor
                // exists to unpick — legal in the database, wrong in every reading of it.
                if ($earlierEnd === $laterStart) {
                    $findings[] = new DutiableDiagnostic(
                        'boundary_shared',
                        DutiableDiagnostic::SEVERITY_WARNING,
                        [$earlier->id, $later->id],
                        $earlier->duty_id,
                        ['suggested_end' => Carbon::parse($laterStart)->subDay()->toDateString()],
                    );
                }
            }
        }

        return $findings;
    }

    /**
     * A row with no end whose starting term has already finished. Informational, not a
     * defect: a re-elected member keeps one open row across several terms, so most of these
     * are seats still held. Only the admin knows which ones were never closed.
     *
     * @param  Collection<int, Dutiable>  $rows
     * @param  array<string, array{start: string, end: string|null}>  $periods
     * @param  Collection<string, Collection<int, Cadence>>  $cadences
     * @return list<DutiableDiagnostic>
     */
    private static function openEndedStale(Collection $rows, array $periods, Collection $cadences): array
    {
        $today = now()->toDateString();
        $findings = [];

        foreach ($rows as $row) {
            if ($periods[$row->id]['end'] !== null || $row->via_dutiable_id !== null) {
                continue;
            }

            $cadence = self::cadenceContaining($cadences, $row, $periods[$row->id]['start'], isStart: true);

            if ($cadence === null || $cadence->end_date->toDateString() >= $today) {
                continue;
            }

            $findings[] = new DutiableDiagnostic(
                'open_ended_stale',
                DutiableDiagnostic::SEVERITY_INFO,
                [$row->id],
                $row->duty_id,
                ['cadence_id' => $cadence->id, 'suggested_end' => $cadence->end_date->toDateString()],
            );
        }

        return $findings;
    }

    /**
     * @param  array<string, array{start: string, end: string|null}>  $periods
     * @return list<DutiableDiagnostic>
     */
    private static function exOfficioDrift(Collection $rows, array $periods): array
    {
        new EloquentCollection($rows->pluck('duty')->filter()->all())
            ->loadMissing('exOfficioTargetDuties');
        $projected = $rows->map(function (Dutiable $row) use ($periods): Dutiable {
            $projection = clone $row;
            $projection->fill(['start_date' => $periods[$row->id]['start'], 'end_date' => $periods[$row->id]['end']]);

            return $projection;
        })->keyBy('id');
        $plans = [];
        $findings = [];

        foreach ($rows as $row) {
            if ($row->via_dutiable_id === null || ! isset($periods[$row->via_dutiable_id]) || $row->ended_by_institution_deactivation) {
                continue;
            }
            $source = $projected->get($row->via_dutiable_id);
            if (! $source->duty->exOfficioTargetDuties->contains('id', $row->duty_id)) {
                continue;
            }
            $key = $source->id.':'.$row->duty_id;
            $plans[$key] ??= ExOfficioSeatDates::forTarget($source, $row->duty_id,
                $rows->where('via_dutiable_id', $source->id), today()->toDateString());
            $expected = $plans[$key]['dates'];
            if ($expected === null || $plans[$key]['seat']?->id !== $row->id) {
                continue;
            }
            $expectedPeriod = ['start' => $expected['start_date'], 'end' => $expected['end_date']];
            if ($periods[$row->id] !== $expectedPeriod) {
                $findings[] = new DutiableDiagnostic(
                    'ex_officio_drift',
                    DutiableDiagnostic::SEVERITY_WARNING,
                    [$row->id],
                    $row->duty_id,
                    ['source_id' => $row->via_dutiable_id, 'source' => $periods[$row->via_dutiable_id]],
                );
            }
        }

        return $findings;
    }

    /**
     * Each edge is measured against **its own** term, not against the start's.
     *
     * A row running 2024-07-01 → 2026-06-30 covers two cadences; comparing its end to the
     * 2024–2025 boundary reported drift of a full year, which the ≤45-day clamp then
     * silently swallowed. Resolving per edge is what makes such a row fixable.
     *
     * @param  Collection<int, Dutiable>  $rows
     * @param  array<string, array{start: string, end: string|null}>  $periods
     * @param  Collection<string, Collection<int, Cadence>>  $cadences
     * @return list<DutiableDiagnostic>
     */
    private static function offCadence(Collection $rows, array $periods, Collection $cadences): array
    {
        $findings = [];

        foreach ($rows as $row) {
            $period = $periods[$row->id];
            $drift = [];
            $cadenceIds = [];

            foreach (['start', 'end'] as $edge) {
                $value = $period[$edge];

                if ($value === null) {
                    continue;
                }

                $cadence = CadenceMatcher::nearestEdge($cadences->get($row->duty_id, collect()), Carbon::parse($value), $edge === 'start');

                if ($cadence === null) {
                    continue;
                }

                $boundary = $edge === 'start' ? $cadence->start_date : $cadence->end_date;
                $days = (int) Carbon::parse($value)->diffInDays($boundary, absolute: true);

                if ($days > 0 && $days <= self::cadenceThreshold($cadence)) {
                    $drift[$edge] = $days;
                    $cadenceIds[$edge] = $cadence->id;
                }
            }

            if ($drift !== []) {
                $findings[] = new DutiableDiagnostic(
                    'off_cadence',
                    DutiableDiagnostic::SEVERITY_INFO,
                    [$row->id],
                    $row->duty_id,
                    [
                        // The start's term stays the headline id so a single-cadence fix
                        // keeps working; `cadence_ids` is what a two-term row aligns by.
                        'cadence_id' => $cadenceIds['start'] ?? $cadenceIds['end'] ?? null,
                        'cadence_ids' => $cadenceIds,
                        'drift_days' => $drift,
                    ],
                );
            }
        }

        return $findings;
    }

    /**
     * A term covering more than one cadence — usually a re-election. Reported for context
     * only: the client offers no fix, since widening real dates to term edges is a guess.
     *
     * @param  Collection<int, Dutiable>  $rows
     * @param  array<string, array{start: string, end: string|null}>  $periods
     * @param  Collection<string, Collection<int, Cadence>>  $cadences
     * @return list<DutiableDiagnostic>
     */
    private static function spansCadences(Collection $rows, array $periods, Collection $cadences): array
    {
        $findings = [];

        foreach ($rows as $row) {
            $period = $periods[$row->id];

            if ($period['end'] === null || $row->via_dutiable_id !== null) {
                continue;
            }

            $start = Carbon::parse($period['start']);
            $end = Carbon::parse($period['end']);

            $covered = CadenceMatcher::overlapping($cadences->get($row->duty_id, collect()), $start, $end);

            if ($covered->count() < 2) {
                continue;
            }

            $findings[] = new DutiableDiagnostic(
                'spans_cadences',
                DutiableDiagnostic::SEVERITY_INFO,
                [$row->id],
                $row->duty_id,
                [
                    'count' => $covered->count(),
                    'cadence_ids' => $covered->pluck('id')->all(),
                    'suggested_start' => $covered->first()->start_date->toDateString(),
                    'suggested_end' => $covered->last()->end_date->toDateString(),
                ],
            );
        }

        return $findings;
    }

    /**
     * Reported, never fixed — see {@see FindSuspectExOfficioDutiables} for why guessing
     * here would take real access away from someone.
     *
     * @param  Collection<int, Dutiable>  $rows
     * @return list<DutiableDiagnostic>
     */
    private static function orphanDerivedSuspects(Collection $rows): array
    {
        $dutyIds = $rows->pluck('duty_id')->unique()->values()->all();
        $suspectIds = array_intersect(
            FindSuspectExOfficioDutiables::idsForDuties($dutyIds),
            $rows->pluck('id')->all(),
        );

        return array_map(
            fn (string $rowId) => new DutiableDiagnostic(
                'orphan_derived_suspect',
                DutiableDiagnostic::SEVERITY_INFO,
                [$rowId],
                $rows->firstWhere('id', $rowId)?->duty_id,
            ),
            array_values($suspectIds),
        );
    }

    /**
     * @param  Collection<string, Collection<int, Cadence>>  $cadences
     */
    private static function cadenceContaining(Collection $cadences, Dutiable $row, string $date, bool $isStart): ?Cadence
    {
        return CadenceMatcher::containingEdge($cadences->get($row->duty_id, collect()), Carbon::parse($date), $isStart);
    }
}
