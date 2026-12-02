<?php

namespace App\Services;

use App\Models\TreeOrnament;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class TreeOrnamentPresenter
{
    /** @return array<string, array{kind: string, color: string|null, second_color: string|null, finish: string}> */
    public static function badges(int $year): array
    {
        return Cache::remember(self::badgeCacheKey($year), now()->addMinutes(5), function () use ($year): array {
            $badges = [];

            foreach (TreeOrnament::query()->where('year', $year)->get(['user_id', 'kind', 'color', 'second_color', 'finish']) as $ornament) {
                $badges[(string) $ornament->user_id] = [
                    'kind' => $ornament->kind,
                    'color' => $ornament->color,
                    'second_color' => $ornament->second_color,
                    'finish' => $ornament->finish ?? 'plywood',
                ];
            }

            return $badges;
        });
    }

    public static function forgetBadges(int $year): void
    {
        Cache::forget(self::badgeCacheKey($year));
    }

    private static function badgeCacheKey(int $year): string
    {
        return "season:tree-badges:{$year}";
    }

    /** Who gave the ornament a heart, newest first.
     * @return list<array{id: string, name: string, profile_photo_path: string|null}>
     */
    public static function hearts(TreeOrnament $ornament): array
    {
        $users = [];

        foreach ($ornament->hearts()->with('user')->latest()->latest('id')->get() as $heart) {
            $users[] = ['id' => (string) $heart->user->id, 'name' => $heart->user->name, 'profile_photo_path' => $heart->user->profile_photo_path];
        }

        return $users;
    }

    /** @param Collection<int, TreeOrnament> $ornaments
     * @param  array<string, array{name: string, description: string, hung: string|null}>|null  $emblems
     * @return list<array{id: string, user: array{id: string, name: string, profile_photo_path: string|null}, tenant: string|null, kind: string, emblem: array{name: string, description: string, hung: string|null}|null, color: string|null, second_color: string|null, finish: string, cord: string, border: string, string_length: int, x: float, y: float, greeting: string|null, greeting_hidden: bool, hearts: int, hung_at: string, greeting_original?: string|null}>
     */
    public static function ornaments(Collection $ornaments, User $viewer, ?array $emblems = null): array
    {
        $emblems ??= EmblemPresenter::forKinds($ornaments->pluck('kind')->all());
        $payload = [];

        foreach ($ornaments as $ornament) {
            $payload[] = self::ornament($ornament, $viewer, $emblems);
        }

        return $payload;
    }

    /** @param array<string, array{name: string, description: string, hung: string|null}>|null $emblems
     * @return array{id: string, user: array{id: string, name: string, profile_photo_path: string|null}, tenant: string|null, kind: string, emblem: array{name: string, description: string, hung: string|null}|null, color: string|null, second_color: string|null, finish: string, cord: string, border: string, string_length: int, x: float, y: float, greeting: string|null, greeting_hidden: bool, hearts: int, hung_at: string, greeting_original?: string|null}
     */
    public static function ornament(TreeOrnament $ornament, ?User $viewer = null, ?array $emblems = null): array
    {
        $emblems ??= EmblemPresenter::forKinds([$ornament->kind]);
        $ornament->loadMissing('user.current_duties.institution.tenant');

        if (! array_key_exists('hearts_count', $ornament->getAttributes())) {
            $ornament->loadCount('hearts');
        }

        $hidden = $ornament->greeting_hidden_at !== null;
        $tenant = $ornament->user->current_duties->first(fn ($duty): bool => $duty->institution?->tenant !== null)?->institution?->tenant;
        $payload = [
            'id' => (string) $ornament->id,
            'user' => ['id' => (string) $ornament->user->id, 'name' => $ornament->user->name, 'profile_photo_path' => $ornament->user->profile_photo_path],
            'tenant' => $tenant?->shortname,
            'kind' => $ornament->kind,
            'emblem' => $emblems[$ornament->kind] ?? null,
            'color' => $ornament->color,
            'second_color' => $ornament->second_color,
            'finish' => $ornament->finish ?? 'plywood',
            'cord' => $ornament->cord ?? 'twine',
            'border' => $ornament->border ?? 'straw',
            'string_length' => (int) $ornament->string_length,
            'x' => (float) $ornament->x,
            'y' => (float) $ornament->y,
            'greeting' => $hidden ? null : $ornament->greeting,
            'greeting_hidden' => $hidden,
            'hearts' => (int) $ornament->hearts_count,
            'hung_at' => $ornament->hung_at->toIso8601String(),
        ];

        if ($hidden && $viewer !== null && ($viewer->id === $ornament->user_id || $viewer->isSuperAdmin())) {
            $payload['greeting_original'] = $ornament->greeting;
        }

        return $payload;
    }
}
