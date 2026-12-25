<?php

namespace App\Http\Requests\Api\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class AtstovavimasStatusHistoryRequest extends AtstovavimasInstitutionScopeRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'from' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CarbonImmutable::today()->toDateString()],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            ['from' => $from, 'to' => $to] = $this->period();
            $latestEnd = $from->addYear();

            if ($to->gt($latestEnd)) {
                $validator->errors()->add('to', __('validation.before_or_equal', [
                    'attribute' => $validator->getDisplayableAttribute('to'),
                    'date' => $latestEnd->toDateString(),
                ]));
            }
        }];
    }

    /** @return array{from: CarbonImmutable, to: CarbonImmutable} */
    public function period(): array
    {
        // Use the application timezone (Europe/Vilnius) that defines the snapshot dates.
        return [
            'from' => CarbonImmutable::parse($this->validated('from')),
            'to' => CarbonImmutable::parse($this->validated('to'))->min(CarbonImmutable::today()),
        ];
    }
}
