<?php

namespace App\Http\Requests;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Rules\TranslatableField;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudyProgramRequest extends FormRequest
{
    use ValidatesTenantScope;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $studyProgramId = $this->route('studyProgram')->id;

        return [
            'name' => ['required', 'array', new TranslatableField(['lt'])],
            'name.lt' => ['required', 'string', 'max:255', Rule::unique('study_programs', 'name->lt')->ignore($studyProgramId)->withoutTrashed()],
            'name.en' => 'nullable|string|max:255',
            'degree' => ['required', 'string', DegreeEnum::getValidationRule()],
            'languages' => ['nullable', 'array', 'list'],
            'languages.*' => ['required', 'distinct', Rule::enum(StudyLanguage::class)],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id', $this->tenantIdInAuthorizedScope('studyPrograms.update.padalinys')],
        ];
    }
}
