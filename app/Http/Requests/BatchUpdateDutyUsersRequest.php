<?php

namespace App\Http\Requests;

use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Http\Requests\Concerns\HasImageValidation;
use App\Http\Requests\Concerns\ValidatesTenantScope;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\User;
use App\Rules\UniqueAmongTrashed;
use App\Services\Duties\DutyAssignmentService;
use App\Services\ModelAuthorizer;
use App\Support\Dutiables\DutiableQuotaPeriods;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;

class BatchUpdateDutyUsersRequest extends FormRequest
{
    use HasImageValidation;
    use ValidatesTenantScope;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** @var Duty $duty */
        $duty = $this->route('duty');

        // Owning-tenant admin or cross-tenant assignable-tenant admin.
        if (! $this->user()->can('managePeople', $duty)) {
            return false;
        }

        // If creating new users, check users.create.padalinys permission.
        if (! empty($this->input('new_users', []))) {
            $authorizer = app(ModelAuthorizer::class);

            if (! $authorizer->allows($this->user(), 'users.create.padalinys')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $distinct = static function (string $attribute, array $value, Closure $fail): void {
            $values = collect($value);
            if (str_ends_with($attribute, '.study_program_ids')) {
                $values = $values->map(fn (mixed $id): mixed => is_string($id) ? strtolower($id) : $id);
            }
            if ($values->uniqueStrict()->count() !== count($value)) {
                $fail('validation.distinct')->translate();
            }
        };

        /** @var Duty $duty */
        $duty = $this->route('duty');
        $tenantRules = ['nullable', 'integer', Rule::in($duty->assignableTenants->modelKeys())];

        if (! $this->user()->can('update', $duty)) {
            $tenantRules[] = $this->tenantIdInAuthorizedScope('duties.update.padalinys');
        }

        return [
            'user_changes' => 'required|array',
            'tenant_id' => $tenantRules,
            'return_to' => 'nullable|string|in:curators',
            'user_changes.*.user_id' => [
                'bail',
                'required',
                'string',
                'distinct:ignore_case',
                function ($attribute, $value, $fail): void {
                    if (str_starts_with($value, 'new-')) {
                        return;
                    }

                    if (! User::where('id', $value)->exists()) {
                        $fail(__('validation.exists', ['attribute' => 'user_id']));
                    }
                },
            ],
            // The term a handover adds to; it must also be listed in expected_terms.
            'user_changes.*.term_id' => ['nullable', 'ulid', 'in_array:expected_terms.*.id'],
            'expected_terms' => ['nullable', 'array', 'list'],
            'expected_terms.*.id' => ['required', 'ulid', 'distinct'],
            'expected_terms.*.user_id' => ['required', 'ulid'],
            'expected_terms.*.study_program_ids' => ['present', 'array', 'list'],
            'expected_terms.*.study_program_ids.*' => ['required', 'ulid'],
            'expected_terms.*.study_degrees' => ['present', 'array', 'list'],
            'expected_terms.*.study_degrees.*' => ['required', 'string'],
            'expected_terms.*.languages' => ['nullable', 'array', 'list'],
            'expected_terms.*.languages.*' => ['required', 'string'],
            'expected_terms.*.study_program_note' => ['nullable', 'array:lt,en'],
            'expected_terms.*.study_program_note.*' => ['nullable', 'string'],
            'user_changes.*.action' => 'required|in:add,remove',
            'user_changes.*.start_date' => 'nullable|date',
            'user_changes.*.end_date' => 'nullable|date',
            'user_changes.*.languages' => ['bail', 'nullable', 'array', 'list', $distinct],
            'user_changes.*.languages.*' => ['required', Rule::enum(StudyLanguage::class)->only(StudyLanguage::mentoring())],
            'user_changes.*.study_program_ids' => ['bail', 'nullable', 'array', 'list', 'max:20', $distinct],
            'user_changes.*.study_program_ids.*' => [
                'bail', 'required', 'ulid',
                function (string $attribute, mixed $value, Closure $fail): void {
                    // A handover passes on the programme of the outgoing term, archived or not.
                    $heldOnDuty = fn ($query) => $query->select('study_program_id')->from('dutiable_study_program')
                        ->whereIn('dutiable_id', Dutiable::query()->where('duty_id', $this->route('duty')->id)->select('id'));

                    if (StudyProgram::query()->whereKey($value)->where(fn ($query) => $query->whereNull('archived_at')->orWhereIn('id', $heldOnDuty))->doesntExist()) {
                        $fail('validation.exists')->translate();
                    }
                },
            ],
            'user_changes.*.study_degrees' => ['bail', 'nullable', 'array', 'list', $distinct],
            'user_changes.*.study_degrees.*' => ['required', Rule::enum(DegreeEnum::class)->except(DegreeEnum::OTHER)],
            'user_changes.*.study_program_note' => 'nullable|array:lt,en',
            'user_changes.*.study_program_note.lt' => 'nullable|string|max:100',
            'user_changes.*.study_program_note.en' => 'nullable|string|max:100',
            ...$this->termPhotoRules('user_changes.*.', $this->photoPerson(...), $duty),
            'new_users' => 'nullable|array',
            'new_users.*.name' => 'required|string|max:255',
            'new_users.*.email' => ['nullable', 'email', UniqueAmongTrashed::of('users', 'email')],
            'new_users.*.phone' => 'nullable|string|max:50',
            'new_users.*.temp_id' => 'required|string',
            ...$this->personPhotoRules('new_users.*.profile_photo_media', null),
        ];
    }

    private function photoPerson(string $attribute): ?User
    {
        [, $index] = explode('.', $attribute);
        $id = $this->input("user_changes.{$index}.user_id");

        return is_string($id) ? User::find($id) : null;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'new_users.*.name' => __('Vardas ir pavardė'),
            'new_users.*.email' => __('El. paštas'),
            'new_users.*.phone' => __('Telefonas'),
        ];
    }

    public function actingTenantId(): ?int
    {
        /** @var Duty $duty */
        $duty = $this->route('duty');

        if ($this->filled('tenant_id')) {
            return $this->integer('tenant_id');
        }

        if ($this->user()->can('update', $duty)) {
            return null;
        }

        $adminTenantIds = app(ModelAuthorizer::class)->tenants($this->user(), 'duties.update.padalinys')->pluck('id');
        $tenantId = $adminTenantIds->intersect($duty->assignableTenants->modelKeys())->first();

        return $tenantId === null ? null : (int) $tenantId;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->sometimes(
            'user_changes.*.end_date',
            'after_or_equal:user_changes.*.start_date',
            fn (Fluent $input, mixed $change) => $change instanceof Fluent
                && $change->get('action') === 'add' && filled($change->get('start_date')),
        );

        $validator->sometimes(
            ['user_changes.*.photo_media', 'user_changes.*.curator_lead_photo_media'],
            'missing',
            function (Fluent $input, mixed $change): bool {
                if (! $change instanceof Fluent) {
                    return false;
                }

                $userId = $change->get('user_id');

                return $change->get('action') !== 'add' || (is_string($userId) && str_starts_with($userId, 'new-'));
            },
        );

        $validator->after(function (Validator $v): void {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $changes = collect($v->validated()['user_changes']);
            if ($changes->contains('action', 'add')) {
                $this->validateQuota($v);
            }
        });
    }

    private function validateQuota(Validator $v): void
    {
        /** @var Duty $duty */
        $duty = $this->route('duty');

        if ($this->user()->can('update', $duty) || ($tenantId = $this->actingTenantId()) === null) {
            return;
        }

        $assignments = app(DutyAssignmentService::class);
        $quota = $assignments->tenantQuota($duty, $tenantId);

        if ($quota === null) {
            return;
        }

        $added = [];
        $windows = [];
        $removalLastDays = [];
        $editedRowIds = [];
        foreach ($v->validated()['user_changes'] as $change) {
            $userId = $change['user_id'];
            if ($change['action'] === 'remove') {
                $removalLastDays[strtolower($userId)] = DutiableQuotaPeriods::removalLastDay($change['end_date'] ?? null);

                continue;
            }

            $existing = ! isset($change['start_date'])
                ? $assignments->wizardTermToEdit($duty, $userId, $tenantId, $change['term_id'] ?? null)
                : null;
            $end = array_key_exists('end_date', $change) ? $change['end_date'] : $existing?->end_date?->toDateString();
            $start = $change['start_date'] ?? $existing?->start_date->toDateString()
                ?? $assignments->newTermStartDate($duty, $userId, $tenantId);
            $period = DutiableQuotaPeriods::dates($start, $end);
            $added[] = ['user_id' => $userId, ...$period, 'ex_officio' => false];
            if ($existing !== null) {
                $editedRowIds[] = $existing->id;
                $windows = [...$windows, ...$assignments->addedSeatPeriods($existing, null, $end, $tenantId)];
            } else {
                $windows[] = $period;
            }
        }

        if ($windows !== [] && $assignments->exceedsTenantQuota($duty, $tenantId, $quota, $added, $windows, $removalLastDays, $editedRowIds)) {
            $v->errors()->add('user_changes', __('dutiables.assign.quota_exceeded', ['quota' => $quota]));
        }
    }
}
