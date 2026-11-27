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
        2 => 'logo-kf-sa',
        3 => 'logo-tf',
        4 => 'logo-varna',
        5 => 'logo-vm-sa',
        6 => 'logo-ff-laidas',
        7 => 'logo-if',
        8 => 'logo-gmc',
        9 => 'logo-startfm',
        10 => 'logo-ff',
        11 => 'logo-csklp',
        12 => 'logo-filf-sa',
        13 => 'logo-gmf',
        14 => 'logo-filf',
        15 => 'logo-tspmi',
        16 => 'logo-filf-lape',
        17 => 'logo-mif-sa',
        18 => 'logo-khf',
        19 => 'logo-mf',
        20 => 'logo-susa',
        21 => 'logo-saoc',
        22 => 'logo-uki',
        23 => 'logo-efsa',
        24 => 'logo-turtle',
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
