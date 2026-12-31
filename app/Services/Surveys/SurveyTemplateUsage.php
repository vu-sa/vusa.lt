<?php

namespace App\Services\Surveys;

use App\Enums\SurveyStatus;
use App\Enums\SurveyTemplateKind;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveyTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final readonly class SurveyTemplateUsage
{
    public function __construct(private SurveyAccessService $access) {}

    public function isUsed(SurveyTemplate $template): bool
    {
        $versions = $template->versions()->select('id');
        foreach ([Survey::withTrashed(), SurveySection::query(), SurveyQuestion::query()] as $query) {
            if ($query->whereIn('survey_template_version_id', clone $versions)->exists()) {
                return true;
            }
        }

        return $this->referencingTemplates($template)->withTrashed()->exists();
    }

    /** @return array{surveys: list<array{id: string, name: string, tenant: string|null, status: SurveyStatus, version_number: int, kind: string, can_view: bool}>, hidden_count: int, templates: list<array{id: string, name: string, tenant: string|null, kind: SurveyTemplateKind, can_view: bool}>, hidden_template_count: int} */
    public function forViewer(SurveyTemplate $template, User $viewer): array
    {
        $numbers = $template->versions()->pluck('number', 'id')->all();
        $references = $this->surveyReferences($numbers);
        $surveyRows = [];
        $surveyQuery = Survey::query()->whereKey(array_keys($references))->with('tenant')->orderBy('id');
        $total = (clone $surveyQuery)->count();
        $this->access->scopeVisible($surveyQuery, $viewer);

        foreach ($surveyQuery->get() as $survey) {
            $surveyRows[] = [
                'id' => $survey->id,
                'name' => (string) $survey->name,
                'tenant' => $survey->tenant?->shortname,
                'status' => $survey->status,
                'version_number' => $references[$survey->id]['number'],
                'kind' => $references[$survey->id]['kind'],
                'can_view' => true,
            ];
        }

        $templates = $this->referencingTemplates($template)->with('tenant')->orderBy('id')->get();
        $templateRows = [];
        foreach ($templates as $source) {
            if ($viewer->can('view', $source)) {
                $templateRows[] = [
                    'id' => $source->id,
                    'name' => (string) $source->name,
                    'tenant' => $source->tenant?->shortname,
                    'kind' => $source->kind,
                    'can_view' => true,
                ];
            }
        }

        return [
            'surveys' => $surveyRows,
            'hidden_count' => $total - count($surveyRows),
            'templates' => $templateRows,
            'hidden_template_count' => $templates->count() - count($templateRows),
        ];
    }

    private function surveyReferences(array $numbers): array
    {
        $references = [];
        foreach ([
            'survey' => [Survey::query(), 'id'],
            'section' => [SurveySection::query(), 'survey_id'],
            'question' => [SurveyQuestion::query(), 'survey_id'],
        ] as $kind => [$query, $column]) {
            $rows = $query->whereIn('survey_template_version_id', array_keys($numbers))
                ->distinct()->get([$column, 'survey_template_version_id']);

            foreach ($rows as $row) {
                $id = $row->getAttribute($column);
                $number = $numbers[$row->survey_template_version_id];
                if (! isset($references[$id]) || ($references[$id]['kind'] === $kind && $references[$id]['number'] < $number)) {
                    $references[$id] = ['kind' => $kind, 'number' => $number];
                }
            }
        }

        return $references;
    }

    /** @return Builder<SurveyTemplate> */
    private function referencingTemplates(SurveyTemplate $template): Builder
    {
        $versions = $template->versions()->select('id');
        $drafts = DB::table('survey_template_draft_origins')
            ->whereIn('origin_version_id', clone $versions)
            ->select('survey_template_id');
        $published = DB::table('survey_template_version_origins')
            ->join('survey_template_versions', 'survey_template_versions.id', '=', 'survey_template_version_origins.source_version_id')
            ->whereIn('origin_version_id', $versions)
            ->select('survey_template_versions.survey_template_id');

        return SurveyTemplate::query()->whereIn('id', $drafts->union($published));
    }
}
