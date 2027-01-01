<?php

namespace App\Services\Surveys;

use App\Enums\SurveyQuestionType;
use App\Enums\SurveyTemplateKind;
use App\Models\SurveyTemplate;
use App\Models\SurveyTemplateVersion;
use App\Models\User;
use App\Support\Surveys\SurveyTree;
use App\Support\Surveys\SurveyTreeModels;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class SurveyTemplatePresenter
{
    /**
     * @param  LengthAwarePaginator<int, SurveyTemplate>  $page
     * @return array{data: list<array{id: string, name: string, category: string|null, kind: SurveyTemplateKind, tenant_id: int|null, tenant: string|null, is_active: bool, latest_version_number: int|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, can: array{view: bool, update: bool, delete: bool, restore: bool, forceDelete: bool}}>, meta: array{total: int, per_page: int, current_page: int, last_page: int, from: int|null, to: int|null}}
     */
    public static function index(LengthAwarePaginator $page, User $user): array
    {
        $rows = [];
        foreach ($page->items() as $template) {
            $rows[] = self::row($template, $user);
        }

        return ['data' => $rows, 'meta' => SurveyPresenter::pagination($page)];
    }

    /** @return array{id: string, name: string, category: string|null, kind: SurveyTemplateKind, tenant_id: int|null, tenant: string|null, is_active: bool, latest_version_number: int|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, can: array{view: bool, update: bool, delete: bool, restore: bool, forceDelete: bool}} */
    public static function row(SurveyTemplate $template, User $user): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'category' => $template->category ?: null,
            'kind' => $template->kind,
            'tenant_id' => $template->tenant_id,
            'tenant' => $template->tenant?->shortname,
            'is_active' => $template->is_active,
            'latest_version_number' => $template->latestVersion?->number,
            'created_at' => $template->created_at?->toISOString(),
            'updated_at' => $template->updated_at?->toISOString(),
            'deleted_at' => $template->deleted_at?->toISOString(),
            'can' => self::permissions($template, $user),
        ];
    }

    /** @return array{view: bool, update: bool, delete: bool, restore: bool, forceDelete: bool} */
    public static function permissions(SurveyTemplate $template, User $user): array
    {
        $active = ! $template->trashed();

        return [
            'view' => $active && $user->can('view', $template),
            'update' => $active && $user->can('update', $template),
            'delete' => $active && $user->can('delete', $template),
            'restore' => ! $active && $user->can('restore', $template),
            'forceDelete' => ! $active && $user->can('forceDelete', $template),
        ];
    }

    /** @return array{id: string, kind: SurveyTemplateKind, name: array{lt: string, en: string}, category: array{lt: string, en: string}|null, tenant_id: int|null, tenant: array{id: int, shortname: string}|null, is_active: bool, created_at: string|null, author: string|null, updated_at: string|null} */
    public static function meta(SurveyTemplate $template): array
    {
        $category = $template->getTranslations('category');

        return [
            'id' => $template->id,
            'kind' => $template->kind,
            'name' => SurveyTree::translations($template->getTranslations('name')),
            'category' => $category === [] ? null : SurveyTree::translations($category),
            'tenant_id' => $template->tenant_id,
            'tenant' => $template->tenant === null ? null : ['id' => $template->tenant->id, 'shortname' => $template->tenant->shortname],
            'is_active' => $template->is_active,
            'created_at' => $template->created_at?->toISOString(),
            'author' => $template->createdBy?->name,
            'updated_at' => $template->updated_at?->toISOString(),
        ];
    }

    /** Whether the draft holds something the latest version does not. */
    public static function isDirty(SurveyTemplate $template): bool
    {
        $draft = SurveyTree::fromArray($template->draft);
        $latest = $template->latestVersion;

        return $latest === null
            ? $draft->sections !== []
            : $draft->toArray() !== SurveyTree::fromArray($latest->tree)->toArray();
    }

    /** @return array{id: string, number: int, created_at: string|null, author: string|null} */
    public static function versionSummary(SurveyTemplateVersion $version): array
    {
        return [
            'id' => $version->id,
            'number' => $version->number,
            'created_at' => $version->created_at?->toISOString(),
            'author' => $version->createdBy?->name,
        ];
    }

    /** @return list<array{id: string, number: int, created_at: string|null, author: string|null}> */
    public static function versions(SurveyTemplate $template): array
    {
        return $template->versions()->select(['id', 'number', 'created_at', 'created_by_id'])
            ->with('createdBy:id,name')->orderByDesc('number')->get()->map(self::versionSummary(...))->all();
    }

    /** @return array{settings: array{description: array{lt: string, en: string}, welcome_text: array{lt: string, en: string}, is_anonymous: bool}|null, sections: list<array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: array{lt: string, en: string}, intro: array{lt: string, en: string}, order: int, next: array{type: 'next'|'section'|'end', section_id: string|null}, decides_by_question_id: string|null, branches: list<array{code: string, to: array{type: 'next'|'section'|'end', section_id: string|null}}>, questions: list<array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: string, type: SurveyQuestionType, question: array{lt: string, en: string}, help: array{lt: string, en: string}, options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool, is_required: bool, order: int, visible_if: array{match: 'all'|'any', rules: list<array{question_id: string, row: string|null, operator: string, value: string|int|float|list<string>|null}>}|null}>}>} */
    public static function draft(SurveyTree $draft): array
    {
        $nodes = array_merge($draft->sections, ...array_column($draft->sections, 'questions'));
        $versionIds = array_unique(array_column(array_filter(array_column($nodes, 'origin')), 'version_id'));
        $versions = SurveyTemplateVersion::query()->whereKey($versionIds)
            ->select(['id', 'number', 'survey_template_id'])->with('template')->get()->keyBy('id');
        $sections = SurveyTreeModels::sections($draft);

        foreach ($sections as $index => $section) {
            $source = $draft->sections[$index];
            $section->template_key = $source['origin']['key'] ?? null;
            $section->setRelation('templateVersion', $versions->get($source['origin']['version_id'] ?? ''));

            foreach ($section->questions as $position => $question) {
                $origin = $source['questions'][$position]['origin'];
                $question->template_key = $origin['key'] ?? null;
                $question->setRelation('templateVersion', $versions->get($origin['version_id'] ?? ''));
            }
        }

        return [
            'settings' => $draft->settings,
            'sections' => array_values($sections->map(SurveyPresenter::section(...))->all()),
        ];
    }
}
