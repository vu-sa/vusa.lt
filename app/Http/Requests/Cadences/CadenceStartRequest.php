<?php

namespace App\Http\Requests\Cadences;

use App\Models\Cadence;
use App\Models\Meeting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CadenceStartRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'cadence_id' => ['required', 'ulid', Rule::exists(Cadence::class, 'id')],
            'date' => ['required_without:meeting_id', 'nullable', 'date_format:Y-m-d'],
            'meeting_id' => ['nullable', 'ulid', Rule::exists(Meeting::class, 'id')->withoutTrashed()],
        ];
    }
}
