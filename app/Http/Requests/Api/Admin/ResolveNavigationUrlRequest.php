<?php

namespace App\Http\Requests\Api\Admin;

use App\Models\Navigation;
use App\Models\QuickLink;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveNavigationUrlRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user->can('viewAny', Navigation::class) || $user->can('viewAny', QuickLink::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'collection' => ['required', 'string', Rule::in(['pages', 'news', 'calendar', 'institutions', 'documents', 'topics'])],
            'id' => ['required'],
        ];
    }
}
