<?php

namespace App\Http\Requests;

class UpdateSurveyRequest extends StoreSurveyRequest
{
    protected const string TENANT_PERMISSION = 'surveys.update.padalinys';
}
