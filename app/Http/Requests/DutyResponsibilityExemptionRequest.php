<?php

namespace App\Http\Requests;

use App\Actions\Responsibilities\GrantableResponsibilities;
use App\Http\Requests\Concerns\NormalizesBooleanFlags;
use App\Models\Duty;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DutyResponsibilityExemptionRequest extends FormRequest
{
    use NormalizesBooleanFlags;

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanFlags('acknowledge_access_change');
    }

    public function authorize(): bool
    {
        $duty = $this->route('duty');

        if (! $duty instanceof Duty || ! $this->user()->can('update', $duty)) {
            return false;
        }

        $role = $this->model('role_id', Role::class);

        return $role === null || GrantableResponsibilities::allows($this->user(), $role);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'role_id' => ['bail', 'required', 'ulid', Rule::exists('roles', 'id'), $this->matchesDuty(...)],
            'acknowledge_access_change' => ['sometimes', 'boolean'],
        ];
    }

    private function matchesDuty(string $attribute, string $value, Closure $fail): void
    {
        /** @var Duty $duty */
        $duty = $this->route('duty');

        if ($this->isMethod('DELETE')) {
            if (! $duty->responsibilityExemptions()->where('role_id', $value)->exists()) {
                $fail(__('responsibilities.validation.no_exemption'));
            }

            return;
        }

        if (! ResponsibilityGrant::inheritedBy($duty)->where('role_id', $value)->exists()) {
            $fail(__('responsibilities.validation.not_inherited'));
        }
    }
}
