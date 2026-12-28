<?php

namespace App\Http\Requests;

use App\Models\StudyProgram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeStudyProgramsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $target = $this->model('target_study_program_id', StudyProgram::class);
        $sourceIds = (array) $this->input('source_study_program_ids', []);

        if (! $target) {
            return true;
        }

        if (! $this->user()->can('update', $target)) {
            return false;
        }

        $sources = $this->models('source_study_program_ids', StudyProgram::class);

        return $sources->every(fn (StudyProgram $source): bool => $this->user()->can('delete', $source));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_study_program_id' => ['required', 'string', Rule::exists('study_programs', 'id')->withoutTrashed()],
            'source_study_program_ids' => 'required|array|min:1',
            'source_study_program_ids.*' => ['required', 'string', 'distinct', Rule::exists('study_programs', 'id')->withoutTrashed(), 'different:target_study_program_id'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    #[\Override]
    public function messages(): array
    {
        return [
            'source_study_program_ids.*.different' => trans('forms.validation.merge.source_is_target'),
        ];
    }
}
