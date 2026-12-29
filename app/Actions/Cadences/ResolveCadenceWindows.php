<?php

namespace App\Actions\Cadences;

use App\Models\Cadence;
use App\Models\CadenceStart;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionSecretary;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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
     * @param  Collection<string, CadenceStart>  $starts
     * @return Collection<int, Cadence>
     */
    private static function shift(Collection $shared, Collection $starts, string $source): Collection
    {
        $lastRecorded = $shared->last(fn (Cadence $row): bool => $starts->has($row->id));
        if ($lastRecorded === null) {
            return $shared;
        }

        $latest = $starts->get($lastRecorded->id);
        $edges = $shared->map(function (Cadence $cadence) use ($starts, $lastRecorded, $latest): array {
            $start = $starts->get($cadence->id);
            $projected = $cadence->start_date->gt($lastRecorded->start_date);
            $date = $start->date ?? ($projected
                ? $latest->date->copy()->addYearsNoOverflow($cadence->start_date->year - $lastRecorded->start_date->year)
                : $cadence->start_date);

            return [$date, $projected, $start?->meeting_id, $projected || $start !== null];
        });

        return $shared->map(function (Cadence $cadence, int $index) use ($edges, $starts, $source): Cadence {
            [$date, $projected, $meetingId, $fromStarts] = $edges[$index];
            $next = $edges->get($index + 1);
            $end = $next !== null ? $next[0]->copy()->subDay() : (
                $projected || $starts->has($cadence->id) ? $date->copy()->addYearNoOverflow()->subDay() : $cadence->end_date
            );

            return $cadence->withResolvedDates($date, $end, $source, $projected, $meetingId, $fromStarts || ($next[3] ?? false));
        });
    }
}
