<?php

namespace App\Http\Requests\Concerns;

use App\Actions\Duties\ChooseBaseDuty;
use App\Models\Duty;
use Illuminate\Contracts\Validation\Validator;

trait ValidatesBaseDuty
{
    private function validateBaseDuty(Validator $validator, ?Duty $duty = null): void
    {
        if ($validator->errors()->hasAny(['base_duty_id', 'institution_id', 'ex_officio_target_duty_ids', 'ex_officio_target_duty_ids.*'])) {
            return;
        }

        $institutionId = $this->input('institution_id');
        $baseId = $this->input('base_duty_id');
        $targetIds = $this->input('ex_officio_target_duty_ids') ?? [];

        if ($duty !== null && $institutionId !== $duty->institution_id) {
            if ($duty->nestedDuties()->withTrashed()->exists()) {
                $validator->errors()->add('institution_id', __('dutiables.nesting.move_base'));
            }

            if ($baseId === $duty->base_duty_id) {
                return;
            }
        }

        if ($baseId !== null && ! ChooseBaseDuty::valid($baseId, $institutionId, $duty, $targetIds)) {
            $validator->errors()->add('base_duty_id', __('dutiables.nesting.invalid_base'));
        }

        if (! $this->exists('base_duty_id') && in_array($duty?->base_duty_id, $targetIds, true)) {
            $validator->errors()->add('ex_officio_target_duty_ids', __('dutiables.nesting.ex_officio_conflict'));
        }

        if ($duty !== null && $duty->nestedDuties()->withTrashed()->whereKey($targetIds)->exists()) {
            $validator->errors()->add('ex_officio_target_duty_ids', __('dutiables.nesting.ex_officio_conflict'));
        }
    }
}
