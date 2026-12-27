<?php

namespace App\Actions\Responsibilities;

use App\Enums\ResponsibilityScope;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\User;
use App\Services\ModelAuthorizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Responsibilities a user may grant or take away: all of them for whoever manages responsibilities,
 * otherwise only those they hold themselves, so nobody hands out access they do not have.
 */
class GrantableResponsibilities
{
    /**
     * @return Collection<int, Role>
     */
    public static function for(User $user): Collection
    {
        return self::query($user)->orderBy('name')->get();
    }

    public static function allows(User $user, Role $role): bool
    {
        return self::query($user)->whereKey($role->getKey())->exists();
    }

    public static function allowsScope(User $user, ResponsibilityScope $scope, string $targetId): bool
    {
        if ($scope === ResponsibilityScope::InstitutionType) {
            $type = InstitutionType::query()->find($targetId);

            return $type !== null && $user->can('update', $type);
        }

        $tenantId = $scope === ResponsibilityScope::Tenant
            ? $targetId
            : Institution::query()->find($targetId)?->tenant_id;

        return $tenantId !== null && app(ModelAuthorizer::class)->tenants($user, 'duties.update.padalinys')
            ->contains(fn ($tenant): bool => (string) $tenant->id === (string) $tenantId);
    }

    /** @param iterable<ResponsibilityGrant> $grants */
    public static function allowsInheritedScopes(User $user, Duty $duty, iterable $grants): bool
    {
        foreach ($grants as $grant) {
            $scope = ResponsibilityScope::tryFrom($grant->scope_type ?? '');
            if ($scope === null && $grant->scope_type === null && $grant->role->purpose?->isScoped() !== true) {
                continue;
            }

            $targetId = $grant->coversOwnTenant() ? $duty->institution?->tenant_id : $grant->scope_id;
            if ($scope === null || $targetId === null
                || ! in_array($scope, $grant->role->purpose?->allowedScopes() ?? [], true)
                || ! self::allowsScope($user, $scope, (string) $targetId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return Builder<Role>
     */
    private static function query(User $user): Builder
    {
        $query = Role::query()->exceptSuperAdmin();

        if ($user->isSuperAdmin() || app(ModelAuthorizer::class)->allows($user, 'roles.update.*')) {
            return $query;
        }

        $dutyIds = $user->current_duties()->pluck('duties.id');

        return $query->where(fn (Builder $held) => $held
            ->whereHas('duties', fn (Builder $duties) => $duties->whereIn('duties.id', $dutyIds))
            ->orWhereHas('users', fn (Builder $users) => $users->whereKey($user->getKey())));
    }
}
