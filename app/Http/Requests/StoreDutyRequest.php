<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBaseDuty;
use App\Http\Requests\Concerns\ValidatesDutyTypeAssignments;
use App\Models\Duty;
use App\Models\Institution;
use App\Rules\SoftDeleteRules;
use App\Services\ModelAuthorizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDutyRequest extends FormRequest
{
    use ValidatesBaseDuty, ValidatesDutyTypeAssignments;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name.lt' => 'required',
            'name.en' => 'nullable',
            'description.lt' => 'nullable',
            'description.en' => 'nullable',
            'email' => 'nullable|email',
            'institution_id' => ['bail', 'required', 'ulid', SoftDeleteRules::existsOpen('institutions')],
            'places_to_occupy' => 'nullable|integer|min:1',
            'base_duty_id' => 'nullable|ulid',
            'contacts_grouping' => 'required|in:none,study_program,tenant',
            'types' => 'nullable|array',
            'types.*' => ['integer', 'distinct', SoftDeleteRules::existsOpen('duty_types')],
            'current_users' => 'nullable|array',
            'ex_officio_target_duty_ids' => 'nullable|array',
            'ex_officio_target_duty_ids.*' => ['ulid', 'distinct', SoftDeleteRules::existsOpen('duties')],
            'assignable_tenants' => 'nullable|array',
            'assignable_tenants.*.tenant_id' => 'required|integer|distinct|exists:tenants,id',
            'assignable_tenants.*.quota' => 'nullable|integer|min:1',
            'assignable_tenants.*.user_ids' => 'nullable|array',
            'assignable_tenants.*.user_ids.*' => ['string', Rule::exists('users', 'id')->withoutTrashed()],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [
            function (Validator $v): void {
                $this->validateBaseDuty($v);
                $this->authorizeDutyTypeChanges($v);

                $creatableTenantIds = $this->creatableTenantIds();

                $institution = $v->errors()->has('institution_id')
                    ? null : Institution::query()->with('tenant')->find($this->input('institution_id'));
                $sourceTenantId = $institution?->tenant_id;

                // The institution must belong to a tenant the user may create duties in
                // (unless global scope) — otherwise an admin could create a duty inside
                // another tenant's institution.
                if ($creatableTenantIds !== null && ! in_array((int) $sourceTenantId, $creatableTenantIds, true)) {
                    $v->errors()->add('institution_id', __('Negalite kurti pareigybės šiame padalinyje.'));
                }

                if ($institution !== null && $v->errors()->isEmpty()) {
                    $this->validateQuotas($v, $institution);
                }

                if ($creatableTenantIds !== null) {
                    $this->validateExOfficioTargets($v, $sourceTenantId);
                    $this->validateAssignableTenants($v, $creatableTenantIds);
                }
            },
        ];
    }

    /** @return list<int>|null null when the user may create duties in every tenant */
    private function creatableTenantIds(): ?array
    {
        $authorizer = app(ModelAuthorizer::class);

        return $authorizer->allows($this->user(), 'duties.create.*')
            ? null
            : $authorizer->tenants($this->user(), 'duties.create.padalinys')->pluck('id')->values()->all();
    }

    private function validateQuotas(Validator $v, Institution $institution): void
    {
        if ($this->user()->can('update', (new Duty)->setRelation('institution', $institution))) {
            return;
        }

        foreach ($this->input('assignable_tenants') ?? [] as $index => $row) {
            $quota = $row['quota'] ?? null;
            if ($quota !== null && count(array_unique($row['user_ids'] ?? [])) > $quota) {
                $v->errors()->add("assignable_tenants.$index.user_ids", __('dutiables.assign.quota_exceeded', ['quota' => $quota]));
            }
        }
    }

    /** Ex-officio targets must belong to the same tenant as the new duty. */
    private function validateExOfficioTargets(Validator $v, ?int $sourceTenantId): void
    {
        $targetIds = array_filter((array) $this->input('ex_officio_target_duty_ids', []));

        if ($targetIds === []) {
            return;
        }

        $foreign = Duty::whereIn('id', $targetIds)
            ->whereHas('institution', fn ($q) => $q->where('tenant_id', '!=', $sourceTenantId))
            ->exists();

        if ($foreign) {
            $v->errors()->add('ex_officio_target_duty_ids', __('Ex-officio pareigos turi priklausyti tam pačiam padaliniui.'));
        }
    }

    /** @param  list<int>  $creatableTenantIds */
    private function validateAssignableTenants(Validator $v, array $creatableTenantIds): void
    {
        foreach ((array) $this->input('assignable_tenants', []) as $i => $row) {
            if (isset($row['tenant_id']) && ! in_array((int) $row['tenant_id'], $creatableTenantIds, true)) {
                $v->errors()->add("assignable_tenants.$i.tenant_id", __('Negalite priskirti šio padalinio.'));
            }
        }
    }
}
