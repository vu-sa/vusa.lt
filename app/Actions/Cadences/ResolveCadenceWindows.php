<?php

namespace App\Actions\Cadences;

use App\Models\Cadence;
use App\Models\CadenceStart;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use App\Models\Pivots\Dutiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class ResolveCadenceWindows
{
    /** @return Collection<int, Cadence> */
    public static function shared(): Collection
    {
        return Cadence::query()->orderBy('start_date')->orderBy('id')->get()->toBase();
    }

    /**
     * @param  Collection<int, covariant Duty|Institution>  $records
     * @return Collection<string, Collection<int, Cadence>>
     */
    public static function forRecords(Collection $records): Collection
    {
        $institutions = self::institutions($records->whereInstanceOf(Duty::class)->pluck('institution_id'));

        return self::forSources($records->mapWithKeys(fn (Duty|Institution $record): array => [
            $record->id => $record->cadence_institution_id ?? ($record instanceof Duty
                ? ($institutions->get($record->institution_id)->cadence_institution_id ?? $record->institution_id)
                : $record->id),
        ]));
    }

    /**
     * Keyed by duty; a term whose duty was deleted is measured against the shared cadences.
     *
     * @param  Collection<array-key, Dutiable>  $terms
     * @param  Collection<int, covariant Duty|Institution>|null  $also
     * @return Collection<string, Collection<int, Cadence>>
     */
    public static function forTerms(Collection $terms, ?Collection $also = null): Collection
    {
        $windows = self::forRecords(collect($terms->pluck('duty')->whereInstanceOf(Duty::class))->concat($also ?? [])->unique('id')->values());
        $missing = $terms->pluck('duty_id')->unique()->diff($windows->keys());

        return $missing->isEmpty() ? $windows : $windows->union($missing->mapWithKeys(fn (string $id): array => [$id => self::shared()]));
    }

    /**
     * @param  Collection<int, string>  $ids
     * @return Collection<string, Collection<int, Cadence>>
     */
    public static function forInstitutions(Collection $ids): Collection
    {
        $institutions = self::institutions($ids);

        return self::forSources($ids->unique()->mapWithKeys(fn (string $id): array => [
            $id => $institutions->get($id)->cadence_institution_id ?? $id,
        ]));
    }

    /**
     * @param  Collection<int, InstitutionSecretary>  $nominations
     * @return Collection<int, array{institution_id: string, cadence: Cadence}>
     */
    public static function forNominations(Collection $nominations): Collection
    {
        $windows = self::forInstitutions($nominations->pluck('institution_id'))->map(fn (Collection $rows): Collection => $rows->keyBy('id'));

        return collect($nominations->all())->flatMap(function (InstitutionSecretary $nomination) use ($windows): array {
            $cadence = $windows[$nomination->institution_id]->get($nomination->cadence_id);

            return $cadence === null ? [] : [['institution_id' => $nomination->institution_id, 'cadence' => $cadence]];
        });
    }

    /**
     * @param  Collection<int, covariant string|null>  $ids
     * @return Collection<string, Institution>
     */
    private static function institutions(Collection $ids): Collection
    {
        $ids = $ids->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return Institution::withTrashed()->whereKey($ids->all())
            ->get(['id', 'cadence_institution_id'])->keyBy('id');
    }

    /**
     * @param  Collection<string, covariant string|null>  $sources
     * @return Collection<string, Collection<int, Cadence>>
     */
    private static function forSources(Collection $sources): Collection
    {
        if ($sources->isEmpty()) {
            return collect();
        }

        $shared = self::shared();
        $unshifted = $shared->map(fn (Cadence $cadence): Cadence => $cadence->withResolvedDates(
            $cadence->start_date, $cadence->end_date, null, false, null, false,
        ));
        $starts = CadenceStart::query()
            ->whereIn('institution_id', $sources->filter()->unique()->values())
            ->whereIn('cadence_id', $shared->pluck('id'))
            ->get()->groupBy('institution_id');
        $windows = $starts->map(fn (Collection $rows, string $source): Collection => self::shift($shared, $rows->keyBy('cadence_id'), $source));

        return $sources->map(fn (?string $source): Collection => $windows->get($source) ?? $unshifted);
    }

    /**
     * @param  Collection<int, Cadence>  $shared
     * @param  Collection<int, CadenceStart>  $starts
     */
    public static function orderedWithStart(Collection $shared, Collection $starts, string $institutionId, string $cadenceId, Carbon $date): bool
    {
        $proposed = $starts->keyBy('cadence_id')->put($cadenceId, new CadenceStart([
            'cadence_id' => $cadenceId,
            'date' => $date,
        ]));

        return self::startsAreOrdered($shared, $proposed, $institutionId);
    }

    /**
     * @param  Collection<int, Cadence>  $shared
     * @param  Collection<array-key, CadenceStart>  $starts
     */
    public static function startsAreOrdered(Collection $shared, Collection $starts, string $institutionId): bool
    {
        return self::shift($shared, $starts->keyBy('cadence_id'), $institutionId)
            ->every(fn (Cadence $cadence): bool => $cadence->start_date->lte($cadence->end_date));
    }

    /**
     * @param  Collection<int, Cadence>  $shared
     * @param  Collection<array-key, CadenceStart>  $starts
     */
    public static function ensureStartsOrdered(Collection $shared, Collection $starts, string $field): void
    {
        $shared = $shared->sortBy(fn (Cadence $cadence): array => [$cadence->start_date->toDateString(), $cadence->id])->values();
        foreach ($starts->groupBy('institution_id') as $source => $rows) {
            if (! self::startsAreOrdered($shared, $rows, $source)) {
                throw ValidationException::withMessages([$field => __('cadences.validation.start_order')]);
            }
        }
    }

    /**
     * @param  Collection<int, Cadence>  $shared
     * @param  Collection<string, CadenceStart>  $starts
     * @return Collection<int, Cadence>
     */
    private static function shift(Collection $shared, Collection $starts, string $source): Collection
    {
        if (! $shared->contains(fn (Cadence $cadence): bool => $starts->has($cadence->id))) {
            return $shared;
        }

        $recorded = null;
        $edges = [];
        foreach ($shared as $cadence) {
            $start = $starts->get($cadence->id);
            if ($start !== null) {
                $recorded = ['date' => $start->date, 'year' => $cadence->start_date->year];
            }

            $repeat = fn (int $years): Carbon => $recorded['date']->copy()
                ->addYearsNoOverflow($cadence->start_date->year - $recorded['year'] + $years);
            $edges[] = [
                'date' => $recorded === null ? $cadence->start_date : $repeat(0),
                'following' => $recorded === null ? null : $repeat(1),
                'start' => $start,
                'shifted' => $recorded !== null,
            ];
        }

        return $shared->values()->map(function (Cadence $cadence, int $index) use ($edges, $source): Cadence {
            $edge = $edges[$index];
            $next = $edges[$index + 1] ?? null;
            $shifted = $edge['shifted'] || ($next['shifted'] ?? false);
            $following = $next === null ? $edge['following'] : ($shifted ? $next['date'] : null);

            return $cadence->withResolvedDates(
                $edge['date'],
                $following?->copy()->subDay() ?? $cadence->end_date,
                $source,
                projected: $edge['shifted'] && $edge['start'] === null,
                start: $edge['start'],
                fromStarts: $shifted,
            );
        });
    }
}
