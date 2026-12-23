<?php

namespace App\Services;

use App\Actions\ResolveOrnamentKinds;
use App\Models\SeasonUnlock;
use App\Models\TreeOrnament;
use App\Models\User;
use App\Settings\SeasonSettings;
use App\Support\OrnamentLooks;
use Carbon\CarbonInterface;

class SeasonTreeMinePresenter
{
    /** @return list<string> */
    public static function allowedKinds(User $user, int $year, ?TreeOrnament $own, bool $locked = false): array
    {
        if ($locked) {
            return [];
        }

        $kinds = ResolveOrnamentKinds::execute($user, $year);
        if ($own !== null && ! in_array($own->kind, $kinds, true)) {
            $kinds[] = $own->kind;
        }

        return $kinds;
    }

    /**
     * @param  array{personal: array{unlocked: bool, green: int, total: int}, padalinys: array{unlocked: bool, tenant: string|null, tenants: list<array{name: string, green: int, total: int, needed: int}>}}|null  $progress
     * @return list<string>
     */
    public static function tiersFromProgress(?array $progress): array
    {
        if ($progress === null) {
            return [];
        }

        return array_keys(array_filter([
            SeasonUnlock::PERSONAL => $progress['personal']['unlocked'],
            SeasonUnlock::PADALINYS => $progress['padalinys']['unlocked'],
        ]));
    }

    /**
     * @param  list<string>  $allowedKinds
     * @param  list<string>  $tiers
     * @param  array<string, array{name: string, description: string, hung: string|null}>|null  $emblems
     * @return array{
     *     ornament: array{id: string, user: array{id: string, name: string, profile_photo_path: string|null}, tenant: string|null, kind: string, emblem: array{name: string, description: string, hung: string|null}|null, color: string|null, second_color: string|null, finish: string, cord: string, border: string, string_length: int, x: float, y: float, greeting: string|null, greeting_hidden: bool, hearts: int, hung_at: string, greeting_original?: string|null}|null,
     *     allowedKinds: list<string>,
     *     allowedLooks: array{finish: list<string>, cord: list<string>, border: list<string>},
     *     adjustUntil: string|null,
     *     rehangAt: string|null
     * }
     */
    public static function present(
        ?TreeOrnament $own,
        User $user,
        array $allowedKinds,
        array $tiers,
        SeasonSettings $settings,
        CarbonInterface $now,
        ?array $emblems = null,
    ): array {
        $adjustUntil = $own?->hung_at->addMinutes($settings->ornament_adjust_minutes);
        $rehangAt = $own?->hung_at->addHours($settings->ornament_cooldown_hours);

        return [
            'ornament' => $own === null ? null : TreeOrnamentPresenter::ornament($own, $user, $emblems),
            'allowedKinds' => $allowedKinds,
            'allowedLooks' => OrnamentLooks::allowed($tiers),
            'adjustUntil' => $adjustUntil?->greaterThan($now) ? $adjustUntil->toIso8601String() : null,
            'rehangAt' => $rehangAt?->greaterThan($now) ? $rehangAt->toIso8601String() : null,
        ];
    }
}
