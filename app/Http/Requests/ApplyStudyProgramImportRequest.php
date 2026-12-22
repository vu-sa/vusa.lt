<?php

namespace App\Http\Requests;

use App\Enums\TenantType;
use App\Support\StudyPrograms\OfficialStudyProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplyStudyProgramImportRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'fingerprint' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'skipped' => ['sometimes', 'array', 'list'],
            'skipped.*' => ['required', 'string', 'distinct', 'max:40'],
            'decisions' => ['sometimes', 'array'],
            'decisions.*' => ['required', 'array:action,state_code'],
            'decisions.*.action' => ['required', Rule::in(['link', 'retire', 'leave'])],
            'decisions.*.state_code' => ['required_if:decisions.*.action,link', 'nullable', 'string', 'regex:'.OfficialStudyProgram::CODE_PATTERN],
            'languages' => ['sometimes', 'array'],
            'languages.*' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'languages.*.*' => ['required', Rule::in(['lt', 'en'])],
            'tenants' => ['sometimes', 'array'],
            'tenants.*' => ['required', 'integer', Rule::exists('tenants', 'id')->where('type', TenantType::Padalinys->value)],
        ];
    }
}
