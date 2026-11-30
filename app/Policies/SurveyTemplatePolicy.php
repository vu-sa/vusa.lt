<?php

namespace App\Policies;

use App\Models\SurveyTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SurveyTemplatePolicy extends ModelPolicy
{
    protected ?string $pluralModelName = 'surveys';

    /** @param SurveyTemplate $model */
    #[\Override]
    public function view(User $user, Model $model): bool
    {
        return $model->tenant_id === null ? $this->viewAny($user) : parent::view($user, $model);
    }
}
