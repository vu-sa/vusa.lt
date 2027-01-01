<?php

namespace App\Http\Requests;

class UpdateSurveyTemplateRequest extends StoreSurveyTemplateRequest
{
    protected const string TENANT_PERMISSION = 'surveys.update.padalinys';

    protected const string GLOBAL_PERMISSION = 'surveys.update.*';

    #[\Override]
    protected function kindRules(): array
    {
        return ['missing'];
    }
}
