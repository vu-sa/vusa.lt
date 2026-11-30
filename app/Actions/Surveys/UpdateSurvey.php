<?php

namespace App\Actions\Surveys;

use App\Models\Survey;
use App\Models\SurveyQuestionTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdateSurvey
{
    /** @param array<string, mixed> $attributes */
    public function execute(Survey $survey, User $actor, array $attributes): void
    {
        DB::transaction(function () use ($survey, $actor, $attributes): void {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($actor)->authorize('update', $locked);

            $tenantId = (int) $attributes['tenant_id'];
            if ($tenantId !== $locked->tenant_id) {
                $templateIds = $locked->questions()->whereNotNull('survey_question_template_id')
                    ->distinct()->pluck('survey_question_template_id');

                $available = SurveyQuestionTemplate::query()->availableTo($tenantId)
                    ->whereKey($templateIds)->sharedLock()->pluck('id');

                if ($templateIds->diff($available)->isNotEmpty()) {
                    throw ValidationException::withMessages(['tenant_id' => __('surveys.validation.move_template_unavailable')]);
                }
            }

            $locked->update($attributes);
        });
    }
}
