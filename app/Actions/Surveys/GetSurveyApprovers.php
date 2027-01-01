<?php

namespace App\Actions\Surveys;

use App\Enums\ResponsibilityPurpose;
use App\Models\Duty;
use App\Models\Survey;
use App\Models\User;
use App\Services\ResponsibilityResolver;
use Illuminate\Support\Collection;

final readonly class GetSurveyApprovers
{
    public function __construct(private ResponsibilityResolver $responsibilities) {}

    /** @return Collection<int, User> */
    public function execute(Survey $survey): Collection
    {
        return $this->excluding($survey, [$survey->created_by_id, $survey->submitted_by_id]);
    }

    /**
     * Who could decide if the submitter submitted it now; an earlier round's submitter may be among them.
     *
     * @return Collection<int, User>
     */
    public function ifSubmittedBy(Survey $survey, ?User $submitter): Collection
    {
        return $this->excluding($survey, [$survey->created_by_id, $submitter?->id]);
    }

    /**
     * @param  list<string|null>  $userIds
     * @return Collection<int, User>
     */
    private function excluding(Survey $survey, array $userIds): Collection
    {
        $tenant = $survey->loadMissing('tenant')->tenant;

        if ($tenant === null) {
            return collect();
        }

        return $this->responsibilities
            ->dutiesForTenant(ResponsibilityPurpose::SurveyApproval, $tenant)
            ->loadMissing('current_users')
            ->flatMap(fn (Duty $duty) => $duty->current_users)
            ->whereNotIn('id', $userIds)
            ->unique('id')
            ->values();
    }
}
