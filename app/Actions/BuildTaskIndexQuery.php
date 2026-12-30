<?php

namespace App\Actions;

use App\Http\Requests\IndexTasksRequest;
use App\Models\Institution;
use App\Models\Task;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\RepStatisticsScope;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The one task listing behind both doors: `mine` (Mano → Užduotys) is what is assigned to the
 * user, `tenant` (ViSAK → Užduotys) is every task in the padaliniai they may read.
 */
final class BuildTaskIndexQuery
{
    public const string SCOPE_MINE = 'mine';

    public const string SCOPE_TENANT = 'tenant';

    /**
     * The scope with every filter applied except the requested completion status.
     *
     * @return Builder<Task>
     */
    public static function scoped(IndexTasksRequest $request, string $scope, User $user, ModelAuthorizer $authorizer): Builder
    {
        $tenantFilter = $request->filled('tenant') ? (array) $request->validated('tenant') : null;
        $query = self::base($scope, $user, $authorizer, $tenantFilter)->withListingRelations();

        if ($scope === self::SCOPE_MINE) {
            $pastTerms = $request->validated('past_terms') === '1';

            if ($pastTerms) {
                $query->fromPastTermOf($user);
            } else {
                $query->where(fn (Builder $tasks) => $tasks->whereNotNull('completed_at')
                    ->orWhere(fn (Builder $open) => $open->notFromPastTermOf($user)));
            }

            if ($request->validated('later') === '1') {
                $query->later();
            } elseif (! $pastTerms) {
                $query->where(fn (Builder $tasks) => $tasks->whereNotNull('completed_at')
                    ->orWhere(fn (Builder $open) => $open->notLater()));
            }
        }

        if ($actionTypes = $request->validated('action_type')) {
            self::ofActionTypes($query, (array) $actionTypes);
        }

        if ($types = $request->validated('taskable_type')) {
            $query->whereIn('taskable_type', (array) $types);
        }

        if ($scope === self::SCOPE_TENANT && $request->validated('assigned') === 'me') {
            $query->whereHas('users', fn (Builder $q) => $q->where('users.id', $user->id));
        }

        if ($request->boolean('overdue')) {
            self::overdue($query);
        }

        if ($request->boolean('auto')) {
            self::automatic($query);
        }

        if ($search = trim((string) $request->validated('search'))) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        return $query;
    }

    /**
     * @return Builder<Task>
     */
    public static function execute(IndexTasksRequest $request, string $scope, User $user, ModelAuthorizer $authorizer): Builder
    {
        $query = self::scoped($request, $scope, $user, $authorizer);
        $completion = $request->completion();

        match ($completion) {
            'completed' => $query->whereNotNull('completed_at'),
            'pending' => $query->whereNull('completed_at'),
            default => null,
        };

        $sort = $request->getSorting()[0] ?? null;
        if ($sort && in_array($sort['id'] ?? null, ['created_at', 'updated_at'], true)) {
            return $query->orderBy($sort['id'], ($sort['desc'] ?? false) ? 'desc' : 'asc')->orderBy('id');
        }

        if ($completion === 'completed') {
            return $query->latest('completed_at');
        }

        [$overdue, $bindings] = Task::overdueCondition(now());

        return $query
            ->orderByRaw('completed_at IS NOT NULL')
            ->orderByRaw("CASE WHEN completed_at IS NULL AND {$overdue} THEN 0 ELSE 1 END", $bindings)
            ->orderByRaw('due_date IS NULL')
            ->orderBy('due_date')
            ->latest('created_at');
    }

    /**
     * Chip counts over the scope, ignoring the chips' own filters so each count stays what its
     * chip would show.
     *
     * @return array{pending: int, overdue: int, auto: int, assigned: int, completed: int, past_terms: int, later: int}
     */
    public static function counts(string $scope, User $user, ModelAuthorizer $authorizer): array
    {
        $base = self::base($scope, $user, $authorizer);

        $pending = (clone $base)->whereNull('completed_at');
        $pastTerms = 0;
        $later = 0;
        if ($scope === self::SCOPE_MINE) {
            $pastTerms = (clone $pending)->fromPastTermOf($user)->count();
            $pending->notFromPastTermOf($user);
            $later = (clone $pending)->later()->count();
            $pending->notLater();
        }

        return [
            'pending' => (clone $pending)->count(),
            'overdue' => self::overdue(clone $pending)->count(),
            'auto' => self::automatic(clone $pending)->count(),
            'assigned' => $scope === self::SCOPE_TENANT
                ? (clone $pending)->whereHas('users', fn (Builder $q) => $q->where('users.id', $user->id))->count()
                : (clone $pending)->count(),
            'completed' => (clone $base)->whereNotNull('completed_at')->count(),
            'past_terms' => $pastTerms,
            'later' => $later,
        ];
    }

    /**
     * Every task the scope may show in the selected padaliniai.
     *
     * @param  array<int, int|string>|null  $tenantFilter
     * @return Builder<Task>
     */
    public static function base(string $scope, User $user, ModelAuthorizer $authorizer, ?array $tenantFilter = null): Builder
    {
        return $scope === self::SCOPE_TENANT
            ? self::tenantScope($user, $authorizer, $tenantFilter)
            : Task::query()->whereHas('users', fn (Builder $q) => $q->where('users.id', $user->id));
    }

    /**
     * @return Collection<int, int>
     */
    public static function readableTenantIds(User $user, ModelAuthorizer $authorizer): Collection
    {
        return $authorizer->tenants($user, 'tasks.read.padalinys')->pluck('id')->map(fn ($id) => (int) $id);
    }

    /**
     * @param  array<int, int|string>|null  $tenantFilter
     * @return Builder<Task>
     */
    private static function tenantScope(User $user, ModelAuthorizer $authorizer, ?array $tenantFilter): Builder
    {
        $tenantIds = self::readableTenantIds($user, $authorizer);
        if ($tenantFilter !== null) {
            $tenantIds = $tenantIds->intersect($tenantFilter);
        }

        $taskableTenantIds = [];
        foreach (Task::TENANT_TASKABLE_PERMISSIONS as $type => $permission) {
            $taskableTenantIds[$type] = $authorizer->scope($user, $permission)->tenantIds()->all();
        }

        return Task::query()->inTenants($tenantIds->all(), $taskableTenantIds);
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    private static function overdue(Builder $query): Builder
    {
        return $query->overdue();
    }

    /**
     * Legacy tasks without an action type are manual.
     *
     * @param  Builder<Task>  $query
     * @param  array<int, string>  $actionTypes
     */
    private static function ofActionTypes(Builder $query, array $actionTypes): void
    {
        $query->where(fn (Builder $tasks) => $tasks
            ->whereIn('action_type', $actionTypes)
            ->when(in_array(ActionType::Manual->value, $actionTypes, true), fn (Builder $manual) => $manual->orWhereNull('action_type')));
    }

    /**
     * Whether the user's default list holds an open „Pranešti apie veiklą“ for an institution the metrics count.
     */
    public static function hasOpenCountedReport(User $user, ModelAuthorizer $authorizer): bool
    {
        return self::base(self::SCOPE_MINE, $user, $authorizer)
            ->whereNull('completed_at')
            ->notFromPastTermOf($user)
            ->notLater()
            ->where('action_type', ActionType::PeriodicityGap->value)
            ->where('taskable_type', MorphMap::alias(Institution::class))
            ->whereIn('taskable_id', RepStatisticsScope::institutions()->select('institutions.id'))
            ->exists();
    }

    /**
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    private static function automatic(Builder $query): Builder
    {
        return $query->whereNotNull('action_type')->where('action_type', '!=', ActionType::Manual->value);
    }
}
