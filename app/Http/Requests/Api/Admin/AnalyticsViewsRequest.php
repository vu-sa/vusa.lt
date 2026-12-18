<?php

namespace App\Http\Requests\Api\Admin;

use App\Support\Analytics\ContentPublicPaths;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnalyticsViewsRequest extends FormRequest
{
    /** One "Rodyti daugiau" page of a collection, with room to spare. */
    private const int MAX_IDS = 100;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(ContentPublicPaths::TYPES)],
            'ids' => ['required', 'array', 'max:'.self::MAX_IDS],
            'ids.*' => ['integer'],
        ];
    }
}
