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

    /** Whoever may write a survey in the padalinys may read what they would copy into it. */
    public function useInSurvey(User $user, SurveyTemplate $template): bool
    {
        return $this->view($user, $template) || ($template->is_active && array_any(
            ['surveys.create.padalinys', 'surveys.update.padalinys'],
            fn (string $permission): bool => $template->tenant_id === null
                ? $this->authorizer->allows($user, $permission)
                : $this->authorizer->tenants($user, $permission)->contains('id', $template->tenant_id),
        ));
    }
}
