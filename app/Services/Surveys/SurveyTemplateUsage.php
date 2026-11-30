<?php

namespace App\Services\Surveys;

use App\Enums\SurveyStatus;
use App\Enums\SurveyTemplateKind;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Support\Surveys\SurveyTree;
use Illuminate\Database\Eloquent\Builder;

final readonly class SurveyTemplateUsage
{
    public function __construct(private ModelAuthorizer $authorizer, private SurveyAccessService $access) {}

    public function isUsed(SurveyTemplate $template): bool
    {
        $versions = $template->versions()->select('id');
        foreach ([Survey::withTrashed(), SurveySection::query(), SurveyQuestion::query()] as $query) {
            if ($query->whereIn('survey_template_version_id', clone $versions)->exists()) {
                return true;
            }
        }

        foreach ($this->templateReferences($versions->pluck('id')->flip()->all(), withTrashed: true) as $usage) {
            return true;
        }

        return false;
    }

    /** @return array{surveys: list<array{id: string, name: string, tenant: string|null, status: SurveyStatus, version_number: int, kind: string, can_view: bool}>, hidden_count: int, templates: list<array{id: string, name: string, tenant: string|null, kind: SurveyTemplateKind, can_view: bool}>, hidden_template_count: int} */
    public function forViewer(SurveyTemplate $template, User $viewer): array
    {
        $numbers = $template->versions()->pluck('number', 'id')->all();
        $references = $this->surveyReferences($numbers);
        $surveyRows = [];
        $surveyQuery = Survey::query()->whereKey(array_keys($references))->with('tenant')->orderBy('id');
        $total = (clone $surveyQuery)->count();

        if (! $this->authorizer->allows($viewer, 'surveys.read.*')) {
            $tenants = $this->authorizer->tenants($viewer, 'surveys.read.padalinys')->modelKeys();
            $surveyQuery->where(function (Builder $visible) use ($tenants, $viewer): void {
                $visible->whereIn('surveys.tenant_id', $tenants);
                $this->access->includePendingReviews($visible, $viewer);
            });
        }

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

        $templateIds = [];
        foreach ($this->templateReferences($numbers) as $id) {
            $templateIds[$id] = true;
        }

        $templateRows = [];
        foreach (SurveyTemplate::query()->whereKey(array_keys($templateIds))->with('tenant')->orderBy('id')->get() as $source) {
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
            'hidden_template_count' => count($templateIds) - count($templateRows),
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

    /** @return iterable<string> */
    private function templateReferences(array $versions, bool $withTrashed = false): iterable
    {
        if ($versions === []) {
            return;
        }

        $templates = SurveyTemplate::query()->withTrashed($withTrashed);
        foreach ((clone $templates)->select(['id', 'draft'])->lazyById() as $template) {
            if (SurveyTree::hasOriginIn($template->draft, $versions)) {
                yield $template->id;
            }
        }

        $published = SurveyTemplateVersion::query()->whereIn('survey_template_id', $templates->select('id'));
        foreach ($published->select(['id', 'survey_template_id', 'tree'])->lazyById() as $version) {
            if (SurveyTree::hasOriginIn($version->tree, $versions)) {
                yield $version->survey_template_id;
            }
        }
    }
}
