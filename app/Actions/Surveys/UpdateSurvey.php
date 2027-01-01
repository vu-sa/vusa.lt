<?php

namespace App\Actions\Surveys;

use App\Models\Survey;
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

            if ($locked->content_revision !== (int) $attributes['revision']) {
                throw ValidationException::withMessages(['revision' => __('surveys.validation.survey_revision')]);
            }

            unset($attributes['revision']);
            $locked->fill($attributes);
            if ($locked->isDirty()) {
                $locked->content_revision++;
                $locked->save();
            }
        });
    }
}
