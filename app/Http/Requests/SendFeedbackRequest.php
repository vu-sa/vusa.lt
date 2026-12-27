<?php

namespace App\Http\Requests;

use App\Rules\SafeUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared by the public feedback widget and the admin one. Both only queue a mail to the IT
 * address, so there is nothing to authorize beyond the route's own middleware.
 */
class SendFeedbackRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'feedback' => 'required|string|max:5000',
            'href' => ['nullable', 'string', 'max:2048', new SafeUrl],
            'selectedText' => ['nullable', 'string', 'max:2000'],
            'anonymous' => ['nullable', 'boolean'],
        ];
    }
}
