<?php

namespace App\Http\Requests;

use App\Rules\SoftDeleteRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeInstitutionsRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'target_institution_id' => ['required', 'ulid', SoftDeleteRules::existsOpen('institutions')],
            'source_institution_ids' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'source_institution_ids.*' => ['required', 'ulid', 'distinct:ignore_case', 'different:target_institution_id', Rule::exists('institutions', 'id')->withoutTrashed()],
        ];
    }
}
