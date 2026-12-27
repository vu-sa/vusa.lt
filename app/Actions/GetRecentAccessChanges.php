<?php

namespace App\Actions;

use App\Models\Pivots\Dutiable;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * "Tavo prieigos pasikeitė" (U14): the duty terms that began or ended for a user lately.
 *
 * One source for the notice command, the Pradžia band and the history on *Mano rolės*. Read from the
 * dutiable dates, because end-dating a term is not activity-logged. A term's last day is still
 * access, so it *ended* the day after `end_date`; `effectiveOn` is that day, `date` the one to show.
 * Terms of one duty that leave no gap are one access, so the seam between them is not a change.
 */
class GetRecentAccessChanges
{
    public const string STARTED = 'started';

    public const string ENDED = 'ended';

    /**
     * @return list<array{kind: string, dutyName: string, institutionName: string|null, date: string, effectiveOn: string, isExOfficio: bool, useOriginalDutyName: bool}>
     */
    public static function execute(User $user, int $days, ?CarbonInterface $now = null, ?int $limit = null): array
    {
        $today = ($now ?? now())->copy()->startOfDay();
        $from = $today->copy()->subDays($days);
        $dayBeforeWindow = $from->copy()->subDay();

        /** @var Collection<int, Dutiable> $terms */
        $terms = $user->dutiables()
            ->with('duty.institution')
            ->where(function (Builder $query) use ($from, $today, $dayBeforeWindow): void {
                $query->where(fn (Builder $start) => $start->whereDate('start_date', '>=', $from)->whereDate('start_date', '<=', $today))
                    ->orWhere(fn (Builder $end) => $end->whereDate('end_date', '>=', $dayBeforeWindow)->whereDate('end_date', '<', $today));
            })
            ->get()
            ->filter(fn (Dutiable $term): bool => $term->duty !== null);

        if ($terms->isEmpty()) {
            return [];
        }

        /** @var Collection<string, Collection<int, Dutiable>> $coverage */
        $coverage = $user->dutiables()
            ->whereIn('duty_id', $terms->pluck('duty_id')->unique())
            ->overlapping($dayBeforeWindow->toDateString(), $today->toDateString())
            ->get(['duty_id', 'start_date', 'end_date'])
            ->groupBy('duty_id');

        $suppressed = Activity::query()
            ->where('subject_type', (new Dutiable)->getMorphClass())
            ->whereIn('subject_id', $terms->pluck('id'))
            ->whereIn('event', ['ex_officio_reviewed', MergeDuties::SEAT_FOLDED_EVENT])
            ->get()
            ->groupBy('subject_id');

        $changes = [];

        foreach ($terms as $term) {
            $started = $term->start_date->copy()->startOfDay();
            $otherTerms = $coverage->get($term->duty_id, collect());
            $previousDay = $started->copy()->subDay();

            if ($started->betweenIncluded($from, $today)
                && ! $otherTerms->contains(fn (Dutiable $other): bool => self::coversDay($other, $previousDay))
                && ! self::suppressed($suppressed->get($term->id, collect()), self::STARTED, $started->toDateString())) {
                $changes[] = self::change($term, self::STARTED, $started, $started);
            }

            $lastDay = $term->end_date?->copy()->startOfDay();
            $ended = $lastDay?->copy()->addDay();

            if ($lastDay !== null && $ended->betweenIncluded($from, $today)
                && ! $otherTerms->contains(fn (Dutiable $other): bool => self::coversDay($other, $ended))
                && ! self::suppressed($suppressed->get($term->id, collect()), self::ENDED, $ended->toDateString())) {
                $changes[] = self::change($term, self::ENDED, $lastDay, $ended);
            }
        }

        usort($changes, fn (array $a, array $b): int => [$b['effectiveOn'], $a['dutyName']] <=> [$a['effectiveOn'], $b['dutyName']]);

        return array_slice($changes, 0, $limit);
    }

    private static function coversDay(Dutiable $term, CarbonInterface $day): bool
    {
        $date = $day->toDateString();

        return $term->start_date->toDateString() <= $date && ($term->end_date === null || $term->end_date->toDateString() >= $date);
    }

    private static function suppressed(Collection $entries, string $kind, string $date): bool
    {
        return $entries->contains(fn (Activity $entry) => data_get($entry->properties, 'suppressed_access_changes.'.$kind) === $date);
    }

    /**
     * @return array{kind: string, dutyName: string, institutionName: string|null, date: string, effectiveOn: string, isExOfficio: bool, useOriginalDutyName: bool}
     */
    private static function change(Dutiable $term, string $kind, CarbonInterface $date, CarbonInterface $effectiveOn): array
    {
        return [
            'kind' => $kind,
            'dutyName' => (string) $term->duty->name,
            'useOriginalDutyName' => (bool) $term->use_original_duty_name,
            'institutionName' => $term->duty->institution?->name,
            'date' => $date->toDateString(),
            'effectiveOn' => $effectiveOn->toDateString(),
            'isExOfficio' => $term->via_dutiable_id !== null,
        ];
    }
}
