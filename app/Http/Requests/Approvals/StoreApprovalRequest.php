<?php

namespace App\Http\Requests\Approvals;

use App\Enums\ApprovalDecision;
use App\Enums\ModelEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreApprovalRequest extends ApprovableRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    #[\Override]
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'approvable_id' => 'required|string',
            'expected_state' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->input('approvable_type') === ModelEnum::RESERVATION_RESOURCE->value),
                'string',
                $this->reservationStates(),
            ],
            'decision' => ['required', new Enum(ApprovalDecision::class)],
            'notes' => 'nullable|string|max:1000',
            'step' => 'nullable|integer|min:1',
            'quantity' => 'nullable|integer|min:1',
            'submission' => 'nullable|integer|min:0|max:4294967295',
        ]);
    }
}
