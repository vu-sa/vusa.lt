<?php

namespace App\Http\Requests;

use App\Enums\InstitutionScope;
use App\Services\RepMetricReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAtstovavimasSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    public function rules(): array
    {
        return [
            'baseline_cadence_id' => ['nullable', 'string', Rule::in(app(RepMetricReportService::class)->baselineOptions()->pluck('id')->all())],
            'student_rep_root_type_id' => 'nullable|integer|exists:institution_types,id',
            'per_body_type_ids' => 'nullable|array',
            'per_body_type_ids.*' => ['integer', Rule::exists('institution_types', 'id')->withoutTrashed()],
            'study_program_committee_type_ids' => 'nullable|array',
            'study_program_committee_type_ids.*' => ['integer', Rule::exists('institution_types', 'id')->withoutTrashed()],
            'counted_institution_scopes' => ['sometimes', 'array', 'min:1'],
            'counted_institution_scopes.*' => ['distinct', Rule::enum(InstitutionScope::class)],
        ];
    }
}
