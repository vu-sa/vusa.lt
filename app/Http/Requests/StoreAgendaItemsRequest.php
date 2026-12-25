<?php

namespace App\Http\Requests;

use App\Actions\Meetings\CreateAgendaItems;
use App\Enums\AgendaItemTemplate;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Rules\SoftDeleteRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAgendaItemsRequest extends FormRequest
{
    private ?Meeting $meeting = null;

    /**
     * Determine if the user is authorized to make this request.
     *
     * The meeting comes from request input, so it is authorized as an object, as
     * AgendaItemController::reorder() does.
     */
    public function authorize(): bool
    {
        $meetingId = $this->input('meeting_id');
        $this->meeting = is_string($meetingId) ? Meeting::query()->find($meetingId) : null;

        // Leave a missing meeting to the exists rule so it reads as a validation error.
        if ($this->meeting === null) {
            return $this->user()->can('create', AgendaItem::class);
        }

        return $this->user()->can('createFor', [AgendaItem::class, $this->meeting]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'agendaItemTitles' => 'required_without:templates|nullable|list',
            'templates' => 'nullable|list',
            'originItemIds' => 'nullable|list',
            'originItemIds.*' => 'nullable|ulid',
            'templateData' => 'nullable|list',
            'meeting_id' => ['bail', 'required', 'ulid', SoftDeleteRules::existsLive('meetings')],
            'broughtByStudentsFlags' => 'nullable|array',
            'broughtByStudentsFlags.*' => 'nullable|boolean',
            'privateFlags' => 'nullable|array',
            'privateFlags.*' => 'boolean',
            // Times recognised in a pasted timetable, parallel to the titles.
            'startTimes' => 'nullable|array',
            'startTimes.*' => 'nullable|date_format:H:i',
            'endTimes' => 'nullable|array',
            'endTimes.*' => 'nullable|date_format:H:i',
        ];

        $titles = $this->inputList('agendaItemTitles');
        $templates = $this->inputList('templates');
        $data = $this->inputList('templateData');
        $origins = $this->inputList('originItemIds');
        $allowed = $this->meeting?->agendaTemplates() ?? [];
        $allowedValues = array_column($allowed, 'value');

        foreach (array_keys($titles + $templates + $data + array_filter($origins, is_string(...))) as $index) {
            $value = $templates[$index] ?? null;
            $template = is_string($value) ? AgendaItemTemplate::tryFrom($value) : null;
            $hasOrigin = is_string($origins[$index] ?? null);
            $definition = $template !== null && ($hasOrigin || in_array($template, $allowed, true)) ? $template->definition() : null;

            $rules["agendaItemTitles.{$index}"] = $definition === null ? 'required|string' : 'nullable|string';
            $rules["templates.{$index}"] = $hasOrigin
                ? ['bail', 'required', 'string', Rule::enum(AgendaItemTemplate::class)]
                : ['bail', 'nullable', 'string', Rule::in($allowedValues)];
            $rules += ($hasOrigin ? $definition?->carriedRules("templateData.{$index}") : $definition?->optionalRules("templateData.{$index}"))
                ?? ["templateData.{$index}" => ['nullable', Rule::in([])]];
        }

        return $rules;
    }

    /** @return array<string, array{origin: string, template: string|null}> */
    public function handoffSelections(): array
    {
        $selections = [];
        foreach ($this->validated('originItemIds') ?? [] as $index => $origin) {
            if ($origin !== null) {
                $selections["originItemIds.{$index}"] = ['origin' => $origin, 'template' => $this->validated("templates.{$index}")];
            }
        }

        return $selections;
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->meeting === null) {
                    return;
                }

                $selections = $this->handoffSelections();
                if ($selections !== []) {
                    CreateAgendaItems::destinations($this->meeting->institutions()->pluck('institutions.id')->all(), $selections, $this->user());
                }
            },
        ];
    }

    /** @return list<mixed> */
    private function inputList(string $key): array
    {
        $value = $this->input($key);

        return is_array($value) && array_is_list($value) ? $value : [];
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
            'agendaItemTitles.required_without' => trans('forms.validation.agenda_item.titles_required'),
            'agendaItemTitles.*.required' => trans('forms.validation.agenda_item.title_required'),
        ];
    }
}
