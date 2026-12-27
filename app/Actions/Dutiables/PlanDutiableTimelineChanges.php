<?php

namespace App\Actions\Dutiables;

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\CadenceMatcher;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\Dutiables\DutiableTimelineChange;
use App\Support\Dutiables\DutiableTimelinePlan;
use App\Support\Dutiables\ExOfficioSeatDates;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Folds a timeline operation list into a concrete per-row move.
 *
 * The client sends operations, never dates it expects to be trusted: the drag emits
 * `set_dates`, the dock's buttons and the suggestion list emit the rest, and both the
 * dry-run preview and the write re-derive the outcome here. Operations apply in order
 * over a running projection, so "close the open ends, then align" reads as it runs.
 */
class PlanDutiableTimelineChanges
{
    /** Beyond this an "off cadence" row is deliberate, not drift, and bulk align leaves it alone. */
    public const int DEFAULT_ALIGN_THRESHOLD_DAYS = 45;

    /**
     * @param  list<array<string, mixed>>  $operations
     */
    public static function execute(array $operations, bool $lockRows = false, ?User $viewer = null): DutiableTimelinePlan
    {
        $rowIds = self::targetedRowIds($operations);
        if ($lockRows) {
            $dutyIds = Dutiable::query()->whereKey($rowIds)->select('duty_id');
            app(DutyAssignmentService::class)->lockDuties(Duty::withTrashed()->whereIn('id', $dutyIds)->get());
        }
        $rows = self::loadRows($rowIds, $lockRows);
        $cadences = self::cadencesFor($rows);

        /** @var array<string, array{start_date: string, end_date: string|null}> $state */
        $state = [];
        /** @var array<string, list<string>> $reasons */
        $reasons = [];

        foreach ($rows as $id => $row) {
            $state[$id] = [
                'start_date' => $row->start_date->toDateString(),
                'end_date' => $row->end_date?->toDateString(),
            ];
            $reasons[$id] = [];
        }

        $original = $state;

        foreach ($operations as $operation) {
            foreach ($operation['row_ids'] as $rowId) {
                if (! isset($state[$rowId])) {
                    continue;
                }

                $next = self::apply($operation, $state[$rowId], self::applicable($cadences, $rows->get($rowId)));

                if ($next !== $state[$rowId]) {
                    $state[$rowId] = $next;
                    $reasons[$rowId][] = $operation['type'];
                }
            }
        }

        return self::buildPlan($rows, $original, $state, $reasons, $cadences, $viewer);
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  array{start_date: string, end_date: string|null}  $current
     * @param  Collection<int, Cadence>  $cadences
     * @return array{start_date: string, end_date: string|null}
     */
    private static function apply(array $operation, array $current, Collection $cadences): array
    {
        return match ($operation['type']) {
            'set_dates' => self::setDates($operation, $current),
            'align_to_cadence' => self::alignToCadence($operation, $current, $cadences),
            'close_open_ended' => self::closeOpenEnded($operation, $current),
            default => $current,
        };
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  array{start_date: string, end_date: string|null}  $current
     * @return array{start_date: string, end_date: string|null}
     */
    private static function setDates(array $operation, array $current): array
    {
        // `end_date` present-but-null means "make this open-ended"; absent means "leave it".
        if (array_key_exists('start_date', $operation) && $operation['start_date'] !== null) {
            $current['start_date'] = $operation['start_date'];
        }

        if (array_key_exists('end_date', $operation)) {
            $current['end_date'] = $operation['end_date'];
        }

        return $current;
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  array{start_date: string, end_date: string|null}  $current
     * @param  Collection<int, Cadence>  $cadences
     * @return array{start_date: string, end_date: string|null}
     */
    private static function alignToCadence(array $operation, array $current, Collection $cadences): array
    {
        $edges = $operation['edges'] ?? 'both';
        $threshold = $operation['threshold_days'] ?? self::DEFAULT_ALIGN_THRESHOLD_DAYS;
        $named = isset($operation['cadence_id']) ? $cadences->firstWhere('id', $operation['cadence_id']) : null;

        // A term can span more than one cadence, in which case measuring both edges
        // against the start's term produces nonsense. With no `cadence_id` each edge
        // resolves its own nearest boundary, which is what the dock's Align button sends.
        $startCadence = $named ?? self::nearest($cadences, $current['start_date'], isStart: true);
        $endCadence = $named ?? ($current['end_date'] !== null
            ? self::nearest($cadences, $current['end_date'], isStart: false)
            : null);

        if (($edges === 'start' || $edges === 'both') && $startCadence !== null) {
            $current['start_date'] = self::alignedOr(
                $current['start_date'], $startCadence->start_date->toDateString(), $threshold
            );
        }

        // An open-ended row is closed by `close_open_ended`, not by aligning — aligning
        // is about drift on a date that already exists.
        if (($edges === 'end' || $edges === 'both') && $current['end_date'] !== null && $endCadence !== null) {
            $current['end_date'] = self::alignedOr(
                $current['end_date'], $endCadence->end_date->toDateString(), $threshold
            );
        }

        return $current;
    }

    /**
     * The cadence whose window contains the date, else the one whose start sits closest
     * to it.
     *
     * @param  Collection<int, Cadence>  $cadences
     */
    private static function nearest(Collection $cadences, string $date, bool $isStart): ?Cadence
    {
        if ($cadences->isEmpty()) {
            return null;
        }

        $at = Carbon::parse($date);

        return CadenceMatcher::containingEdge($cadences, $at, $isStart)
            ?? $cadences->sortBy(
                fn (Cadence $cadence) => $cadence->start_date->diffInDays($at, absolute: true)
            )->first();
    }

    /**
     * Snaps only when the gap is small enough to read as drift; a genuinely different
     * date is left alone so a bulk align cannot quietly rewrite an intentional term.
     */
    private static function alignedOr(string $date, string $target, ?int $thresholdDays): string
    {
        if ($thresholdDays === null) {
            return $target;
        }

        return Carbon::parse($date)->diffInDays(Carbon::parse($target), absolute: true) <= $thresholdDays
            ? $target
            : $date;
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  array{start_date: string, end_date: string|null}  $current
     * @return array{start_date: string, end_date: string|null}
     */
    private static function closeOpenEnded(array $operation, array $current): array
    {
        if ($current['end_date'] !== null) {
            return $current;
        }

        $current['end_date'] = $operation['end_date'];

        return $current;
    }

    /**
     * @param  Collection<string, Dutiable>  $rows
     * @param  array<string, array{start_date: string, end_date: string|null}>  $original
     * @param  array<string, array{start_date: string, end_date: string|null}>  $state
     * @param  array<string, list<string>>  $reasons
     * @param  Collection<int, Cadence>  $cadences
     */
    private static function buildPlan(
        Collection $rows,
        array $original,
        array $state,
        array $reasons,
        Collection $cadences,
        ?User $viewer,
    ): DutiableTimelinePlan {
        $changes = [];
        $unchanged = [];
        /** @var Collection<int, Dutiable> $projectedSeats */
        $projectedSeats = collect();

        foreach ($rows as $id => $row) {
            if ($state[$id] === $original[$id]) {
                $unchanged[] = $id;

                continue;
            }

            $blocked = self::blockReason($row, $state[$id]);
            $derived = self::projectDerived($row, $state[$id]);
            if ($blocked === null) {
                $projectedSeats->push(...self::changedDerivedSeats($row, $derived)->all());
            }

            $changes[] = new DutiableTimelineChange(
                rowId: $id,
                holderId: $row->dutiable_id,
                holderName: $row->user?->name,
                holderPronouns: $row->user?->getTranslations('pronouns') ?? [],
                useOriginalDutyName: (bool) $row->use_original_duty_name,
                dutyName: $row->duty?->name,
                before: $original[$id],
                after: $state[$id],
                reasons: array_values(array_unique($reasons[$id])),
                derived: array_map(function (array $seat): array {
                    unset($seat['target_duty_id']);

                    return $seat;
                }, $derived),
                blocked: $blocked,
            );
        }

        $writable = array_filter(
            $state,
            fn (array $dates, string $rowId) => ($rows->get($rowId)?->via_dutiable_id) === null,
            ARRAY_FILTER_USE_BOTH,
        );

        $analyzable = $rows->values();
        $changed = array_keys(array_filter($reasons));
        $projectedDates = $projectedSeats->mapWithKeys(fn (Dutiable $seat): array => [$seat->id => DutiablePeriods::dates($seat)]);

        return new DutiableTimelinePlan(
            $changes,
            $unchanged,
            $rows,
            AnalyzeDutiableTimeline::execute($analyzable, $cadences, includeNestedOf: $changed, viewer: $viewer, relatedBaseRows: $projectedSeats),
            AnalyzeDutiableTimeline::execute($analyzable, $cadences, $writable + $projectedDates->all(), $changed, $viewer, $projectedSeats),
        );
    }

    /**
     * @param  list<array{id: string, target_duty_id: string, start_date: string, end_date: string|null}>  $derived
     * @return Collection<int, Dutiable>
     */
    private static function changedDerivedSeats(Dutiable $source, array $derived): Collection
    {
        $stored = $source->derivedDutiables->keyBy('id');
        $changed = collect();

        foreach ($derived as $seat) {
            $dates = ['start_date' => $seat['start_date'], 'end_date' => $seat['end_date']];
            $existing = $stored->get($seat['id']);
            if ($existing !== null && DutiablePeriods::dates($existing) === $dates) {
                continue;
            }

            $changed->push(new Dutiable()->forceFill([
                ...$dates,
                'id' => $seat['id'],
                'duty_id' => $seat['target_duty_id'],
                'dutiable_id' => $source->dutiable_id,
                'dutiable_type' => $source->dutiable_type,
            ]));
        }

        return $changed;
    }

    /**
     * Every cadence the touched duties could be measured against: the institution
     * ladders in play plus the global one they fall back to.
     *
     * @param  Collection<string, Dutiable>  $rows
     * @return Collection<int, Cadence>
     */
    private static function cadencesFor(Collection $rows): Collection
    {
        $institutionIds = $rows->map(fn (Dutiable $row) => $row->duty?->institution_id)
            ->filter()
            ->unique()
            ->values();

        return Cadence::query()
            ->where(function ($query) use ($institutionIds): void {
                $query->whereNull('institution_id');

                if ($institutionIds->isNotEmpty()) {
                    $query->orWhereIn('institution_id', $institutionIds->all());
                }
            })
            ->orderBy('start_date')
            ->get();
    }

    /**
     * An institution that defines its own cadences never falls back to the global ladder —
     * same rule as ResolveCadenceForDuty and AnalyzeDutiableTimeline.
     *
     * @param  Collection<int, Cadence>  $cadences
     * @return Collection<int, Cadence>
     */
    private static function applicable(Collection $cadences, ?Dutiable $row): Collection
    {
        return CadenceMatcher::applicable($cadences, $row?->duty?->institution_id);
    }

    /**
     * Uses the reconciler's planner so the preview respects link windows and closure history.
     *
     * @param  array{start_date: string, end_date: string|null}  $after
     * @return list<array{id: string, target_duty_id: string, duty_name: string|null, use_original_duty_name: bool, start_date: string, end_date: string|null}>
     */
    private static function projectDerived(Dutiable $row, array $after): array
    {
        if ($row->via_dutiable_id !== null) {
            return [];
        }
        $projection = clone $row;
        $projection->fill($after);
        $targets = $row->duty->exOfficioTargetDuties()->with('institution')->get()
            ->filter(fn ($target): bool => ! $target->isArchived() && $target->institution !== null);
        if ($row->duty->isArchived() || $row->duty->institution === null || $row->ended_by_institution_deactivation) {
            $targets = collect();
        }
        $updates = collect();
        $creates = collect();
        foreach ($targets as $target) {
            $expected = ExOfficioSeatDates::forTarget($projection, $target->id, $row->derivedDutiables, today()->toDateString());
            $dates = $expected['dates'];
            if ($dates === null) {
                continue;
            }
            if ($expected['seat'] !== null) {
                $updates->put($expected['seat']->id, $dates);
            } elseif ($dates['end_date'] === null || $dates['end_date'] >= today()->toDateString()) {
                $creates->push([...$dates, 'target_duty_id' => $target->id]);
            }
        }

        $existing = $row->derivedDutiables->map(fn (Dutiable $derived) => [
            'id' => $derived->id, 'target_duty_id' => $derived->duty_id, 'duty_name' => $derived->duty?->name,
            'use_original_duty_name' => (bool) $derived->use_original_duty_name,
            'start_date' => $updates->get($derived->id)['start_date'] ?? $derived->start_date->toDateString(),
            'end_date' => $updates->has($derived->id) ? $updates[$derived->id]['end_date'] : $derived->end_date?->toDateString(),
        ]);
        $created = $creates->map(fn (array $period) => [
            'id' => 'new:'.$row->id.':'.$period['target_duty_id'],
            'target_duty_id' => $period['target_duty_id'],
            'duty_name' => $targets->firstWhere('id', $period['target_duty_id'])?->name,
            'use_original_duty_name' => false,
            'start_date' => $period['start_date'], 'end_date' => $period['end_date'],
        ]);

        return collect($existing->all())->merge($created)->values()->all();
    }

    /**
     * Keeps blocked rows in the preview instead of silently dropping an invalid or derived edit.
     *
     * @param  array{start_date: string, end_date: string|null}  $after
     */
    private static function blockReason(Dutiable $row, array $after): ?string
    {
        if ($row->via_dutiable_id !== null) {
            return 'derived';
        }

        if ($after['end_date'] !== null && $after['end_date'] < $after['start_date']) {
            return 'inverted';
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $operations
     * @return list<string>
     */
    private static function targetedRowIds(array $operations): array
    {
        $ids = [];

        foreach ($operations as $operation) {
            foreach ($operation['row_ids'] as $rowId) {
                $ids[$rowId] = true;
            }
        }

        return array_keys($ids);
    }

    /**
     * @param  list<string>  $rowIds
     * @return Collection<string, Dutiable>
     */
    private static function loadRows(array $rowIds, bool $lockRows): Collection
    {
        if ($rowIds === []) {
            return collect();
        }

        return Dutiable::query()
            ->with(['duty:id,name,institution_id,base_duty_id', 'user:id,name,pronouns', 'derivedDutiables.duty:id,name', 'derivedDutiables.media'])
            ->whereIn('id', $rowIds)
            ->when($lockRows, fn ($rows) => $rows->orderBy('id')->lockForUpdate())
            ->get()
            ->keyBy('id');
    }
}
