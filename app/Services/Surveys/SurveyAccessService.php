<?php

namespace App\Services\Surveys;

use App\Enums\ResponsibilityPurpose;
use App\Enums\SurveyStatus;
use App\Models\Survey;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\ResponsibilityResolver;
use Illuminate\Database\Eloquent\Builder;

final readonly class SurveyAccessService
{
    public function __construct(
        private ModelAuthorizer $authorizer,
        private ResponsibilityResolver $responsibilities,
    ) {}

    public function canReview(User $user, Survey $survey): bool
    {
        return $survey->canBeApprovedBy($user);
    }

    public function canReviewAny(User $user): bool
    {
        return $this->responsibilities->tenantIdsFor(
            $user,
            ResponsibilityPurpose::SurveyApproval,
            requireLiveInstitution: true,
        )->isNotEmpty();
    }

    /** @param Builder<Survey> $query */
    public function scopeVisible(Builder $query, User $user): void
    {
        if ($this->authorizer->allows($user, 'surveys.read.*')) {
            return;
        }

        $tenants = $this->authorizer->tenants($user, 'surveys.read.padalinys')->modelKeys();
        $query->where(function (Builder $visible) use ($tenants, $user): void {
            $visible->whereIn('surveys.tenant_id', $tenants);
            $this->includePendingReviews($visible, $user);
        });
    }

    /** @param Builder<Survey> $query */
    public function includePendingReviews(Builder $query, User $user): void
    {
        $tenantIds = $this->responsibilities->tenantIdsFor(
            $user,
            ResponsibilityPurpose::SurveyApproval,
            requireLiveInstitution: true,
        );

        if ($tenantIds->isEmpty()) {
            return;
        }

        $query->orWhere(fn (Builder $reviews) => $reviews
            ->whereIn('surveys.tenant_id', $tenantIds)
            ->where('surveys.status', SurveyStatus::PendingApproval)
            ->where(fn (Builder $authors) => $authors->whereNull('surveys.created_by_id')->orWhere('surveys.created_by_id', '!=', $user->id))
            ->where(fn (Builder $submitters) => $submitters->whereNull('surveys.submitted_by_id')->orWhere('surveys.submitted_by_id', '!=', $user->id)));
    }
}
