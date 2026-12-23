<?php

namespace App\Services;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\SeasonUnlock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The tree's earned looks. Personal: every counted institution you sit in is green. Padalinys: at least
 * 80 % of a padalinys's counted institutions are green (vacant ones included), any of yours will do.
 * Counted means RepStatisticsScope, as on Pradžia; a tier, once reached, is kept for the season.
 */
class SeasonRewards
{
    /** Four in five, in whole institutions: ceil(total × 0.8) without float rounding. */
    private const int SHARE_NUMERATOR = 4;

    private const int SHARE_DENOMINATOR = 5;

    private const string CACHE_PREFIX = 'season:padalinys-green:v1:';

    public function __construct(private readonly InstitutionActivityStatusService $statuses) {}

    public static function forgetTenant(?int $tenantId): void
    {
        if ($tenantId !== null) {
            Cache::forget(self::CACHE_PREFIX.$tenantId);
        }
    }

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
        $dutyTable = (new Duty)->getTable();
        $duties = $user->current_duties()
            ->where("{$dutyTable}.is_active", true)
            ->get(["{$dutyTable}.id", "{$dutyTable}.institution_id"]);
        $institutionIds = $duties->pluck('institution_id')->filter()->unique()->values()->all();
        $quotaTenantIds = $duties->pluck('pivot.tenant_id')->filter()->unique()->values()->all();
        $personal = $institutionIds === []
            ? ['green' => 0, 'total' => 0]
            : $this->tally(RepStatisticsScope::institutions()->whereKey($institutionIds));
        $padaliniai = ($institutionIds === [] && $quotaTenantIds === []) ? collect() : $this->padaliniai($institutionIds, $quotaTenantIds);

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
        $stored = SeasonUnlock::query()->where('year', $year)->where('user_id', $user->id)->pluck('tier')->all();

        if (in_array(SeasonUnlock::PERSONAL, $stored, true) && in_array(SeasonUnlock::PADALINYS, $stored, true)) {
            return [SeasonUnlock::PERSONAL, SeasonUnlock::PADALINYS];
        }

        $progress = $this->progress($user, $year, record: true);

        return array_keys(array_filter([
            SeasonUnlock::PERSONAL => $progress['personal']['unlocked'],
            SeasonUnlock::PADALINYS => $progress['padalinys']['unlocked'],
        ]));
    }

    /**
     * @param  list<string>  $institutionIds
     * @param  list<int>  $quotaTenantIds
     * @return Collection<int, array{id: int, name: string, green: int, total: positive-int, needed: int}>
     */
    private function padaliniai(array $institutionIds, array $quotaTenantIds = []): Collection
    {
        $tenantIds = Institution::query()->whereKey($institutionIds)->pluck('tenant_id')
            ->merge($quotaTenantIds)
            ->filter()
            ->unique();

        return Tenant::query()->whereKey($tenantIds)->orderBy('shortname')->get(['id', 'shortname'])
            ->map(function (Tenant $tenant): array {
                // Shared by everyone in the padalinys and flushed when meetings or check-ins change.
                $tally = Cache::remember(self::CACHE_PREFIX.$tenant->id, now()->addMinutes(10),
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
