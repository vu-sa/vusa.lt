<?php

namespace App\Http\Requests;

use App\Actions\Meetings\CreateAgendaItems;
use App\Enums\AgendaItemTemplate;
use App\Enums\MeetingType;
use App\Http\Requests\Concerns\NormalizesTranslatableInput;
use App\Models\Cadence;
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

        if ($this->filled('starts_cadence_id') && ($institution = $this->selectedInstitution()) !== null
            && $this->user()->cannot('update', $institution)) {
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
            SoftDeleteRules::existsOpen('institutions'),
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
        $allowed = ValidatorFactory::make(['institution_id' => $this->input('institution_id')], ['institution_id' => $institutionRules])->passes()
            ? ($this->selectedInstitution()?->agendaTemplates() ?? [])
            : [];
        $allowedValues = array_column($allowed, 'value');

        return [
            'start_time' => 'required|date',
            'starts_cadence_id' => ['nullable', 'ulid', Rule::exists(Cadence::class, 'id')],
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
                Rule::exists('calendar', 'id')->whereNull('meeting_id')->withoutTrashed(),
            ],
            // Not stored: it only tells the redirect to land on the bulk agenda dialog.
            'open_bulk_agenda' => 'nullable|boolean',
            'agendaItems' => 'nullable|array',
            'agendaItems.*' => Rule::forEach(function (mixed $row, string $attribute) use ($allowed, $allowedValues): array {
                if (! is_array($row)) {
                    return ['array'];
                }

                $value = $row['template'] ?? null;
                $template = is_string($value) ? AgendaItemTemplate::tryFrom($value) : null;
                $hasOrigin = is_string($row['origin_item_id'] ?? null);
                $definition = $template !== null && ($hasOrigin || in_array($template, $allowed, true)) ? $template->definition() : null;
                $replacesDescription = in_array('description', $definition?->replacesStandardFields() ?? [], true);

                $dataRules = ['template_data' => ['nullable', Rule::in([])]];
                if ($definition !== null) {
                    $dataRules = [];
                    $prefix = "{$attribute}.template_data";
                    $templateRules = $hasOrigin ? $definition->carriedRules($prefix) : $definition->optionalRules($prefix);
                    foreach ($templateRules as $key => $rule) {
                        $dataRules[substr($key, strlen($attribute) + 1)] = $rule;
                    }
                }

                return [
                    'title' => $definition === null ? 'required|string|max:255' : 'nullable|string|max:255',
                    'origin_item_id' => ['nullable', 'ulid'],
                    'template' => $hasOrigin
                        ? ['bail', 'required', 'string', Rule::enum(AgendaItemTemplate::class)]
                        : ['bail', 'nullable', 'string', Rule::in($allowedValues)],
                    'description' => ($replacesDescription || $hasOrigin) ? 'exclude' : 'nullable|string|max:1000',
                    'order' => 'required|integer|min:1',
                    'brought_by_students' => 'nullable|boolean',
                    'is_private' => 'sometimes|boolean',
                    'start_time' => 'nullable|date_format:H:i',
                    'end_time' => 'nullable|date_format:H:i',
                    ...$dataRules,
                ];
            }),
        ];
    }

    /** @return array<string, array{origin: string, template: string|null}> */
    public function handoffSelections(): array
    {
        $selections = [];
        foreach ($this->validated('agendaItems') ?? [] as $index => $row) {
            if (isset($row['origin_item_id'])) {
                $selections["agendaItems.{$index}.origin_item_id"] = ['origin' => $row['origin_item_id'], 'template' => $row['template'] ?? null];
            }
        }

        return $selections;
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
                if ($validator->errors()->isEmpty()) {
                    CreateAgendaItems::destinations([$this->validated('institution_id')], $this->handoffSelections(), $this->user());
                }
            },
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
