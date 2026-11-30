<?php

namespace App\Actions\Surveys;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateSurvey
{
    /** @param array<string, mixed> $attributes */
    public function execute(Survey $survey, User $actor, array $attributes): void
    {
        DB::transaction(function () use ($survey, $actor, $attributes): void {
            $locked = Survey::query()->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($actor)->authorize('update', $locked);

            $locked->update($attributes);
        });
    }
}
