<?php

namespace App\Http\Requests;

use App\Models\Cadence;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInstitutionSecretariesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cadence_id' => ['required', 'ulid', Rule::exists(Cadence::class, 'id')],
            'user_ids' => ['present', 'array'],
            // Deliberately any user: a tenant coordinator with no duty in the body is a
            // legitimate secretary.
            'user_ids.*' => ['ulid', Rule::exists('users', 'id')->withoutTrashed()],
        ];
    }

    /**
     * The cadence the roster is being attached to, once validation has passed.
     */
    public function cadence(): Cadence
    {
        /** @var Cadence $cadence */
        $cadence = Cadence::query()->findOrFail($this->validated('cadence_id'));

        return $cadence;
    }
}
