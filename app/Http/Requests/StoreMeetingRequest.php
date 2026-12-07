<?php

namespace App\Http\Requests;

use App\Enums\AgendaItemTemplate;
use App\Enums\MeetingType;
use App\Http\Requests\Concerns\NormalizesTranslatableInput;
use App\Models\Calendar;
use App\Models\Institution;
use App\Models\Meeting;
use App\Rules\SoftDeleteRules;
use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreMeetingRequest extends FormRequest
{
    use NormalizesTranslatableInput;

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->normalizeTranslatable('description');
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        if (! $this->user()->can('create', Meeting::class)) {
            return false;
        }

        // Linking an existing announcement rewrites that event, so it needs the event's
        // own permission too. A missing id is left to the `exists` rule to report.
        $calendarId = $this->input('calendar_id');
        $calendar = is_int($calendarId) || is_string($calendarId)
            ? Calendar::query()->find($calendarId)
            : null;

        return $calendar === null || $this->user()->can('update', $calendar);
    }

    public function agendaTemplate(): ?AgendaItemTemplate
    {
        return $this->selectedInstitution()?->resolvedAgendaTemplate();
    }

    private function selectedInstitution(): ?Institution
    {
        return once(function (): ?Institution {
            $id = $this->input('institution_id');

            return is_string($id) ? Institution::query()->find($id) : null;
        });
    }

    /** @return list<mixed> */
    private function institutionRules(): array
    {
        return [
            'bail',
            'required',
            'ulid',
            SoftDeleteRules::existsLive('institutions'),
            function (string $attribute, mixed $value, Closure $fail): void {
                $institution = $this->selectedInstitution();

                if ($institution === null || ! $this->user()->can('createFor', [Meeting::class, $institution])) {
                    $fail(__('validation.meeting_institution_not_own'));
                }
            },
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $institutionRules = $this->institutionRules();
        $rules = [
            'start_time' => 'required|date',
            'institution_id' => $institutionRules,
            'type' => ['nullable', new Enum(MeetingType::class)],
            'description' => 'nullable|array',
            'description.lt' => 'nullable|string|max:1000',
            'description.en' => 'nullable|string|max:1000',
            'announce_in_calendar' => 'nullable|boolean',
            // An existing announcement this meeting is being created from. Only an
            // unlinked event qualifies: a calendar event stands for at most one meeting.
            'calendar_id' => [
                'nullable',
                'integer',
                Rule::exists('calendar', 'id')->whereNull('meeting_id')->whereNull('deleted_at'),
            ],
            // Not stored: it only tells the redirect to land on the bulk agenda dialog.
            'open_bulk_agenda' => 'nullable|boolean',
            'agendaItems' => 'nullable|array',
            'agendaItems.*' => 'array',
            'agendaItems.*.title' => 'required|string|max:255',
            'agendaItems.*.description' => 'nullable|string|max:1000',
            'agendaItems.*.order' => 'required|integer|min:1',
            'agendaItems.*.brought_by_students' => 'nullable|boolean',
            'agendaItems.*.is_private' => 'sometimes|boolean',
            // Batch creation, unlike UpdateAgendaItemRequest's single-item form, has no
            // straightforward way to conditionally require `after:` only for rows that set a
            // start time — leave ordering a client-side concern here.
            'agendaItems.*.start_time' => 'nullable|date_format:H:i',
            'agendaItems.*.end_time' => 'nullable|date_format:H:i',
        ];

        if (ValidatorFactory::make(['institution_id' => $this->input('institution_id')], ['institution_id' => $institutionRules])->fails()) {
            return $rules;
        }

        $definition = $this->agendaTemplate()?->definition();
        if ($definition === null) {
            return $rules;
        }

        $rules['agendaItems.*.title'] = 'required_without:agendaItems.*.template_data|nullable|string|max:255';

        if (in_array('description', $definition->replacesStandardFields(), true)) {
            $rules['agendaItems.*.description'] = 'exclude_with:agendaItems.*.template_data|nullable|string|max:1000';
        }

        return $rules + $definition->optionalRules('agendaItems.*.template_data');
    }

    /**
     * Only VU SA's own bodies are announced in the public calendar, so neither a new
     * announcement nor one the meeting is created from may belong to an external body.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $announces = $this->boolean('announce_in_calendar');
                $fromEvent = $this->filled('calendar_id');

                if ((! $announces && ! $fromEvent) || $validator->errors()->has('institution_id')) {
                    return;
                }

                $institution = $this->selectedInstitution();

                if ($institution === null || $institution->governance_scope->isInternal()) {
                    return;
                }

                $validator->errors()->add(
                    $fromEvent ? 'institution_id' : 'announce_in_calendar',
                    __('meetings.announce.external_not_allowed'),
                );
            },
        ];
    }
}
