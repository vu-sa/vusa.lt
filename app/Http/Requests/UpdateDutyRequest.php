<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBaseDuty;
use App\Http\Requests\Concerns\ValidatesDutyTypeAssignments;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Rules\SoftDeleteRules;
use App\Rules\WithinAuthorizedTenantScope;
use App\Services\ModelAuthorizer;
use App\Support\MorphMap;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDutyRequest extends FormRequest
{
    use ValidatesBaseDuty, ValidatesDutyTypeAssignments;

    protected function prepareForValidation(): void
    {
        if (! $this->exists('types')) {
            $this->merge(['types' => $this->route('duty')->types()->pluck('duty_types.id')->all()]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Duty $duty */
        $duty = $this->route('duty');

        return [
            'name' => 'required',
            // Both are persisted by DutyController::update() and previously had no rule at
            // all. `description` is rich text, sanitized on write by HasTranslations.
            'description' => 'nullable',
            'email' => 'nullable|email',
            'current_users' => 'nullable|array',
            'institution_id' => [
                'bail', 'required', 'ulid', SoftDeleteRules::existsOpen('institutions'),
                ...($this->input('institution_id') !== $duty->institution_id
                    ? [new WithinAuthorizedTenantScope(Institution::class, 'duties.update.padalinys', $this->user())]
                    : []),
            ],
            // Moving a duty takes its past along, so a duty with one has to say which it is.
            'history' => [Rule::requiredIf(fn (): bool => $this->movesPastTerms($duty)), 'nullable', 'in:move,split'],
            'effective_on' => ['exclude_unless:history,split', 'required', 'date', 'before_or_equal:today'],
            'places_to_occupy' => 'sometimes|nullable|integer|min:1',
            'base_duty_id' => 'nullable|ulid',
            'contacts_grouping' => 'required|in:none,study_program,tenant',
            'former_names' => 'sometimes|array',
            'former_names.*.name' => 'required|array',
            'former_names.*.name.lt' => 'required|string|max:255',
            'former_names.*.name.en' => 'nullable|string|max:255',
            'former_names.*.used_until' => 'required|date|before_or_equal:today',
            'types' => 'nullable|array',
            'types.*' => ['integer', 'distinct', SoftDeleteRules::existsOpenOrHeld('duty_types', $duty->types()->pluck('duty_types.id')->all())],
            'ex_officio_target_duty_ids' => 'nullable|array',
            'ex_officio_target_duty_ids.*' => ['ulid', 'distinct', Rule::exists('duties', 'id')->withoutTrashed(), 'not_in:'.$duty->id,
                function (string $attribute, mixed $value, \Closure $fail) use ($duty): void {
                    $target = Duty::query()->with('institution')->find($value);
                    if ($target?->isArchived() && ! $duty->exOfficioTargetDuties()->whereKey($target->id)->exists()) {
                        $fail(__('common.archive.locked'));
                    }
                }],
            'assignable_tenants' => 'nullable|array',
            'assignable_tenants.*' => 'required|array',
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
                /** @var Duty $duty */
                $duty = $this->route('duty');

                $this->validateBaseDuty($v, $duty);
                $this->authorizeHistorySplit($v, $duty);
                $this->authorizeDutyTypeChanges($v, $duty->types()->pluck('duty_types.id')->all());

                if ($v->errors()->isNotEmpty()) {
                    return;
                }

                $authorizer = app(ModelAuthorizer::class);
                $hasGlobalDutyScope = $authorizer->allows($this->user(), 'duties.update.*');
                $assignableTenants = collect($this->input('assignable_tenants') ?? []);

                if (! $hasGlobalDutyScope) {
                    $targetIds = array_filter((array) $this->input('ex_officio_target_duty_ids', []));

                    if ($targetIds) {
                        $institutionId = $this->input('institution_id');
                        $sourceTenantId = $institutionId === null
                            ? $duty->institution?->tenant_id
                            : Institution::whereKey($institutionId)->value('tenant_id');

                        if (Duty::whereIn('id', $targetIds)
                            ->whereHas('institution', fn ($q) => $q->where('tenant_id', '!=', $sourceTenantId))
                            ->exists()) {
                            $v->errors()->add('ex_officio_target_duty_ids', __('Ex-officio pareigos turi priklausyti tam pačiam padaliniui.'));
                        }
                    }

                    $editableTenantIds = $authorizer->tenants($this->user(), 'duties.update.padalinys')->pluck('id');
                    [$assignableTenants, $lockedRows] = $assignableTenants->partition(
                        fn (array $row) => $editableTenantIds->contains((int) $row['tenant_id']),
                    );
                    $this->validateLockedAssignableTenants($v, $duty, $editableTenantIds->all(), $lockedRows->all());
                }
            },
        ];
    }

    private function movesPastTerms(Duty $duty): bool
    {
        return $this->input('institution_id') !== $duty->institution_id && $duty->hasPastTerms();
    }

    private function authorizeHistorySplit(Validator $validator, Duty $duty): void
    {
        if ($this->input('history') === 'split' && $this->input('institution_id') !== $duty->institution_id
            && ! $this->user()->can('update', $duty->institution)) {
            $validator->errors()->add('history', __('validation.outside_tenant_scope'));
        }
    }

    private function validateLockedAssignableTenants(Validator $validator, Duty $duty, array $editableTenantIds, array $rows): void
    {
        $lockedTenants = $duty->loadMissing('assignableTenants')->assignableTenants
            ->whereNotIn('id', $editableTenantIds)->keyBy('id');
        $message = __('validation.outside_tenant_scope');

        if ($lockedTenants->keys()->diff(array_column($rows, 'tenant_id'))->isNotEmpty()) {
            $validator->errors()->add('assignable_tenants', $message);
        }

        $tenantIdsWithUserLists = $lockedTenants->keys()->intersect(array_column(
            array_filter($rows, fn (array $row) => array_key_exists('user_ids', $row)),
            'tenant_id',
        ));
        $currentReps = $tenantIdsWithUserLists->isEmpty() ? collect() : $duty->dutiables()
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereIn('tenant_id', $tenantIdsWithUserLists)
            ->whereNull('via_dutiable_id')
            ->notEnded()
            ->get(['tenant_id', 'dutiable_id'])
            ->groupBy('tenant_id');

        foreach ($rows as $i => $row) {
            $tenantId = (int) $row['tenant_id'];
            $tenant = $lockedTenants->get($tenantId);
            $quota = isset($row['quota']) ? (int) $row['quota'] : null;
            $currentQuota = $tenant?->getRelationValue('pivot')?->quota;

            if ($tenant === null || $quota !== ($currentQuota === null ? null : (int) $currentQuota)) {
                $validator->errors()->add("assignable_tenants.$i.tenant_id", $message);

                continue;
            }

            if (array_key_exists('user_ids', $row)) {
                $submitted = $row['user_ids'] ?? [];
                $current = $currentReps->get($tenantId, collect())->pluck('dutiable_id')->all();

                if (array_diff($submitted, $current) !== [] || array_diff($current, $submitted) !== []) {
                    $validator->errors()->add("assignable_tenants.$i.tenant_id", $message);
                }
            }
        }
    }
}
