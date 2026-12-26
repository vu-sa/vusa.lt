<?php

namespace App\Services;

use App\Enums\ResponsibilityPurpose;
use App\Enums\TenantType;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Task;
use App\Models\User;
use App\Settings\RepMetricSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class RepStatisticsScope
{
    /** @return Builder<Institution> */
    public static function institutions(?array $tenantIds = null, array $typeIds = []): Builder
    {
        $query = Institution::query()->active()
            ->when($tenantIds !== null, fn ($query) => $query->whereIn('tenant_id', $tenantIds))
            ->when($typeIds !== [], fn ($query) => $query->whereHas('types', fn ($types) => $types->whereKey($typeIds)))
            ->whereHas('tenant', fn ($query) => $query->whereIn('type', TenantType::representationalValues()));

        return app(InstitutionScopeResolver::class)->constrainToScopes($query, app(RepMetricSettings::class)->countedInstitutionScopes());
    }

    /**
     * Whether any of the institution's scopes is ticked in RepMetricSettings (active state aside),
     * matching institutions(). Untracked bodies still record meetings; they only skip gaps and reminders.
     */
    public static function tracksPeriodicity(Institution $institution): bool
    {
        $counted = app(RepMetricSettings::class)->countedInstitutionScopes();

        return collect(app(InstitutionScopeResolver::class)->candidateScopes($institution))
            ->contains(fn ($scope) => in_array($scope, $counted, true));
    }

    /**
     * The in-memory twin of institutions() for an already loaded institution (tenant aside).
     */
    public static function counts(Institution $institution): bool
    {
        if (! $institution->is_active) {
            return false;
        }

        return self::tracksPeriodicity($institution);
    }

    /** @return Builder<User> */
    public static function representatives(?array $tenantIds, CarbonInterface $at, array $typeIds = []): Builder
    {
        return User::query()->whereHas('dutiables', fn (Builder $terms) => self::representativeTerms($terms, $tenantIds, $at, $typeIds));
    }

    /** @param Builder<Dutiable> $terms */
    private static function representativeTerms(Builder $terms, ?array $tenantIds, CarbonInterface $at, array $typeIds = []): void
    {
        $terms->activeOn($at->toDateString())
            ->whereHas('duty', fn ($duties) => $duties
                ->where('is_active', true)
                ->holdingPurpose(ResponsibilityPurpose::StudentRepresentation)
                ->whereIn('institution_id', self::institutions($tenantIds, $typeIds)->select('institutions.id')));
    }

    /** @param list<int> $tenantIds */
    public static function representativeMemberships(array $tenantIds, CarbonInterface $at): QueryBuilder
    {
        $terms = Dutiable::query()->where('dutiable_type', (new User)->getMorphClass());
        self::representativeTerms($terms, $tenantIds, $at);

        return User::query()->toBase()
            ->joinSub($terms->select(['dutiable_id', 'duty_id']), 'rep_terms', 'rep_terms.dutiable_id', '=', 'users.id')
            ->join('duties', 'duties.id', '=', 'rep_terms.duty_id')
            ->join('institutions', 'institutions.id', '=', 'duties.institution_id');
    }

    public static function aggregateRepresentativeActivity(QueryBuilder $query, CarbonInterface $now): QueryBuilder
    {
        return $query
            ->selectRaw('COUNT(DISTINCT users.id) as total')
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.last_action >= ? THEN users.id END) as active_today', [$now->copy()->startOfDay()])
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.last_action >= ? THEN users.id END) as active_last_7_days', [$now->copy()->subDays(7)])
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.last_action >= ? THEN users.id END) as active_last_30_days', [$now->copy()->subDays(30)])
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.last_action IS NULL THEN users.id END) as never_logged_in');
    }

    /**
     * Cancelled tasks are left out: nobody was asked to finish them, so they are neither done nor missed.
     *
     * @return Builder<Task>
     */
    public static function tasks(?array $tenantIds = null, array $typeIds = [], ?CarbonInterface $at = null): Builder
    {
        $ids = self::institutions($tenantIds, $typeIds)->select('institutions.id');

        return Task::query()
            ->when(
                $at === null,
                fn (Builder $query) => $query->whereNull('tasks.cancelled_at'),
                fn (Builder $query) => $query->where(fn (Builder $q) => $q->whereNull('tasks.cancelled_at')->orWhere('tasks.cancelled_at', '>', $at)),
            )
            ->whereHasMorph('taskable', [Institution::class, Meeting::class], function ($query, string $type) use ($ids): void {
                if ($type === Institution::class) {
                    $query->whereIn('institutions.id', $ids);
                } else {
                    $query->whereHas('institutions', fn ($institutions) => $institutions->whereIn('institutions.id', $ids));
                }
            });
    }
}
