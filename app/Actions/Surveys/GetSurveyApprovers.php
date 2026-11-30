<?php

namespace App\Actions\Surveys;

use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\Survey;
use App\Models\User;
use App\Services\ResponsibilityResolver;
use Illuminate\Support\Collection;

class GetSurveyApprovers
{
    /** @return Collection<int, User> */
    public static function execute(Survey $survey): Collection
    {
        $tenant = $survey->loadMissing('tenant')->tenant;

        if ($tenant === null) {
            return collect();
        }

        return app(ResponsibilityResolver::class)
            ->dutiesForTenant(ResponsibilityPurpose::SurveyApproval, $tenant)
            ->loadMissing('current_users')
            ->flatMap(fn (Duty $duty) => $duty->current_users)
            ->whereNotIn('id', [$survey->created_by_id, $survey->submitted_by_id])
            ->unique('id')
            ->values();
    }
}
