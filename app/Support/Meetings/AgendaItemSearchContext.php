<?php

namespace App\Support\Meetings;

use App\Models\Meeting;

class AgendaItemSearchContext
{
    /**
     * @return array{tenant_ids: list<int>, tenant_shortnames: list<string>, institution_id: string|null, institution_name_lt: mixed, institution_name_en: mixed, institution_ids: list<string>, inactive_institution_ids: list<string>, institution_type_ids: list<int>}
     */
    public static function forMeeting(Meeting $meeting): array
    {
        $tenantIds = $meeting->institutions
            ->pluck('tenant.id')
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->toArray();

        $tenantShortnames = $meeting->institutions
            ->pluck('tenant.shortname')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $institution = $meeting->institutions->first();

        return [
            // Tenant filtering (CRITICAL for scoped API keys)
            'tenant_ids' => $tenantIds,
            'tenant_shortnames' => $tenantShortnames,

            'institution_id' => $institution?->id,
            'institution_name_lt' => $institution?->getTranslation('name', 'lt'),
            'institution_name_en' => $institution?->getTranslation('name', 'en'),

            // All institutions (for .own scope filtering)
            'institution_ids' => $meeting->institutions->pluck('id')->toArray(),
            'inactive_institution_ids' => $meeting->institutions->filter(fn ($institution) => $institution->isArchived())->pluck('id')->values()->all(),

            // Compared with the public meeting types when a scoped key is made (TypesenseScopedKeyService)
            'institution_type_ids' => $meeting->institutions
                ->flatMap(fn ($institution) => $institution->types->pluck('id'))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
        ];
    }
}
