<?php

namespace App\Actions;

use App\Models\AdventDoor;
use App\Models\User;
use App\Support\AdventCalendar;

/** The ornaments someone may hang: everyone's, plus the logos behind the calendar doors they opened. */
class ResolveOrnamentKinds
{
    public const array CLASSIC = ['bulb', 'bulb-vusa', 'straw', 'straw-tall', 'straw-garden', 'paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird'];

    /** The VU SA bauble's glass colours (each with its own seal colour in `types.ts`). */
    public const array VUSA_BAUBLE_COLORS = ['#bb061e', '#ffb113', '#f9f4ee', '#1a1512'];

    public const array OPEN_LOGOS = ['logo-turtle', 'logo-chgidk', 'logo-midi', 'logo-coins', 'logo-fiesta', 'logo-kd', 'logo-kodi'];

    public const array CALENDAR_LOGOS = ['logo-knf', 'logo-mf', 'logo-varna', 'logo-gmc', 'logo-if', 'logo-tf', 'logo-filf', 'logo-vm', 'logo-tspmi', 'logo-ff', 'logo-gmf', 'logo-vm-sa', 'logo-saziningai', 'logo-csklp', 'logo-efsa', 'logo-filf-sa', 'logo-filf-lape', 'logo-fsf-sa', 'logo-kf-sa', 'logo-mif-sa', 'logo-susa', 'logo-uki'];

    public const array LOGOS = [...self::OPEN_LOGOS, ...self::CALENDAR_LOGOS];

    public const array ALL = [...self::CLASSIC, ...self::LOGOS];

    /** @return list<string> */
    public static function basic(): array
    {
        return [...self::CLASSIC, ...self::OPEN_LOGOS];
    }

    /** @return list<string> */
    public static function execute(User $user, int $year): array
    {
        $opened = AdventDoor::query()->where('year', $year)->where('user_id', $user->id)->orderBy('day')->pluck('day')
            ->map(fn (int $day): ?string => AdventCalendar::kindFor($day))->filter()->all();

        return array_values(array_unique([...self::basic(), ...$opened]));
    }
}
