<?php

namespace App\Http\Requests;

use App\Rules\SoftDeleteRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MergeDutiesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_duty_id' => ['required', 'ulid', SoftDeleteRules::existsOpen('duties')],
            'source_duty_ids' => ['required', 'array', 'min:1'],
            'source_duty_ids.*' => ['required', 'ulid', 'distinct', SoftDeleteRules::existsOpen('duties'), 'different:target_duty_id'],
            // Merging from an institution's page returns there instead of opening the kept duty.
            'stay' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public function messages(): array
    {
        return [
            'source_duty_ids.*.different' => trans('forms.validation.merge.source_is_target'),
        ];
    }
}
