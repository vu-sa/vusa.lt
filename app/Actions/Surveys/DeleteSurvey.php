<?php

namespace App\Actions\Surveys;

use App\Models\Survey;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteSurvey
{
    public function execute(Survey $survey, User $actor, bool $permanently = false): void
    {
        DB::transaction(function () use ($survey, $actor, $permanently): void {
            $locked = Survey::query()->withTrashed($permanently)->lockForUpdate()->findOrFail($survey->id);
            Gate::forUser($actor)->authorize($permanently ? 'forceDelete' : 'delete', $locked);

            if ($permanently) {
                abort_unless($locked->trashed(), 403, __('trash.must_be_deleted_first'));
                $locked->forceDelete();

                return;
            }

            $locked->delete();
        });
    }
}
