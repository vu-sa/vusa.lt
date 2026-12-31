<?php

namespace App\Services\Surveys;

use App\Actions\Surveys\GetSurveyApprovers;
use App\Enums\ApprovalDecision;
use App\Enums\SurveyQuestionType;
use App\Enums\SurveyStatus;
use App\Models\Approval;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveySection;
use App\Models\SurveyTemplateVersion;
use App\Models\User;
use App\Support\Surveys\SurveyTree;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class SurveyPresenter
{
    /**
     * @param  LengthAwarePaginator<int, Survey>  $page
     * @return array{data: list<array{id: string, name: string, tenant_id: int, tenant: string|null, author: string|null, status: SurveyStatus, question_count: int, created_at: string|null, updated_at: string|null, deleted_at: string|null, can: array{view: bool, update: bool, delete: bool, restore: bool, forceDelete: bool}}>, meta: array{total: int, per_page: int, current_page: int, last_page: int, from: int|null, to: int|null}}
     */
    public static function index(LengthAwarePaginator $page, User $user): array
    {
        $rows = [];
        foreach ($page->items() as $survey) {
            $rows[] = [
                'id' => $survey->id,
                'name' => (string) $survey->name,
                'tenant_id' => $survey->tenant_id,
                'tenant' => $survey->tenant?->shortname,
                'author' => $survey->createdBy?->name,
                'status' => $survey->status,
                'question_count' => (int) $survey->questions_count,
                'created_at' => $survey->created_at?->toISOString(),
                'updated_at' => $survey->updated_at?->toISOString(),
                'deleted_at' => $survey->deleted_at?->toISOString(),
                'can' => [
                    'view' => ! $survey->trashed(),
                    'update' => ! $survey->trashed() && $user->can('update', $survey),
                    'delete' => ! $survey->trashed() && $user->can('delete', $survey),
                    'restore' => $survey->trashed() && $user->can('restore', $survey),
                    'forceDelete' => $survey->trashed() && $user->can('forceDelete', $survey),
                ],
            ];
        }

        return ['data' => $rows, 'meta' => self::pagination($page)];
    }

    /** @return array{total: int, per_page: int, current_page: int, last_page: int, from: int|null, to: int|null} */
    public static function pagination(LengthAwarePaginator $page): array
    {
        return [
            'total' => $page->total(),
            'per_page' => $page->perPage(),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'from' => $page->firstItem(),
            'to' => $page->lastItem(),
        ];
    }

    /**
     * @return array{
     *     id: string, tenant_id: int, tenant: array{id: int, shortname: string}|null,
     *     name: string, description: string, welcome_text: string, starts_at: string|null, ends_at: string|null, is_anonymous: bool, is_listed: bool,
     *     status: SurveyStatus, submission: int, content_revision: int, author: array{id: string, name: string, profile_photo_path: string|null}|null, created_by_id: string|null, submitted_by_id: string|null, is_editable: bool, is_published: bool, can_approve: bool,
     *     approvers: list<array{id: string, name: string, profile_photo_path: string|null}>|null,
     *     limesurvey_survey_id: int|null, limesurvey_url: string|null, sync_status: string|null, sync_error_message: string|null,
     *     response_stats: array{completed: int, incomplete: int, total: int}|null, stats_synced_at: string|null,
     *     template: array{version_id: string, template_id: string, name: string, number: int, latest_number: int, is_newer_available: bool, can_view: bool}|null,
     *     sections: list<array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: array{lt: string, en: string}, intro: array{lt: string, en: string}, order: int, next: array{type: 'next'|'section'|'end', section_id: string|null}, decides_by_question_id: string|null, branches: list<array{code: string, to: array{type: 'next'|'section'|'end', section_id: string|null}}>, questions: list<array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: string, type: SurveyQuestionType, question: array{lt: string, en: string}, help: array{lt: string, en: string}, options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool, is_required: bool, order: int, visible_if: array{match: 'all'|'any', rules: list<array{question_id: string, row: string|null, operator: string, value: string|int|float|list<string>|null}>}|null}>}>,
     *     approvals: list<array{id: string, decision: ApprovalDecision, step: int, notes: string|null, created_at: string|null, reverted_at: string|null, reverted_by_id: string|null, reversion_notes: string|null, user: array{id: string, name: string, profile_photo_path: string|null}|null}>,
     *     can: array{update: bool, delete: bool, requestApproval: bool, resync: bool, viewResults: bool}
     * }
     */
    public static function show(Survey $survey, User $user): array
    {
        $survey->loadMissing([
            'sections.templateVersion:id,survey_template_id,number',
            'sections.templateVersion.template:id,tenant_id,name,is_active,deleted_at',
            'sections.questions.templateVersion:id,survey_template_id,number',
            'sections.questions.templateVersion.template:id,tenant_id,name,is_active,deleted_at',
            'templateVersion:id,survey_template_id,number',
            'templateVersion.template.latestVersion:id,survey_template_versions.survey_template_id,number',
        ]);
        $tenant = $survey->tenant;
        $stats = $survey->response_stats;
        $canUpdate = $user->can('update', $survey);

        return [
            'id' => $survey->id,
            'tenant_id' => $survey->tenant_id,
            'tenant' => $tenant === null ? null : ['id' => $tenant->id, 'shortname' => $tenant->shortname],
            'name' => (string) $survey->name,
            'description' => (string) $survey->description,
            'welcome_text' => (string) $survey->welcome_text,
            'starts_at' => $survey->starts_at?->toISOString(),
            'ends_at' => $survey->ends_at?->toISOString(),
            'is_anonymous' => $survey->is_anonymous,
            'is_listed' => $survey->is_listed,
            'status' => $survey->status,
            'submission' => $survey->submission,
            'content_revision' => $survey->content_revision,
            'author' => $survey->createdBy === null ? null : self::person($survey->createdBy),
            'created_by_id' => $survey->created_by_id,
            'submitted_by_id' => $survey->submitted_by_id,
            'is_editable' => $survey->isEditable(),
            'is_published' => $survey->isPublished(),
            'can_approve' => $survey->canBeApprovedBy($user),
            'approvers' => self::approvers($survey, $canUpdate ? $user : null),
            'limesurvey_survey_id' => $survey->limesurvey_survey_id,
            'limesurvey_url' => $survey->limesurvey_url,
            'sync_status' => $survey->sync_status,
            'sync_error_message' => $survey->sync_error_message,
            'response_stats' => $stats === null ? null : [
                'completed' => (int) ($stats['completed'] ?? 0),
                'incomplete' => (int) ($stats['incomplete'] ?? 0),
                'total' => (int) ($stats['total'] ?? 0),
            ],
            'stats_synced_at' => $survey->stats_synced_at?->toISOString(),
            'template' => self::template($survey->templateVersion, $user),
            'sections' => $survey->sections->map(self::section(...))->values()->all(),
            'approvals' => $survey->approvals->map(self::approval(...))->values()->all(),
            'can' => [
                'update' => $canUpdate,
                'delete' => $user->can('delete', $survey),
                'requestApproval' => $canUpdate,
                'resync' => $user->can('resync', $survey),
                'viewResults' => $user->can('viewResults', $survey),
            ],
        ];
    }

    /**
     * Null once nobody decides any more. A draft lists who could decide if the viewer submitted it.
     *
     * @return list<array{id: string, name: string, profile_photo_path: string|null}>|null
     */
    private static function approvers(Survey $survey, ?User $submitter): ?array
    {
        $approvers = app(GetSurveyApprovers::class);
        $users = match ($survey->status) {
            SurveyStatus::Draft, SurveyStatus::Rejected => $approvers->ifSubmittedBy($survey, $submitter),
            SurveyStatus::PendingApproval => $approvers->execute($survey),
            default => null,
        };

        return $users?->map(self::person(...))->values()->all();
    }

    /** @return array{id: string, name: string, profile_photo_path: string|null} */
    private static function person(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'profile_photo_path' => $user->profile_photo_path];
    }

    /** @return array{id: string, tenant_id: int, content_revision: int, name: array{lt: string, en: string}, description: array{lt: string, en: string}, welcome_text: array{lt: string, en: string}, starts_at: string|null, ends_at: string|null, is_anonymous: bool, is_listed: bool, created_at: string|null, updated_at: string|null} */
    public static function edit(Survey $survey): array
    {
        return [
            'id' => $survey->id,
            'tenant_id' => $survey->tenant_id,
            'content_revision' => $survey->content_revision,
            'name' => SurveyTree::translations($survey->getTranslations('name')),
            'description' => SurveyTree::translations($survey->getTranslations('description')),
            'welcome_text' => SurveyTree::translations($survey->getTranslations('welcome_text')),
            'starts_at' => $survey->starts_at?->toDateTimeString(),
            'ends_at' => $survey->ends_at?->toDateTimeString(),
            'is_anonymous' => $survey->is_anonymous,
            'is_listed' => $survey->is_listed,
            'created_at' => $survey->created_at?->toISOString(),
            'updated_at' => $survey->updated_at?->toISOString(),
        ];
    }

    /** @return array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: array{lt: string, en: string}, intro: array{lt: string, en: string}, order: int, next: array{type: 'next'|'section'|'end', section_id: string|null}, decides_by_question_id: string|null, branches: list<array{code: string, to: array{type: 'next'|'section'|'end', section_id: string|null}}>, questions: list<array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: string, type: SurveyQuestionType, question: array{lt: string, en: string}, help: array{lt: string, en: string}, options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool, is_required: bool, order: int, visible_if: array{match: 'all'|'any', rules: list<array{question_id: string, row: string|null, operator: string, value: string|int|float|list<string>|null}>}|null}>} */
    public static function section(SurveySection $section): array
    {
        return [
            'id' => $section->id,
            'template' => self::nodeTemplate($section),
            'title' => SurveyTree::translations($section->getTranslations('title')),
            'intro' => SurveyTree::translations($section->getTranslations('intro')),
            'order' => $section->order,
            'next' => self::destination($section->next_section_id, $section->ends_survey),
            'decides_by_question_id' => $section->decides_by_question_id,
            'branches' => array_map(fn (array $branch): array => [
                'code' => $branch['code'],
                'to' => self::destination($branch['section_id'], $branch['ends']),
            ], $section->branches ?? []),
            'questions' => $section->questions->map(self::question(...))->values()->all(),
        ];
    }

    /** @return array{type: 'next'|'section'|'end', section_id: string|null} */
    private static function destination(?string $sectionId, bool $ends): array
    {
        return [
            'type' => $ends ? 'end' : ($sectionId === null ? 'next' : 'section'),
            'section_id' => $sectionId,
        ];
    }

    /** @return array{id: string, template: array{version_id: string, key: string, name: string, number: int}|null, title: string, type: SurveyQuestionType, question: array{lt: string, en: string}, help: array{lt: string, en: string}, options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool, is_required: bool, order: int, visible_if: array{match: 'all'|'any', rules: list<array{question_id: string, row: string|null, operator: string, value: string|int|float|list<string>|null}>}|null} */
    private static function question(SurveyQuestion $question): array
    {
        return [
            'id' => $question->id,
            'template' => self::nodeTemplate($question),
            'title' => $question->title,
            'type' => $question->type,
            'question' => SurveyTree::translations($question->getTranslations('question')),
            'help' => SurveyTree::translations($question->getTranslations('help')),
            'options' => self::labels($question->options),
            'rows' => self::labels($question->rows),
            'has_other' => $question->has_other,
            'number_min' => $question->number_min,
            'number_max' => $question->number_max,
            'is_integer' => $question->is_integer,
            'is_required' => $question->is_required,
            'order' => $question->order,
            'visible_if' => self::visibility($question),
        ];
    }

    /** @return array{version_id: string, template_id: string, name: string, number: int, latest_number: int, is_newer_available: bool, can_view: bool}|null */
    private static function template(?SurveyTemplateVersion $version, User $user): ?array
    {
        if ($version === null) {
            return null;
        }

        $template = $version->template;
        $latest = $template->latestVersion !== null ? $template->latestVersion->number : $version->number;

        return [
            'version_id' => $version->id,
            'template_id' => $template->id,
            'name' => $template->name,
            'number' => $version->number,
            'latest_number' => $latest,
            'is_newer_available' => $latest > $version->number && $template->is_active && ! $template->trashed(),
            'can_view' => ! $template->trashed() && $user->can('view', $template),
        ];
    }

    /** @return array{version_id: string, key: string, name: string, number: int}|null */
    private static function nodeTemplate(SurveySection|SurveyQuestion $node): ?array
    {
        $version = $node->templateVersion;

        return $version === null ? null : [
            'version_id' => $version->id,
            'key' => $node->template_key,
            'name' => $version->template->name,
            'number' => $version->number,
        ];
    }

    /** @return list<array{code: string, label: array{lt: string, en: string}}>|null */
    private static function labels(?array $items): ?array
    {
        return $items === null ? null : array_map(fn (array $item): array => [
            'code' => (string) $item['code'],
            'label' => SurveyTree::translations($item['label']),
        ], $items);
    }

    /** @return array{match: 'all'|'any', rules: list<array{question_id: string, row: string|null, operator: string, value: string|int|float|list<string>|null}>}|null */
    private static function visibility(SurveyQuestion $question): ?array
    {
        $visibility = $question->visible_if;

        return $visibility === null ? null : [
            'match' => $visibility['match'],
            'rules' => array_map(fn (array $rule): array => [
                'question_id' => $rule['question_id'],
                'row' => $rule['row'] ?? null,
                'operator' => $rule['operator'],
                'value' => $rule['value'],
            ], $visibility['rules']),
        ];
    }

    /** @return array{id: string, decision: ApprovalDecision, step: int, notes: string|null, created_at: string|null, reverted_at: string|null, reverted_by_id: string|null, reversion_notes: string|null, user: array{id: string, name: string, profile_photo_path: string|null}|null} */
    private static function approval(Approval $approval): array
    {
        $user = $approval->user;

        return [
            'id' => $approval->id,
            'decision' => $approval->decision,
            'step' => $approval->step,
            'notes' => $approval->notes,
            'created_at' => $approval->created_at?->toISOString(),
            'reverted_at' => $approval->reverted_at?->toISOString(),
            'reverted_by_id' => $approval->reverted_by_id,
            'reversion_notes' => $approval->reversion_notes,
            'user' => $user !== null ? [
                'id' => $user->id,
                'name' => $user->name,
                'profile_photo_path' => $user->profile_photo_path,
            ] : ($approval->user_name !== null ? [
                'id' => '',
                'name' => $approval->user_name,
                'profile_photo_path' => null,
            ] : null),
        ];
    }
}
