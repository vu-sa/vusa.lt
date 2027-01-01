<?php

namespace App\Policies;

use App\Models\Survey;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\Surveys\SurveyAccessService;
use Illuminate\Database\Eloquent\Model;

class SurveyPolicy extends ModelPolicy
{
    public function __construct(
        ModelAuthorizer $authorizer,
        private readonly SurveyAccessService $access,
    ) {
        parent::__construct($authorizer);
    }

    #[\Override]
    public function viewAny(User $user): bool
    {
        return parent::viewAny($user) || $this->access->canReviewAny($user);
    }

    /** @param Survey $model */
    #[\Override]
    public function view(User $user, Model $model): bool
    {
        return parent::view($user, $model) || $this->access->canReview($user, $model);
    }

    /** @param Survey $model */
    #[\Override]
    public function update(User $user, Model $model): bool
    {
        return $model->isEditable() && parent::update($user, $model);
    }

    /** @param Survey $model */
    #[\Override]
    public function delete(User $user, Model $model): bool
    {
        return $model->isDeletable() && parent::delete($user, $model);
    }

    /** @param Survey $model */
    #[\Override]
    public function forceDelete(User $user, Model $model): bool
    {
        return $model->isDeletable() && parent::forceDelete($user, $model);
    }

    public function requestApproval(User $user, Survey $survey): bool
    {
        return $this->update($user, $survey);
    }

    /** Whoever may edit the padalinys' surveys, and the author while they can still see the survey. */
    public function viewResults(User $user, Survey $survey): bool
    {
        return $survey->isPublished()
            && (parent::update($user, $survey) || ($survey->created_by_id === $user->id && parent::view($user, $survey)));
    }

    public function resync(User $user, Survey $survey): bool
    {
        return $survey->canResync() && parent::update($user, $survey);
    }
}
