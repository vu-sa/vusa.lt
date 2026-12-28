<?php

namespace App\Http\Requests;

use App\Rules\SoftDeleteRules;
use Illuminate\Foundation\Http\FormRequest;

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
            'type_ids.*' => ['integer', SoftDeleteRules::existsLive('institution_types')],
        ];
    }
}
