<?php

namespace App\Http\Requests;

use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Enums\VoteValue;
use App\Http\Requests\Concerns\NormalizesTranslatableInput;
use App\Models\Pivots\AgendaItem;
use App\Rules\TranslatableField;
use App\Support\AgendaTemplates\AgendaTemplateDefinition;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpdateAgendaItemRequest extends FormRequest
{
    use NormalizesTranslatableInput;

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->normalizeTranslatable(
            'title',
            'public_title',
            'description',
            'student_position',
            'votes.*.title',
            'votes.*.note',
        );
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('agendaItem');
        $changesTemplate = $this->has('template');
        $allowedTemplates = $changesTemplate ? ($item->meeting?->agendaTemplates() ?? []) : [];
        if ($item->template !== null) {
            $allowedTemplates[] = $item->template;
        }

        $requestedTemplate = $this->input('template');
        $template = $changesTemplate
            ? (is_string($requestedTemplate) ? AgendaItemTemplate::tryFrom($requestedTemplate) : null)
            : $item->template;
        $definition = in_array($template, $allowedTemplates, true) ? $template?->definition() : null;

        $rules = [
            'template' => ['bail', 'nullable', 'string', Rule::in(array_column($allowedTemplates, 'value'))],
            // Set by the list, whose rows may be older than a colleague's choice of template.
            'only_plain' => 'sometimes|boolean',
            // Lithuanian is the source language; English stays optional.
            // A save may carry only the English text; the stored Lithuanian one then stays.
            ...($this->sendsOnlyEnglishTitle() ? ['title' => 'array:en'] : [
                'title' => ['sometimes', 'array', new TranslatableField(['lt'])],
                'title.lt' => 'required_with:title|string',
            ]),
            'title.en' => 'nullable|string',
            'is_private' => 'sometimes|boolean',
            'public_title' => 'nullable|array:lt,en',
            'public_title.lt' => 'nullable|string|max:200',
            'public_title.en' => 'nullable|string|max:200',
            'description' => 'nullable|array',
            'description.lt' => 'nullable|string',
            'description.en' => 'nullable|string',
            'order' => 'sometimes|integer|min:1',
            'brought_by_students' => 'nullable|boolean',
            'type' => ['nullable', Rule::enum(AgendaItemType::class)->only($definition?->types() ?? AgendaItemType::cases())],
            'student_position' => 'nullable|array',
            'student_position.lt' => 'nullable|string|max:5000',
            'student_position.en' => 'nullable|string|max:5000',
            // The timetable slot for this item. `start_time` has existed since the table was
            // created but nothing ever wrote to it; `end_time` was added alongside the editor.
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            // Votes validation
            'votes' => 'nullable|array',
            // The votes the editor had loaded, so a colleague's newer one is not taken for removed.
            'known_vote_ids' => 'sometimes|array',
            'known_vote_ids.*' => 'string',
            'votes.*.id' => 'nullable|string',
            'votes.*.is_main' => 'nullable|boolean',
            'votes.*.is_consensus' => 'nullable|boolean',
            'votes.*.title' => 'nullable|array',
            'votes.*.title.lt' => 'nullable|string|max:200',
            'votes.*.title.en' => 'nullable|string|max:200',
            'votes.*.student_vote' => ['nullable', new Enum(VoteValue::class)],
            'votes.*.decision' => ['nullable', new Enum(VoteValue::class)],
            'votes.*.student_benefit' => ['nullable', new Enum(VoteValue::class)],
            'votes.*.note' => 'nullable|array',
            'votes.*.note.lt' => 'nullable|string|max:2000',
            'votes.*.note.en' => 'nullable|string|max:2000',
            'votes.*.order' => 'nullable|integer|min:0',
        ];

        foreach ($this->ignoredTemplateFields($definition) as $ignored) {
            $rules[$ignored] = 'exclude';

            foreach (['lt', 'en'] as $locale) {
                unset($rules["{$ignored}.{$locale}"]);
            }
        }

        return $rules + $this->templateDataRules($item, $template, $definition);
    }

    private function sendsOnlyEnglishTitle(): bool
    {
        return is_array($this->input('title')) && array_keys($this->input('title')) === ['en'];
    }

    /**
     * A save may carry one of the two times, so the pair is checked as it will be stored.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->hasAny(['start_time', 'end_time']) || $validator->errors()->hasAny(['start_time', 'end_time'])) {
                return;
            }

            $item = $this->route('agendaItem');
            $time = fn (string $field): string => substr((string) ($this->has($field) ? $this->input($field) : $item->{$field}), 0, 5);
            [$start, $end] = [$time('start_time'), $time('end_time')];

            if ($start !== '' && $end !== '' && $end <= $start) {
                $validator->errors()->add('end_time', trans('forms.validation.agenda_item.end_time_after'));
            }
        }];
    }

    /** @return array<string, mixed> */
    private function templateDataRules(AgendaItem $item, ?AgendaItemTemplate $template, ?AgendaTemplateDefinition $definition): array
    {
        if ($definition === null || ! $this->has('template_data')) {
            return [];
        }

        $sent = $this->input('template_data');

        return $template === $item->template && is_array($sent)
            ? $definition->partialRules($sent, $item->template_data ?? [])
            : $definition->optionalRules();
    }

    /** @return list<string> */
    public function ignoredTemplateFields(?AgendaTemplateDefinition $definition): array
    {
        if ($definition === null) {
            return $this->has('template_data')
                ? ['template_data', 'title', 'public_title', 'is_private']
                : ['template_data'];
        }

        return [
            'title',
            ...$definition->replacesStandardFields(),
            ...array_keys($definition->fixedValues()),
            ...($definition->alwaysPrivate() ? ['is_private', 'public_title'] : []),
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    #[\Override]
    public function messages()
    {
        return [
            'title.lt.string' => trans('forms.validation.agenda_item.title_string'),
            'title.en.string' => trans('forms.validation.agenda_item.title_string'),
            'title.lt.max' => trans('forms.validation.agenda_item.title_max'),
            'title.en.max' => trans('forms.validation.agenda_item.title_max'),
            'description.lt.string' => trans('forms.validation.agenda_item.description_string'),
            'description.en.string' => trans('forms.validation.agenda_item.description_string'),
            'order.integer' => trans('forms.validation.agenda_item.order_integer'),
            'order.min' => trans('forms.validation.agenda_item.order_min'),
            'type.enum' => trans('forms.validation.agenda_item.type_enum'),
            'student_position.lt.max' => trans('forms.validation.agenda_item.student_position_max'),
            'student_position.en.max' => trans('forms.validation.agenda_item.student_position_max'),
        ];
    }
}
