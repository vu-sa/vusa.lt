<?php

namespace App\Services;

use App\Models\AdventDoor;
use App\Models\TreeOrnament;
use App\Models\User;
use App\Support\ActiveSeason;
use App\Support\AdventCalendar;
use Carbon\CarbonInterface;

/** The season's tree on Pradžia: the small tree in the hero, its count and the way in. */
class SeasonTreeHomePresenter
{
    /** How many of the newest ornaments the small tree shows. */
    private const int HERO_ORNAMENTS = 60;

    /**
     * @return array{year: int, count: int, mineHung: bool, locked: bool, snowCover: float, ornaments: list<array{kind: string, color: string|null, second_color: string|null, string_length: int, x: float, y: float}>, unopenedDoors: bool}
     */
    public static function summary(ActiveSeason $season, User $user): array
    {
        $now = now();
        $locked = $season->treeLocked($now);

        return [
            'year' => $season->year,
            'count' => TreeOrnament::query()->where('year', $season->year)->count(),
            'mineHung' => TreeOrnament::query()->where('year', $season->year)->where('user_id', $user->id)->exists(),
            'locked' => $locked,
            'snowCover' => $season->snowCover($now),
            'ornaments' => self::ornaments($season->year),
            'unopenedDoors' => ! $locked && self::hasUnopenedDoors($season, $user, $now),
        ];
    }

    /**
     * The newest ornaments: where they hang, nothing about who.
     *
     * @return list<array{kind: string, color: string|null, second_color: string|null, string_length: int, x: float, y: float}>
     */
    private static function ornaments(int $year): array
    {
        $ornaments = [];

        foreach (TreeOrnament::query()->where('year', $year)->latest('hung_at')->limit(self::HERO_ORNAMENTS)
            ->get(['kind', 'color', 'second_color', 'string_length', 'x', 'y']) as $ornament) {
            $ornaments[] = [
                'kind' => (string) $ornament->kind,
                'color' => $ornament->color,
                'second_color' => $ornament->second_color,
                'string_length' => (int) $ornament->string_length,
                'x' => (float) $ornament->x,
                'y' => (float) $ornament->y,
            ];
        }

        return $ornaments;
    }

    /** Whether a door that can already be opened is still shut: Pradžia says so beside the way to the tree. */
    private static function hasUnopenedDoors(ActiveSeason $season, User $user, CarbonInterface $now): bool
    {
        $openable = array_values(array_filter(
            range(1, AdventCalendar::DOORS),
            fn (int $day): bool => AdventCalendar::canOpen($season, $day, $now),
        ));

        if ($openable === []) {
            return false;
        }

        $opened = AdventDoor::query()->where('year', $season->year)->where('user_id', $user->id)->whereIn('day', $openable)->count();

        return $opened < count($openable);
    }
}
