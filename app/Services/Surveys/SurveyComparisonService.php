<?php

namespace App\Services\Surveys;

use App\Models\Survey;
use App\Models\SurveyTemplateVersion;
use App\Support\Surveys\SurveyComparison;
use App\Support\Surveys\SurveyTree;

final class SurveyComparisonService
{
    public static function for(Survey $survey): SurveyComparison
    {
        $survey->loadMissing('sections.questions');
        $ids = $survey->sections
            ->flatMap(fn ($section): array => [$section->survey_template_version_id, ...$section->questions->pluck('survey_template_version_id')])
            ->push($survey->survey_template_version_id)
            ->filter()->unique()->values();

        $versions = SurveyTemplateVersion::query()->with('template:id,name,deleted_at')->whereKey($ids)->get()
            ->mapWithKeys(fn (SurveyTemplateVersion $version): array => [$version->id => [
                'tree' => SurveyTree::fromArray($version->tree),
                'name' => SurveyTree::translations($version->template->getTranslations('name')),
                'number' => $version->number,
            ]])->all();

        return new SurveyComparison(SurveyTree::fromSurvey($survey), $versions, $survey->survey_template_version_id);
    }
}
