<?php

namespace App\Http\Requests;

use App\Models\Duty;
use App\Models\Institution;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class SplitDutyHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Duty $duty */
        $duty = $this->route('duty');

        return $this->user()->can('update', $duty);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'previous_institution_id' => ['bail', 'required', 'ulid', $this->editableInstitution(...)],
            'effective_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function previousInstitution(): Institution
    {
        return Institution::query()->findOrFail($this->validated('previous_institution_id'));
    }

    public function effectiveOn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('effective_on'));
    }

    private function editableInstitution(string $attribute, mixed $value, Closure $fail): void
    {
        $institution = Institution::withTrashed()->find($value);

        if ($institution !== null && ($institution->trashed() || $institution->isArchived())) {
            $fail(__('dutiables.split.closed_institution'));
        } elseif ($institution === null || ! $this->user()->can('update', $institution)) {
            $fail(__('validation.outside_tenant_scope'));
        }
    }
}
