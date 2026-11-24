<?php

namespace App\Support;

use App\Models\SeasonUnlock;

/**
 * What an ornament is dressed in: a material (logo ornaments only), a string and a card border.
 * The first of each is everyone's, the rest are earned by tier. Mirrors `tree/ornament/premium.ts`.
 */
final class OrnamentLooks
{
    public const array FINISH = [
        'everyone' => ['plywood'],
        SeasonUnlock::PERSONAL => ['gilded', 'porcelain'],
        SeasonUnlock::PADALINYS => ['stained-glass', 'crystal'],
    ];

    public const array CORD = [
        'everyone' => ['twine'],
        SeasonUnlock::PERSONAL => ['candy', 'ribbon'],
        SeasonUnlock::PADALINYS => ['gold', 'beads'],
    ];

    public const array BORDER = [
        'everyone' => ['straw'],
        SeasonUnlock::PERSONAL => ['snow', 'fir'],
        SeasonUnlock::PADALINYS => ['juosta', 'gilded'],
    ];

    /** @return list<string> */
    public static function all(string $look): array
    {
        return array_merge(...array_values(self::groups()[$look]));
    }

    /**
     * @param  list<string>  $tiers  earned tiers
     * @return array{finish: list<string>, cord: list<string>, border: list<string>}
     */
    public static function allowed(array $tiers): array
    {
        $allowed = [];

        foreach (self::groups() as $look => $groups) {
            $allowed[$look] = array_merge(...array_values(array_intersect_key($groups, array_flip(['everyone', ...$tiers]))));
        }

        return $allowed;
    }

    /** @return array{finish: array<string, list<string>>, cord: array<string, list<string>>, border: array<string, list<string>>} */
    private static function groups(): array
    {
        return ['finish' => self::FINISH, 'cord' => self::CORD, 'border' => self::BORDER];
    }
}
