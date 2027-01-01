<?php

namespace App\Http\Requests\Approvals;

use App\Enums\ApprovalDecision;
use App\Enums\ModelEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Enum;

class BulkStoreApprovalRequest extends ApprovableRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    #[\Override]
    public function rules(): array
    {
        $isSurvey = $this->input('approvable_type') === ModelEnum::SURVEY->value;

        return array_merge(parent::rules(), [
            'approvable_ids' => 'required|array|min:1',
            'approvable_ids.*' => $isSurvey
                ? ['required', 'string', 'distinct']
                : ['required', 'string', 'regex:/\A[1-9][0-9]*\z/', 'distinct'],
            'decision' => ['required', new Enum(ApprovalDecision::class)],
            'notes' => 'nullable|string|max:1000',
            'step' => 'nullable|integer|min:1',
        ], $isSurvey ? [] : $this->expectedStatesRules());
    }
}
