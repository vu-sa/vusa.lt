<?php

namespace App\Settings;

use App\Enums\SystemDutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Tenant;
use Spatie\LaravelSettings\Settings;

/**
 * Which duty type plays each {@see SystemDutyType} part on the public contact pages.
 */
class DutyTypeSettings extends Settings
{
    public ?int $coordinator_type_id = null;

    public ?int $curator_type_id = null;

    public ?int $integration_coordinator_type_id = null;

    /** Institutions of this type or its subtypes get the Valdyba tab on their padalinys's contact page. */
    public ?int $board_institution_type_id = null;

    public static function group(): string
    {
        return 'duty_types';
    }

    public function boardFor(Tenant $tenant): ?Institution
    {
        $type = $this->board_institution_type_id === null ? null : InstitutionType::query()->find($this->board_institution_type_id);

        if ($type === null) {
            return null;
        }

        return Institution::query()
            ->where('tenant_id', $tenant->id)
            ->publiclyVisible()
            ->whereHas('types', fn ($query) => $query->whereIn('institution_types.id', $type->getDescendantsAndSelf()->pluck('id')))
            ->orderBy('alias')
            ->first();
    }
}
