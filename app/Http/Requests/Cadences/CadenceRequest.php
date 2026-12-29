<?php

namespace App\Http\Requests\Cadences;

use App\Models\Cadence;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class CadenceRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d', Rule::unique('cadences', 'start_date')->ignore($this->ignoredCadenceId())],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $start = $this->validated('start_date');
            $end = $this->validated('end_date');
            $other = Cadence::query()
                ->when($this->ignoredCadenceId(), fn ($query, string $id) => $query->whereKeyNot($id))
                ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->first();

            if ($other !== null) {
                $field = $other->start_date->toDateString() <= $start ? 'start_date' : 'end_date';
                $validator->errors()->add($field, __('cadences.validation.overlaps', [
                    'start' => $other->start_date->toDateString(),
                    'end' => $other->end_date->toDateString(),
                ]));
            }
        }];
    }

    protected function ignoredCadenceId(): ?string
    {
        return null;
    }
}
