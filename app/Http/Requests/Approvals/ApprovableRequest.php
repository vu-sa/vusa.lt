<?php

namespace App\Http\Requests\Approvals;

use App\Enums\ModelEnum;
use App\States\ReservationResource\ReservationResourceState;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;

/**
 * The `approvable_type` half shared by every approval endpoint.
 *
 * The type arrives as a ModelEnum backing value (snake_case), not a class name — the controller
 * resolves it through `resolveApprovable()` rather than instantiating whatever it was handed.
 *
 * Authorization stays in the controller: it depends on the resolved approvable, and each endpoint
 * authorizes a different ability against it (`view` for history, the approval flow itself for the
 * mutating ones).
 */
abstract class ApprovableRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'approvable_type' => ['required', new Enum(ModelEnum::class)],
        ];
    }

    protected function reservationStates(): In
    {
        return Rule::in(ReservationResourceState::getStateMapping()->keys()->all());
    }

    /** @return array<string, array<mixed>> */
    protected function expectedStatesRules(): array
    {
        return [
            'expected_states' => ['bail', 'required', 'array', function (string $attribute, array $states, Closure $fail): void {
                $ids = array_filter($this->array('approvable_ids'), is_string(...));

                if (array_diff($ids, array_keys($states)) !== []) {
                    $fail('reservations.messages.expected_states_missing')->translate();
                }
            }],
            'expected_states.*' => ['required', 'string', $this->reservationStates()],
        ];
    }
}
