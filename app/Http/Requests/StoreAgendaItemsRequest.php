<?php

namespace App\Http\Requests;

use App\Enums\AgendaItemTemplate;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Rules\SoftDeleteRules;
use Illuminate\Foundation\Http\FormRequest;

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

    public function agendaTemplate(): ?AgendaItemTemplate
    {
        return $this->meeting?->agendaTemplate();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $definition = $this->agendaTemplate()?->definition();
        $rules = [
            'agendaItemTitles' => 'required|array',
            'agendaItemTitles.*' => 'required|string',
            'meeting_id' => ['required', 'ulid', SoftDeleteRules::existsLive('meetings')],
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

        if ($definition === null) {
            return $rules;
        }

        $templateRules = $definition->optionalRules('templateData.*');
        $templateRules['templateData.*'][] = 'required_without:agendaItemTitles.*';

        $rules['agendaItemTitles'] = 'required_without:templateData|nullable|list';
        $rules['agendaItemTitles.*'] = 'required_without:templateData.*|nullable|string';

        return $rules + ['templateData' => 'nullable|list'] + $templateRules;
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
            'agendaItemTitles.required' => trans('forms.validation.agenda_item.titles_required'),
            'agendaItemTitles.required_without' => trans('forms.validation.agenda_item.titles_required'),
            'agendaItemTitles.*.required_without' => trans('forms.validation.agenda_item.title_required'),
            'agendaItemTitles.*.required' => trans('forms.validation.agenda_item.title_required'),
        ];
    }
}
