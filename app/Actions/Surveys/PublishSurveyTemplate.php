<?php

namespace App\Actions\Surveys;

use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Models\User;
use App\Support\Surveys\SurveyFlow;
use App\Support\Surveys\SurveyFlowValidation;
use App\Support\Surveys\SurveyTree;
use App\Support\Surveys\SurveyTreeModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class PublishSurveyTemplate
{
    public function execute(SurveyTemplate $template, User $actor, int $revision): SurveyTemplateVersion
    {
        return DB::transaction(function () use ($template, $actor, $revision): SurveyTemplateVersion {
            $locked = SurveyTemplate::query()->lockForUpdate()->findOrFail($template->id);
            Gate::forUser($actor)->authorize('update', $locked);

            // Only what the author saw is published, not a colleague's later save.
            if ($locked->revision !== $revision) {
                throw ValidationException::withMessages(['revision' => __('surveys.validation.template_revision')]);
            }

            $draft = SurveyTree::fromArray($locked->draft);
            $error = SurveyFlowValidation::check(new SurveyFlow(SurveyTreeModels::sections($draft)));
            if ($error !== null) {
                throw ValidationException::withMessages(['sections' => $error]);
            }

            $latest = $locked->latestVersion()->first();
            if ($latest !== null && $draft->toArray() === SurveyTree::fromArray($latest->tree)->toArray()) {
                throw ValidationException::withMessages([
                    'sections' => __('surveys.validation.template_unchanged', ['number' => $latest->number]),
                ]);
            }

            return $locked->versions()->create([
                'number' => ($latest !== null ? $latest->number : 0) + 1,
                'tree' => $draft->toArray(),
                'created_by_id' => $actor->id,
            ]);
        }, attempts: 3);
    }
}
