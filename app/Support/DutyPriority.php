<?php

namespace App\Support;

use App\Actions\GenerateInstitutionAlias;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Services\SystemDutyTypes;
use Illuminate\Support\Collection;

/**
 * Which of a person's duties names them best: running VU SA or a padalinys beats a seat in a body,
 * and a curator duty comes last. Public search orders institutions by `InstitutionPriority` instead.
 */
final class DutyPriority
{
    /** Relations `of()` reads. */
    public const array RELATIONS = ['types:id', 'institution.tenant', 'institution.types'];

    public static function of(Duty $duty): int
    {
        $institution = $duty->institution;
        $curatorIds = app(SystemDutyTypes::class)->curatorIds();

        if ($duty->types->contains(fn ($type): bool => in_array((int) $type->getKey(), $curatorIds, true))) {
            return -1;
        }

        if ($institution === null) {
            return 0;
        }

        $tenant = $institution->tenant;
        $isPrimary = $tenant !== null && (string) $tenant->primary_institution_id === (string) $institution->id;

        return match (true) {
            $isPrimary && $tenant->type === TenantType::Pagrindinis => 5,
            $institution->alias === GenerateInstitutionAlias::CENTRAL_OFFICE_ALIAS => 4,
            $isPrimary && $tenant->type === TenantType::Padalinys => 3,
            $isPrimary && $tenant->type === TenantType::Pkp => 2,
            $tenant?->type === TenantType::Pagrindinis && $institution->types->contains('slug', config('vusa.featured_institution_type')) => 1,
            default => 0,
        };
    }

    /**
     * Most prominent first; ties keep the newest term first.
     *
     * @param  Collection<int, Duty>  $duties  with their term pivots
     * @return Collection<int, Duty>
     */
    public static function sort(Collection $duties): Collection
    {
        return $duties->sortBy(fn (Duty $duty): array => [
            -self::of($duty),
            -($duty->pivot?->start_date?->getTimestamp() ?? 0),
        ])->values();
    }
}
