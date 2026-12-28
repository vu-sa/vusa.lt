<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCalendarIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'is_draft' => ['sometimes', 'required', 'boolean'],
            'event_type_id' => ['sometimes', 'nullable', 'integer', Rule::exists('event_types', 'id')->withoutTrashed()],
        ];
    }
}
