<?php

namespace App\Actions\Tenants;

use App\Actions\Institutions\CreateInstitution;
use App\Enums\TenantType;
use App\Models\InstitutionType;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTenant
{
    public function __construct(private readonly CreateInstitution $createInstitution) {}

    /**
     * @param  array<string, mixed>  $data  StoreTenantRequest::validated() without `create_institution`
     */
    public function execute(array $data, bool $withInstitution, User $actor): Tenant
    {
        return DB::transaction(function () use ($data, $withInstitution, $actor): Tenant {
            $tenant = new Tenant;
            $tenant->fill($data)->save();

            if ($withInstitution) {
                // The public contacts page finds the unit's institution by their shared alias.
                $institution = $this->createInstitution->execute([
                    'name' => ['lt' => $tenant->fullname],
                    'short_name' => ['lt' => $tenant->shortname],
                    'alias' => $tenant->alias,
                    'tenant_id' => $tenant->id,
                    'types' => InstitutionType::query()->where('slug', self::institutionTypeSlug($tenant->type))->pluck('id')->all(),
                ], $actor);

                $tenant->update(['primary_institution_id' => $institution->id]);
            }

            return $tenant;
        });
    }

    private static function institutionTypeSlug(?TenantType $type): string
    {
        return match ($type) {
            TenantType::Pkp => 'pkp',
            TenantType::Pagrindinis => 'vu-sa-darinys',
            default => 'padaliniai',
        };
    }
}
