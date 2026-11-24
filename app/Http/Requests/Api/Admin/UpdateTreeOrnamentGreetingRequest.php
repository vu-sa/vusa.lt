<?php

namespace App\Http\Requests\Api\Admin;

use App\Support\OrnamentLooks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTreeOrnamentGreetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $greeting = $this->input('greeting');

        if (is_string($greeting)) {
            $this->merge(['greeting' => trim($greeting) === '' ? null : trim($greeting)]);
        }
    }

    public function rules(): array
    {
        return [
            'greeting' => ['present', 'nullable', 'string', 'max:140'],
            // The card's border is chosen where the greeting is written.
            'border' => ['sometimes', 'string', Rule::in(OrnamentLooks::all('border'))],
        ];
    }
}
