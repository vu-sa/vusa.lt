<?php

namespace App\Http\Requests;

use App\Rules\SafeUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class UpdateUIPreferencesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'seasonal_decorations' => ['sometimes', 'boolean'],
            'seasonal_weather' => ['sometimes', 'boolean'],
            'season_tree_alias' => ['sometimes', 'boolean'],
            'pinned_pages' => ['nullable', 'array'],
            'pinned_pages.*.route' => ['required_with:pinned_pages', 'string'],
            'pinned_pages.*.params' => ['nullable', 'array'],
            'pinned_pages.*.title' => ['nullable', 'string', 'max:255'],
            'pinned_pages.*.url' => ['nullable', 'string', 'max:2048', new SafeUrl],
        ];
    }
}
