<?php

namespace App\Http\Requests;

use App\Rules\SoftDeleteRules;
use Illuminate\Foundation\Http\FormRequest;

class MergeInstitutionsRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'target_institution_id' => ['required', 'ulid', SoftDeleteRules::existsLive('institutions')],
            'source_institution_ids' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'source_institution_ids.*' => ['required', 'ulid', 'distinct', 'different:target_institution_id', SoftDeleteRules::existsLive('institutions')],
        ];
    }
}
