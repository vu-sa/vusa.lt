<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMeetingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    public function rules(): array
    {
        return [
            'type_ids' => 'nullable|array',
            'type_ids.*' => ['integer', Rule::exists('institution_types', 'id')->withoutTrashed()],
        ];
    }
}
