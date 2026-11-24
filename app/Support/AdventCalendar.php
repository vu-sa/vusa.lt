<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The 24 doors of the advent calendar on the tree page, one a day from the season's first day.
 * Behind each is a logo ornament; a logo in the roster is collected by opening its door instead
 * of being open to everyone. The roster is data: reorder or swap kinds freely before the season.
 */
final class AdventCalendar
{
    public const int DOORS = 24;

    /**
     * Day => ornament kind (a `logo-*` kind from ResolveOrnamentKinds::LOGOS). A day without a kind
     * stays shut ("coming soon") until its logo is drawn.
     *
     * @var array<int, string|null>
     */
    public const array ROSTER = [
        1 => 'logo-knf',
        2 => 'logo-mf',
        3 => 'logo-varna',
        4 => 'logo-gmc',
        5 => 'logo-if',
        6 => 'logo-tf',
        7 => 'logo-filf',
        8 => 'logo-vm',
        9 => 'logo-tspmi',
        10 => 'logo-ff',
        11 => 'logo-gmf',
        12 => 'logo-vm-sa',
        13 => 'logo-saziningai',
        14 => 'logo-csklp',
        15 => 'logo-efsa',
        16 => 'logo-filf-sa',
        17 => 'logo-filf-lape',
        18 => 'logo-fsf-sa',
        19 => 'logo-kf-sa',
        20 => 'logo-mif-sa',
        21 => 'logo-susa',
        22 => 'logo-uki',
        23 => null,
        24 => null,
    ];

    /** @return list<string> */
    public static function kinds(): array
    {
        return array_values(array_filter(self::ROSTER));
    }

    public static function kindFor(int $day): ?string
    {
        return self::ROSTER[$day] ?? null;
    }

    /** Midnight in Vilnius on the door's day. */
    public static function opensAt(ActiveSeason $season, int $day): CarbonImmutable
    {
        return $season->startsAt->addDays($day - 1);
    }

    public static function canOpen(ActiveSeason $season, int $day, CarbonInterface $now): bool
    {
        return $day >= 1 && $day <= self::DOORS
            && self::kindFor($day) !== null
            && $now->greaterThanOrEqualTo(self::opensAt($season, $day))
            && $now->lessThan($season->endsAt);
    }

    /** Today's door, while the calendar runs. */
    public static function today(ActiveSeason $season, CarbonInterface $now): ?int
    {
        $day = (int) floor($season->startsAt->diffInDays($now, false)) + 1;

        return $day >= 1 && $day <= self::DOORS ? $day : null;
    }
}
