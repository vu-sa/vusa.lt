<?php

namespace App\Http\Requests\Cadences;

use App\Models\Duty;
use App\Models\Institution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCadenceFollowersRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'duty_ids' => ['present', 'array', 'list'],
            'duty_ids.*' => ['required', 'ulid', 'distinct', Rule::exists(Duty::class, 'id')->withoutTrashed()],
            'institution_ids' => ['present', 'array', 'list'],
            'institution_ids.*' => [
                'required', 'ulid', 'distinct', Rule::exists(Institution::class, 'id')->withoutTrashed(),
                Rule::notIn([$this->route('institution')->id]),
            ],
        ];
    }
}
