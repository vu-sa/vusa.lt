<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\SeasonUnlock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The tree's earned looks. Personal: every institution you sit in is green. Padalinys: at least
 * 80 % of a padalinys's counted institutions are green (vacant ones included), any of yours will
 * do. Green is whatever the institution status already says; a tier, once reached, is kept for
 * the season.
 */
class SeasonRewards
{
    /** Four in five, in whole institutions: ceil(total × 0.8) without float rounding. */
    private const int SHARE_NUMERATOR = 4;

    private const int SHARE_DENOMINATOR = 5;

    public function __construct(private InstitutionActivityStatusService $statuses) {}

    /**
     * Where the viewer stands, recording any tier reached just now when `$record` is set.
     *
     * @return array{
     *     personal: array{unlocked: bool, green: int, total: int},
     *     padalinys: array{unlocked: bool, tenant: string|null, tenants: list<array{name: string, green: int, total: int, needed: int}>}
     * }
     */
    public function progress(User $user, int $year, bool $record): array
    {
        $unlocks = SeasonUnlock::query()->where('year', $year)->where('user_id', $user->id)
            ->with('tenant:id,shortname')->get()->keyBy('tier');
        $personal = $this->personal($user);
        $padaliniai = $this->padaliniai($user);

        if ($record && ! $unlocks->has(SeasonUnlock::PERSONAL) && $personal['total'] > 0 && $personal['green'] === $personal['total']) {
            $unlocks->put(SeasonUnlock::PERSONAL, $this->unlock($user, $year, SeasonUnlock::PERSONAL, null));
        }

        $reached = $padaliniai->first(fn (array $tenant): bool => $tenant['needed'] === 0);

        if ($record && ! $unlocks->has(SeasonUnlock::PADALINYS) && $reached !== null) {
            $unlocks->put(SeasonUnlock::PADALINYS, $this->unlock($user, $year, SeasonUnlock::PADALINYS, $reached['id']));
        }

        return [
            'personal' => [...$personal, 'unlocked' => $unlocks->has(SeasonUnlock::PERSONAL)],
            'padalinys' => [
                'unlocked' => $unlocks->has(SeasonUnlock::PADALINYS),
                'tenant' => $unlocks->get(SeasonUnlock::PADALINYS)?->tenant?->shortname,
                'tenants' => $padaliniai->map(fn (array $tenant): array => [
                    'name' => $tenant['name'], 'green' => $tenant['green'], 'total' => $tenant['total'], 'needed' => $tenant['needed'],
                ])->values()->all(),
            ],
        ];
    }

    /** @return list<string> tiers held, after recording any reached now */
    public function tiers(User $user, int $year): array
    {
        $progress = $this->progress($user, $year, record: true);

        return array_keys(array_filter([
            SeasonUnlock::PERSONAL => $progress['personal']['unlocked'],
            SeasonUnlock::PADALINYS => $progress['padalinys']['unlocked'],
        ]));
    }

    /** @return array{green: int, total: int} */
    private function personal(User $user): array
    {
        $ids = $user->current_duties()->pluck('institution_id')->filter()->unique();

        if ($ids->isEmpty()) {
            return ['green' => 0, 'total' => 0];
        }

        return $this->tally(Institution::query()->whereKey($ids));
    }

    /** @return Collection<int, array{id: int, name: string, green: int, total: int, needed: int}> */
    private function padaliniai(User $user): Collection
    {
        $institutionIds = $user->current_duties()->pluck('institution_id')->filter()->unique();
        $tenantIds = Institution::query()->whereKey($institutionIds)->pluck('tenant_id')->filter()->unique();

        return Tenant::query()->whereKey($tenantIds)->orderBy('shortname')->get(['id', 'shortname'])
            ->map(function (Tenant $tenant): array {
                // Shared by everyone in the padalinys and slow to work out, so a few minutes stale is fine.
                $tally = Cache::remember("season:padalinys-green:v1:{$tenant->id}", now()->addMinutes(10),
                    fn (): array => $this->tally(RepStatisticsScope::institutions([$tenant->id])));
                $required = intdiv($tally['total'] * self::SHARE_NUMERATOR + self::SHARE_DENOMINATOR - 1, self::SHARE_DENOMINATOR);

                return ['id' => $tenant->id, 'name' => $tenant->shortname, ...$tally, 'needed' => max(0, $required - $tally['green'])];
            })
            ->filter(fn (array $tenant): bool => $tenant['total'] > 0)
            ->values();
    }

    /**
     * @param  Builder<Institution>  $query
     * @return array{green: int, total: int}
     */
    private function tally(Builder $query): array
    {
        $institutions = $this->statuses->withSummary($query)->get();

        return [
            'green' => $institutions->reject(fn (Institution $institution): bool => $this->statuses->resolve($institution)->status->requiresAction())->count(),
            'total' => $institutions->count(),
        ];
    }

    private function unlock(User $user, int $year, string $tier, ?int $tenantId): SeasonUnlock
    {
        return SeasonUnlock::query()->createOrFirst(
            ['year' => $year, 'user_id' => $user->id, 'tier' => $tier],
            ['tenant_id' => $tenantId, 'unlocked_at' => now()],
        )->load('tenant:id,shortname');
    }
}
