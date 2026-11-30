<?php

namespace App\Http\Requests;

class UpdateSurveyQuestionTemplateRequest extends StoreSurveyQuestionTemplateRequest
{
    protected const string TENANT_PERMISSION = 'surveys.update.padalinys';

    protected const string GLOBAL_PERMISSION = 'surveys.update.*';
}
