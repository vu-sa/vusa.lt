<?php

namespace App\Actions\Surveys;

use App\Enums\SurveyTemplateKind;
use App\Models\Survey;
use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Models\User;
use App\Support\Surveys\SurveyTree;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CreateSurveyFromTemplate
{
    public function __construct(private WriteSurveyTree $write) {}

    public function execute(User $actor, array $attributes): Survey
    {
        return DB::transaction(function () use ($actor, $attributes): Survey {
            $versionId = $attributes['survey_template_version_id'] ?? null;
            $attributes = Arr::except($attributes, ['survey_template_version_id']);
            $version = $versionId === null ? null : $this->availableVersion($versionId, (int) $attributes['tenant_id']);
            $tree = $version === null ? null : SurveyTree::fromArray($version->tree);

            // The author can override any prefilled setting, including clearing a text field.
            $survey = new Survey($attributes + ($tree !== null ? ($tree->settings ?? []) : []));
            $survey->createdBy()->associate($actor);
            $survey->templateVersion()->associate($version);
            $survey->save();

            if ($tree === null) {
                $survey->sections()->create(['title' => [
                    'lt' => trans('surveys.tabs.questions', [], 'lt'),
                    'en' => trans('surveys.tabs.questions', [], 'en'),
                ]]);
            } else {
                $sections = array_map(fn (array $section): array => [
                    ...$section,
                    'template' => ['version_id' => $versionId, 'key' => $section['key']],
                    'questions' => array_map(fn (array $question): array => [
                        ...$question, 'template' => ['version_id' => $versionId, 'key' => $question['key']],
                    ], $section['questions']),
                ], $tree->sections);
                $this->write->execute($survey, $sections, new Collection, new Collection);
            }

            return $survey;
        }, attempts: 3);
    }

    private function availableVersion(string $versionId, int $tenantId): SurveyTemplateVersion
    {
        $template = SurveyTemplate::query()->availableTo($tenantId)->where('kind', SurveyTemplateKind::Survey)
            ->where('id', SurveyTemplateVersion::query()->whereKey($versionId)->select('survey_template_id'))
            ->sharedLock()->first();

        if ($template === null) {
            throw ValidationException::withMessages(['survey_template_version_id' => __('surveys.validation.template_unavailable')]);
        }

        $latest = $template->versions()->orderByDesc('number')->sharedLock()->firstOrFail();
        if ($latest->id !== $versionId) {
            throw ValidationException::withMessages(['survey_template_version_id' => __('surveys.validation.template_stale_version')]);
        }

        return $latest;
    }
}
