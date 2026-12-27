<?php

namespace App\Services;

use App\Enums\TenantType;
use App\Models\Institution;
use App\Models\Tenant;
use App\Models\User;

class TenantPresenter
{
    /**
     * @return list<array{id: int, fullname: string, shortname: string, alias: string, type: TenantType|null, created_at: string|null, updated_at: string|null, primary_institution: array{id: string, name: string, is_active: bool, tenant: array{id: int, shortname: string}|null}|null, can_view_primary_institution: bool, can: array{update: bool, delete: bool}}>
     */
    public static function rows(User $actor): array
    {
        $tenants = Tenant::query()->orderBy('fullname')
            ->with(['primary_institution:id,name,tenant_id,archived_at,is_public', 'primary_institution.tenant:id,shortname', 'primary_institution.tenants:id'])
            ->get(['id', 'fullname', 'shortname', 'alias', 'type', 'primary_institution_id', 'created_at', 'updated_at']);

        $openableInstitutions = $tenants->pluck('primary_institution')->filter()->unique('id')
            ->filter(fn (Institution $institution): bool => $actor->can('viewSummary', $institution))->keyBy('id');

        $rows = [];
        foreach ($tenants as $tenant) {
            $rows[] = [
                'id' => $tenant->id,
                'fullname' => $tenant->fullname,
                'shortname' => $tenant->shortname,
                'alias' => $tenant->alias,
                'type' => $tenant->type,
                'created_at' => $tenant->created_at?->toJSON(),
                'updated_at' => $tenant->updated_at?->toJSON(),
                'primary_institution' => self::primaryInstitution($tenant),
                'can_view_primary_institution' => $openableInstitutions->has($tenant->primary_institution_id),
                'can' => ['update' => $actor->can('update', $tenant), 'delete' => $actor->can('delete', $tenant)],
            ];
        }

        return $rows;
    }

    /**
     * @return array{id: int, fullname: string, shortname: string, alias: string, type: TenantType|null, shortname_vu: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null, primary_institution_id: string|null, primary_institution: array{id: string, name: string, is_active: bool, tenant: array{id: int, shortname: string}|null}|null}
     */
    public static function forEdit(Tenant $tenant): array
    {
        return [
            'id' => $tenant->id,
            'fullname' => $tenant->fullname,
            'shortname' => $tenant->shortname,
            'alias' => $tenant->alias,
            'type' => $tenant->type,
            'shortname_vu' => $tenant->shortname_vu,
            'goals_enabled' => (bool) $tenant->goals_enabled,
            'created_at' => $tenant->created_at?->toJSON(),
            'updated_at' => $tenant->updated_at?->toJSON(),
            'primary_institution_id' => $tenant->primary_institution_id,
            'primary_institution' => self::primaryInstitution($tenant),
        ];
    }

    /** @return array{id: string, name: string, is_active: bool, tenant: array{id: int, shortname: string}|null}|null */
    private static function primaryInstitution(Tenant $tenant): ?array
    {
        $institution = $tenant->primary_institution;
        if ($institution === null) {
            return null;
        }

        return [
            'id' => $institution->id,
            'name' => (string) $institution->name,
            'is_active' => ! $institution->isArchived(),
            'is_archived' => $institution->isArchived(),
            'archived_at' => $institution->archived_at?->toJSON(),
            'is_public' => $institution->is_public,
            'tenant' => $institution->tenant === null ? null : [
                'id' => $institution->tenant->id,
                'shortname' => $institution->tenant->shortname,
            ],
        ];
    }
}
