<?php

namespace App\Support;

use App\Models\TreeOrnament;
use App\Models\User;
use App\Settings\SeasonSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

class Season
{
    private const string LAST_TREE_YEAR_KEY = 'season:last-tree-year:v1';

    /** Days the countdown on Pradžia shows before the season starts. */
    public const int COUNTDOWN_DAYS = 7;

    public function __construct(private readonly SeasonSettings $settings) {}

    /**
     * The season's key for the page's <html>, for someone who has not switched the decorations off.
     * Only decoration: when the settings cannot be read the page simply renders without it.
     */
    public function decorationKey(?User $user): ?string
    {
        if (! self::decorationsEnabled($user)) {
            return null;
        }

        return rescue(fn (): ?string => $this->current()?->key, null, report: false);
    }

    public static function decorationsEnabled(?User $user): bool
    {
        return ($user?->ui_preferences['seasonal_decorations'] ?? true) !== false;
    }

    /** New dates can turn a tree into last year's, or back: work it out again. */
    public static function forgetLastTreeYear(): void
    {
        Cache::forget(self::LAST_TREE_YEAR_KEY);
    }

    public function current(?CarbonInterface $now = null): ?ActiveSeason
    {
        if (! $this->settings->enabled) {
            return null;
        }

        $now = CarbonImmutable::instance($now ?? now())->setTimezone(config('app.timezone'));

        foreach ([$now->year, $now->year - 1] as $year) {
            $season = $this->forYear($year);

            if ($season->isActive($now)) {
                return $season;
            }
        }

        return null;
    }

    /** Whether ornaments can still be hung on that year's tree. */
    public function treeIsOpen(int $year): bool
    {
        $now = now();
        $current = $this->current($now);

        return $current !== null && $current->year === $year && ! $current->treeLocked($now);
    }

    public function lastTreeYear(): ?int
    {
        if ($this->current() !== null) {
            return null;
        }

        $year = (int) Cache::remember(self::LAST_TREE_YEAR_KEY, now()->addHour(), function (): int {
            foreach (TreeOrnament::query()->where('year', '>=', 2026)->select('year')->distinct()->orderByDesc('year')->pluck('year') as $year) {
                if ($this->forYear((int) $year)->endsAt->lessThanOrEqualTo(now())) {
                    return (int) $year;
                }
            }

            return 0;
        });

        return $year === 0 ? null : $year;
    }

    /**
     * When the next season starts, while that is at most a week away; null otherwise.
     *
     * @return array{startsAt: string}|null
     */
    public function countdown(?CarbonInterface $now = null): ?array
    {
        if (! $this->settings->enabled) {
            return null;
        }

        $now = CarbonImmutable::instance($now ?? now())->setTimezone(config('app.timezone'));

        foreach ([$now->year, $now->year + 1] as $year) {
            $startsAt = $this->forYear($year)->startsAt;

            if ($now->lessThan($startsAt) && $now->greaterThanOrEqualTo($startsAt->subDays(self::COUNTDOWN_DAYS))) {
                return ['startsAt' => $startsAt->toIso8601String()];
            }
        }

        return null;
    }

    public function forYear(int $year): ActiveSeason
    {
        return new ActiveSeason(
            key: 'advent',
            year: $year,
            startsAt: $this->date($this->settings->starts_on, $year),
            treeLocksAt: $this->date($this->settings->tree_locks_on, $year),
            endsAt: $this->date($this->settings->ends_on, $year)->addDay(),
        );
    }

    private function date(string $monthDay, int $year): CarbonImmutable
    {
        [$month, $day] = array_map(intval(...), explode('-', $monthDay));
        $dateYear = $monthDay < $this->settings->starts_on ? $year + 1 : $year;

        $firstOfMonth = CarbonImmutable::create($dateYear, $month, 1, 0, 0, 0, config('app.timezone'));

        return $firstOfMonth->day(min($day, $firstOfMonth->daysInMonth));
    }
}
