<?php

namespace App\Http\Requests;

class UpdateSurveyRequest extends StoreSurveyRequest
{
    protected const string TENANT_PERMISSION = 'surveys.update.padalinys';

    #[\Override]
    public function rules(): array
    {
        return [...parent::rules(), 'revision' => ['required', 'integer', 'min:0']];
    }

    #[\Override]
    protected function templateRules(): array
    {
        return [];
    }
}
