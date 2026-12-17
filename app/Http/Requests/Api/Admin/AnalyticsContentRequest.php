<?php

namespace App\Http\Requests\Api\Admin;

use App\Support\Analytics\ContentPublicPaths;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalyticsContentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(ContentPublicPaths::TYPES)],
            'id' => ['required', 'integer'],
        ];
    }
}
