<?php

namespace App\Http\Resources;

use App\Models\SurveyTemplate;
use App\Services\Surveys\SurveyTemplatePresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SurveyTemplate */
class SurveyTemplateResource extends JsonResource
{
    #[\Override]
    public function toArray(Request $request): array
    {
        return SurveyTemplatePresenter::row($this->resource, $request->user());
    }
}
