<?php

namespace App\Http\Requests;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Http\Requests\Concerns\HasImageValidation;
use App\Http\Requests\Concerns\ValidatesQuotaTenant;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Policies\DutyPolicy;
use App\Rules\SoftDeleteRules;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDutiableRequest extends FormRequest
{
    use HasImageValidation;
    use ValidatesQuotaTenant;

    public function authorize(): bool
    {
        $target = $this->moveTarget();

        return $target === null || $target->isArchived() || $target->institution === null
            || app(DutyPolicy::class)->managePeople($this->user(), $target, $this->route('dutiable')->user);
    }

    private function moveTarget(): ?Duty
    {
        $term = $this->route('dutiable');
        if (! $term instanceof Dutiable || ! is_string($id = $this->input('duty_id'))
            || strcasecmp($id, $term->duty_id) === 0) {
            return null;
        }

        return once(fn () => $this->model('duty_id', Duty::class));
    }

    #[\Override]
    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->input('start_date') !== null) {
            $data['start_date'] = Carbon::parse($this->input('start_date'))->format('Y-m-d');
        }

        if ($this->input('end_date') !== null) {
            $data['end_date'] = Carbon::parse($this->input('end_date'))->format('Y-m-d');
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $term = $this->route('dutiable');
        $term = $term instanceof Dutiable ? $term : null;
        $storedStart = $term?->start_date?->toDateString();
        $storedEnd = $term?->end_date?->toDateString();
        $start = $this->filled('start_date') ? 'start_date' : $storedStart;
        $datesChanged = ($this->input('start_date') ?? $storedStart) !== $storedStart
            || ($this->has('end_date') && $this->input('end_date') !== $storedEnd);

        // A term keeps a programme that was binned or archived after it was assigned.
        $heldProgramIds = $term?->studyPrograms->modelKeys() ?? [];
        $studyProgramExists = Rule::exists('study_programs', 'id')->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->where(fn (Builder $open) => $open->whereNull('deleted_at')->whereNull('archived_at'))->orWhereIn('id', $heldProgramIds)));

        return [
            'duty_id' => ['sometimes', 'bail', 'required', 'ulid', Rule::when(
                ! is_string($this->input('duty_id')) || strcasecmp($this->input('duty_id'), $term->duty_id ?? '') !== 0,
                [SoftDeleteRules::existsOpen('duties')->where(fn (Builder $query) => $query
                    ->whereIn('institution_id', fn (Builder $institutions) => $institutions
                        ->from('institutions')->whereNull('deleted_at')->select('id')))],
            )],
            'start_date' => ['nullable', 'date', Rule::when($datesChanged && $this->missing('end_date') && $storedEnd !== null, 'before_or_equal:'.$storedEnd)],
            'end_date' => ['nullable', 'date', Rule::when($datesChanged && $start !== null, 'after_or_equal:'.$start)],
            'description' => 'nullable|array',
            'description.lt' => 'nullable|string',
            'description.en' => 'nullable|string',
            'languages' => ['nullable', 'array', 'list'],
            'languages.*' => ['required', 'distinct', Rule::enum(StudyLanguage::class)->only(StudyLanguage::mentoring())],
            'study_program_ids' => ['nullable', 'array', 'list', 'max:20'],
            'study_program_ids.*' => ['required', 'ulid', 'distinct:ignore_case', $studyProgramExists],
            'study_degrees' => ['nullable', 'array', 'list'],
            'study_degrees.*' => ['required', 'distinct', Rule::enum(DegreeEnum::class)->only(DegreeEnum::wholeLevels())],
            'study_program_note' => 'nullable|array',
            'study_program_note.lt' => 'nullable|string|max:100',
            'study_program_note.en' => 'nullable|string|max:100',
            'additional_email' => 'nullable|email',
            ...$this->termPhotoRules('', $term?->user()->withTrashed()->first(), $this->moveTarget() ?? $term?->duty),
            'use_original_duty_name' => 'nullable|boolean',
            'tenant_id' => $this->quotaTenantRules($this->moveTarget() ?? $term?->duty),
        ];
    }
}
