<?php

namespace App\Actions;

use App\Models\AdventDoor;
use App\Models\User;
use App\Support\AdventCalendar;

/** The ornaments someone may hang: everyone's, plus the logos behind the calendar doors they opened. */
class ResolveOrnamentKinds
{
    public const array CLASSIC = ['bulb', 'straw', 'straw-tall', 'straw-garden', 'paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird'];

    /** Wooden cut-outs of VU SA logos, drawn in `logoOrnaments.ts`. */
    public const array LOGOS = ['logo-ff', 'logo-filf', 'logo-gmc', 'logo-if', 'logo-knf', 'logo-mf', 'logo-tf', 'logo-tspmi', 'logo-vm', 'logo-vm-sa', 'logo-kd', 'logo-csklp', 'logo-chgidk', 'logo-gmf', 'logo-varna', 'logo-coins', 'logo-fiesta', 'logo-kodi', 'logo-midi', 'logo-saziningai', 'logo-turtle'];

    public const array ALL = [...self::CLASSIC, ...self::LOGOS];

    /** @return list<string> the classics and every logo that is not behind a calendar door */
    public static function basic(): array
    {
        return [...self::CLASSIC, ...array_values(array_diff(self::LOGOS, AdventCalendar::kinds()))];
    }

    /** @return list<string> */
    public static function execute(User $user, int $year): array
    {
        $opened = AdventDoor::query()->where('year', $year)->where('user_id', $user->id)->orderBy('day')->pluck('day')
            ->map(fn (int $day): ?string => AdventCalendar::kindFor($day))->filter()->all();

        return array_values(array_unique([...self::basic(), ...$opened]));
    }
}
