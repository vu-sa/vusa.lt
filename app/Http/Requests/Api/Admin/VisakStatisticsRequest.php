<?php

namespace App\Http\Requests\Api\Admin;

use App\Actions\Visak\GetTenantMeetingStatistics;
use App\Http\Requests\Visak\TenantStatisticsRequest;
use App\Settings\AtstovavimasSettings;
use Illuminate\Validation\Rule;

class VisakStatisticsRequest extends TenantStatisticsRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'tenant_ids' => ['sometimes', 'required', 'array', 'list', 'max:100'],
            'tenant_ids.*' => ['required', 'integer', 'distinct'],
            'type_ids' => ['sometimes', 'required', 'array', 'list', 'max:100'],
            'type_ids.*' => ['required', 'integer', 'distinct', Rule::in(array_keys(GetTenantMeetingStatistics::typeColumns()))],
        ];
    }

    /** @return list<int> */
    public function authorizedTenantIds(AtstovavimasSettings $settings): array
    {
        $visible = $settings->getVisibleTenantIds($this->user());
        $requested = array_map(intval(...), $this->validated('tenant_ids', []));
        abort_if($visible->isEmpty() || collect($requested)->diff($visible)->isNotEmpty(), 403);

        return GetTenantMeetingStatistics::selectedTenantIds($visible, $requested);
    }
}
