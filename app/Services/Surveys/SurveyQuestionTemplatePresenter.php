<?php

namespace App\Services\Surveys;

use App\Enums\SurveyQuestionType;
use App\Models\SurveyQuestion;
use App\Models\SurveyQuestionTemplate;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class SurveyQuestionTemplatePresenter
{
    /**
     * @param  LengthAwarePaginator<int, SurveyQuestionTemplate>  $page
     * @return array{data: list<array{id: string, tenant_id: int|null, tenant: string|null, title: string, type: SurveyQuestionType, question: string, is_active: bool, order: int, deleted_at: string|null, can: array{update: bool, delete: bool, restore: bool, forceDelete: bool}}>, meta: array{total: int, per_page: int, current_page: int, last_page: int, from: int|null, to: int|null}}
     */
    public static function index(LengthAwarePaginator $page, User $user): array
    {
        $rows = [];
        foreach ($page as $template) {
            $rows[] = [
                'id' => $template->id,
                'tenant_id' => $template->tenant_id,
                'tenant' => $template->tenant?->shortname,
                'title' => $template->title,
                'type' => $template->type,
                'question' => (string) $template->question,
                'is_active' => $template->is_active,
                'order' => $template->order,
                'deleted_at' => $template->deleted_at?->toISOString(),
                'can' => [
                    'update' => ! $template->trashed() && $user->can('update', $template),
                    'delete' => ! $template->trashed() && $user->can('delete', $template),
                    'restore' => $template->trashed() && $user->can('restore', $template),
                    'forceDelete' => $template->trashed() && $user->can('forceDelete', $template),
                ],
            ];
        }

        return ['data' => $rows, 'meta' => SurveyPresenter::pagination($page)];
    }

    /**
     * @param  Collection<int, SurveyQuestionTemplate>  $templates
     * @return list<array{id: string, tenant_id: int|null, title: string, type: SurveyQuestionType, category: array{lt: string, en: string}, question: array{lt: string, en: string}, help: array{lt: string, en: string}, options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool, is_required: bool, order: int, is_active: bool}>
     */
    public static function choices(Collection $templates): array
    {
        return $templates->map(self::edit(...))->values()->all();
    }

    /** @return array{id: string, tenant_id: int|null, title: string, type: SurveyQuestionType, category: array{lt: string, en: string}, question: array{lt: string, en: string}, help: array{lt: string, en: string}, options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool, is_required: bool, order: int, is_active: bool} */
    public static function edit(SurveyQuestionTemplate $template): array
    {
        return [
            'id' => $template->id,
            'tenant_id' => $template->tenant_id,
            'title' => $template->title,
            'type' => $template->type,
            'category' => self::translations($template->getTranslations('category')),
            'question' => self::translations($template->getTranslations('question')),
            'help' => self::translations($template->getTranslations('help')),
            ...self::answerFields($template),
            'is_required' => $template->is_required,
            'order' => $template->order,
            'is_active' => $template->is_active,
        ];
    }

    /** @return array{lt: string, en: string} */
    public static function translations(array $translations): array
    {
        return ['lt' => (string) ($translations['lt'] ?? ''), 'en' => (string) ($translations['en'] ?? '')];
    }

    /** @return array{options: list<array{code: string, label: array{lt: string, en: string}}>|null, rows: list<array{code: string, label: array{lt: string, en: string}}>|null, has_other: bool, number_min: float|null, number_max: float|null, is_integer: bool} */
    public static function answerFields(SurveyQuestion|SurveyQuestionTemplate $question): array
    {
        return [
            'options' => self::options($question->options),
            'rows' => self::options($question->rows),
            'has_other' => $question->has_other,
            'number_min' => $question->number_min,
            'number_max' => $question->number_max,
            'is_integer' => $question->is_integer,
        ];
    }

    /** @return list<array{code: string, label: array{lt: string, en: string}}>|null */
    private static function options(?array $options): ?array
    {
        if ($options === null) {
            return null;
        }

        $rows = [];
        foreach ($options as $option) {
            $rows[] = [
                'code' => (string) $option['code'],
                'label' => self::translations($option['label']),
            ];
        }

        return $rows;
    }
}
