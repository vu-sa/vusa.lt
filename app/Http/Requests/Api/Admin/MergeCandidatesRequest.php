<?php

namespace App\Http\Requests\Api\Admin;

use App\Models\Institution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeCandidatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('type') !== 'institutions' || $this->user()->can('merge', Institution::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['type' => $this->route('type')]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(['users', 'duties', 'study-programs', 'tags', 'reservations', 'institutions'])],
            'source_ids' => ['required', 'array', 'min:1', 'max:20'],
            'source_ids.*' => ['required', 'string', 'distinct', ...(in_array($this->route('type'), ['reservations', 'institutions'], true) ? ['ulid'] : [])],
            'query' => ['required_without:target_id', 'nullable', 'string', 'min:2', 'max:100'],
            // Asks about one institution already chosen, for its warnings.
            'target_id' => ['sometimes', 'nullable', 'ulid', Rule::prohibitedIf($this->route('type') !== 'institutions')],
        ];
    }
}
