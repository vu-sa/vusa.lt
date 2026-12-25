<?php

namespace App\Http\Requests;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Http\Requests\Concerns\ValidatesProgramCommitteeLinks;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Models\Institution;
use App\Models\StudyProgram;
use App\Rules\TranslatableField;
use App\Settings\AtstovavimasSettings;
use App\Support\StudyPrograms\OfficialStudyProgram;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudyProgramRequest extends FormRequest
{
    use ValidatesProgramCommitteeLinks;
    use ValidatesTenantScope;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $program = $this->route('studyProgram');
        $code = $this->input('state_code', $program?->state_code);
        $uniqueCode = Rule::unique('study_programs', 'state_code');
        $nameRules = ['required', 'string', 'max:255'];

        if ($program instanceof StudyProgram) {
            $uniqueCode->ignore($program);
        }

        $tenant = $this->input('tenant_id');
        $degree = $this->input('degree');
        if (blank($code) && is_scalar($tenant) && is_string($degree)) {
            $uniqueName = Rule::unique('study_programs', 'name->lt')->withoutTrashed()
                ->where('tenant_id', $tenant)->where('degree', $degree);
            if ($program instanceof StudyProgram) {
                $uniqueName->ignore($program);
            }
            $nameRules[] = $uniqueName;
        }

        return [
            'name' => ['required', 'array', new TranslatableField(['lt'])],
            'name.lt' => $nameRules,
            'state_code' => ['nullable', 'string', 'max:20', 'regex:'.OfficialStudyProgram::CODE_PATTERN, $uniqueCode],
            'is_offered' => ['sometimes', 'boolean'],
            'name.en' => 'nullable|string|max:255',
            'degree' => ['required', 'string', DegreeEnum::getValidationRule()],
            'languages' => ['nullable', 'array', 'list'],
            'languages.*' => ['required', 'distinct', Rule::enum(StudyLanguage::class)],
            'committee_ids' => ['sometimes', 'array'],
            'committee_ids.*' => ['string', 'distinct', $this->linkableIds(
                'committee_ids',
                Institution::query()->whereHas('types', fn ($types) => $types->whereKey(app(AtstovavimasSettings::class)->studyProgramCommitteeTypeIds())),
                $program instanceof StudyProgram ? $program->institutions()->pluck('institutions.id')->all() : [],
                is_scalar($tenant) ? (int) $tenant : null,
                'institutions.update.padalinys',
            )],
            'tenant_id' => [
                'required', 'integer', 'exists:tenants,id',
                $this->tenantIdInAuthorizedScope($program instanceof StudyProgram ? 'studyPrograms.update.padalinys' : 'studyPrograms.create.padalinys'),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('state_code');
        if (is_string($code)) {
            $code = strtoupper(trim($code));
            $this->merge(['state_code' => $code === '' ? null : $code]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['state_code.unique' => __('study_program_import.code_taken')];
    }
}
