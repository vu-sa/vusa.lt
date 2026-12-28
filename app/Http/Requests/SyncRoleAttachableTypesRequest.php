<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncRoleAttachableTypesRequest extends FormRequest
{
    /**
     * See SyncRoleDutiesRequest — `present` allows clearing the list while still guaranteeing
     * the key exists.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attachable_types' => 'present|array',
            'attachable_types.*' => ['integer', Rule::exists('duty_types', 'id')->withoutTrashed()],
        ];
    }
}
