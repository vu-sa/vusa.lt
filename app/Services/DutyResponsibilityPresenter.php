<?php

namespace App\Services;

use App\Actions\GetTenantsForUpserts;
use App\Actions\Responsibilities\GrantableResponsibilities;
use App\Enums\ResponsibilityPurpose;
use App\Enums\ResponsibilityScope;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\ResponsibilityExemption;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Permissions\ResponsibilityPermissionGaps;
use App\Support\MorphMap;

class DutyResponsibilityPresenter
{
    /** @return array{items: list<array{id: string, role_id: string, title: string, description: string|null, purpose: ResponsibilityPurpose|null, purpose_label: string|null, source: 'duty'|'duty_type'|'institution', source_name: string|null, scope_type: ResponsibilityScope|'own_tenant'|null, scope_name: string|null, missing_permissions: list<string>, exempt: bool, can_exempt: bool}>} */
    public static function payload(Duty $duty, ?User $actor): array
    {
        $duty->loadMissing(['types', 'institution', 'roles.permissions', 'permissions']);
        $gaps = app(ResponsibilityPermissionGaps::class);

        $direct = MorphMap::alias(Duty::class);
        $grants = ResponsibilityGrant::inheritedBy($duty)
            ->orWhere(fn ($query) => $query->where('grantee_type', $direct)->where('grantee_id', $duty->id))
            ->with(['role', 'grantee', 'scope'])
            ->get();
        $exemptions = $duty->responsibilityExemptions()->pluck('role_id')->flip();
        $grantable = $actor?->can('update', $duty) ? GrantableResponsibilities::for($actor)->pluck('id')->flip() : collect();

        $inheritedByRole = $grants->where('grantee_type', '!=', $direct)->groupBy('role_id');
        $canReapply = $inheritedByRole->map(fn ($inherited, string $roleId): bool => $actor !== null
            && $exemptions->has($roleId) && $grantable->has($roleId)
            && GrantableResponsibilities::allowsInheritedScopes($actor, $duty, $inherited));

        return [
            'items' => $grants
                ->sortBy(fn (ResponsibilityGrant $grant): string => ($grant->role->purpose === null ? '1' : '0').$grant->role->displayTitle())
                ->map(function (ResponsibilityGrant $grant) use ($duty, $direct, $exemptions, $grantable, $canReapply, $gaps): array {
                    $inherited = $grant->grantee_type !== $direct;
                    $exempt = $inherited && $exemptions->has($grant->role_id);

                    return [
                        'id' => $grant->id,
                        'role_id' => $grant->role_id,
                        'title' => $grant->role->displayTitle(),
                        'description' => $grant->role->displayDescription(),
                        'purpose' => $grant->role->purpose,
                        'purpose_label' => $grant->role->purpose ? (string) __($grant->role->purpose->labelKey()) : null,
                        'source' => $grant->grantee_type,
                        'source_name' => $inherited ? self::name($grant->grantee) : null,
                        'scope_type' => $grant->coversOwnTenant() ? ResponsibilityGrant::OWN_TENANT : $grant->coverage(),
                        'scope_name' => $grant->scopePayload()['scope_name'],
                        'exempt' => $exempt,
                        'can_exempt' => $inherited && ($exempt ? $canReapply->get($grant->role_id, false) : $grantable->has($grant->role_id)),
                        'missing_permissions' => ! $exempt && $grant->role->purpose ? $gaps->missingFor($duty, $grant->role->purpose) : [],
                    ];
                })
                ->values()
                ->all(),
        ];
    }

    /**
     * What the add sheet may offer this user: only responsibilities and targets they could grant.
     *
     * @return array{responsibilities: list<array{id: string, title: string, description: string|null, purpose_label: string|null, scopes: list<ResponsibilityScope>}>, tenants: list<array{id: int, shortname: string}>, types: list<array{id: string, title: string, parent_id: string|null}>, institutions: list<array{id: string, name: string}>}
     */
    public static function options(User $user): array
    {
        $tenants = GetTenantsForUpserts::execute($user, 'duties.update.padalinys', app(ModelAuthorizer::class))
            ->map(fn ($tenant) => ['id' => (int) $tenant['id'], 'shortname' => (string) $tenant['shortname']])
            ->values();

        $types = [];

        foreach (InstitutionType::query()->get()->sortBy('title') as $type) {
            if ($user->can('update', $type)) {
                $types[] = ['id' => (string) $type->id, 'title' => (string) $type->title, 'parent_id' => $type->parent_id === null ? null : (string) $type->parent_id];
            }
        }

        return [
            'responsibilities' => GrantableResponsibilities::for($user)
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'title' => $role->displayTitle(),
                    'description' => $role->displayDescription(),
                    'purpose_label' => $role->purpose ? (string) __($role->purpose->labelKey()) : null,
                    'scopes' => $role->purpose?->allowedScopes() ?? [],
                ])
                ->sortBy('title')
                ->values()
                ->all(),
            'tenants' => $tenants->all(),
            'types' => $types,
            'institutions' => Institution::query()
                ->whereIn('tenant_id', $tenants->pluck('id'))
                ->with('tenant:id,shortname')
                ->get(['id', 'name', 'tenant_id'])
                ->map(fn (Institution $institution) => [
                    'id' => (string) $institution->id,
                    'name' => trim((string) $institution->name.' · '.__((string) $institution->tenant?->shortname), ' ·'),
                ])
                ->sortBy('name')
                ->values()
                ->all(),
        ];
    }

    /**
     * Duties the responsibility is switched off for, with what would otherwise give it to them; nothing once that is gone.
     *
     * @return list<array{duty: array{id: string, name: string}, institution: string|null, tenant: string|null, sources: list<array{source: string, name: string|null}>, can_reapply: bool}>
     */
    public static function exemptions(Role $role, User $actor): array
    {
        $exemptions = ResponsibilityExemption::query()
            ->where('role_id', $role->id)
            ->whereIn('duty_id', Duty::query()->select('id'))
            ->with(['duty.types', 'duty.institution.tenant'])
            ->get()
            ->sortBy(fn (ResponsibilityExemption $exemption): string => $exemption->duty->institution?->tenant?->shortname.$exemption->duty->institution?->name.$exemption->duty->name);
        $grantable = $exemptions->isNotEmpty() && GrantableResponsibilities::allows($actor, $role);

        $rows = [];
        foreach ($exemptions as $exemption) {
            $duty = $exemption->duty;
            $inherited = ResponsibilityGrant::inheritedBy($duty)->where('role_id', $role->id)->with(['role', 'grantee'])->get();

            $sources = [];
            foreach ($inherited as $grant) {
                $sources[] = ['source' => $grant->grantee_type, 'name' => self::name($grant->grantee)];
            }

            $tenant = $duty->institution?->tenant;
            $rows[] = [
                'duty' => ['id' => $duty->id, 'name' => (string) $duty->name],
                'institution' => $duty->institution === null ? null : (string) $duty->institution->name,
                'tenant' => $tenant === null ? null : (string) __($tenant->shortname),
                'sources' => array_values(array_unique($sources, SORT_REGULAR)),
                'can_reapply' => $grantable && $actor->can('update', $duty) && GrantableResponsibilities::allowsInheritedScopes($actor, $duty, $inherited),
            ];
        }

        return $rows;
    }

    private static function name(mixed $model): ?string
    {
        return match (true) {
            $model instanceof Tenant => (string) __($model->shortname),
            $model instanceof InstitutionType, $model instanceof DutyType => (string) $model->title,
            $model instanceof Institution => (string) $model->name,
            default => null,
        };
    }
}
