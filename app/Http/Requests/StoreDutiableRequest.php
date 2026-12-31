<?php

namespace App\Http\Requests;

use App\Actions\Dutiables\AssignBaseTerm;
use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Http\Requests\Concerns\HasImageValidation;
use App\Http\Requests\Concerns\ValidatesQuotaTenant;
use App\Models\Duty;
use App\Models\User;
use App\Policies\DutyPolicy;
use App\Rules\SoftDeleteRules;
use App\Rules\UniqueAmongTrashed;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Archive\ArchiveLock;
use App\Support\Dutiables\DutiableQuotaPeriods;
use App\Support\Dutiables\StudyScopeKey;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDutiableRequest extends FormRequest
{
    use HasImageValidation;
    use ValidatesQuotaTenant;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $duty = $this->duty();

        if ($duty === null || is_array($this->input('user_id'))) {
            return false;
        }

        ArchiveLock::authorize($duty);

        // A person created here belongs to no tenant yet, so only the duty side can be checked.
        if ($this->isCreatingMember()) {
            return $this->user()->can('create', User::class)
                && app(DutyPolicy::class)->managePeople($this->user(), $duty);
        }

        $targetUser = $this->model('user_id', User::class);

        return app(DutyPolicy::class)->managePeople($this->user(), $duty, $targetUser);
    }

    public function isCreatingMember(): bool
    {
        return ! $this->filled('user_id') && $this->filled('new_user.name');
    }

    #[\Override]
    protected function prepareForValidation(): void
    {
        $data = [
            'start_date' => $this->filled('start_date')
                ? Carbon::parse($this->input('start_date'))->format('Y-m-d')
                : now()->format('Y-m-d'),
        ];

        if ($this->filled('end_date')) {
            $data['end_date'] = Carbon::parse($this->input('end_date'))->format('Y-m-d');
        }

        $this->merge($data);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'duty_id' => ['required', 'ulid', SoftDeleteRules::existsOpen('duties')],
            'user_id' => ['required_without:new_user', 'nullable', 'ulid', Rule::exists('users', 'id')->withoutTrashed()],
            'new_user' => ['nullable', 'array'],
            'new_user.name' => ['required_with:new_user', 'string', 'max:255'],
            // Former members are often recorded without a known address.
            'new_user.email' => ['nullable', 'email', UniqueAmongTrashed::of('users', 'email')],
            'new_user.phone' => ['nullable', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'add_base_term' => ['sometimes', 'boolean'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'languages' => ['nullable', 'array', 'list'],
            'languages.*' => ['required', 'distinct', Rule::enum(StudyLanguage::class)->only(StudyLanguage::mentoring())],
            'study_program_ids' => ['nullable', 'array', 'list', 'max:20'],
            'study_program_ids.*' => ['required', 'ulid', 'distinct:ignore_case', SoftDeleteRules::existsOpen('study_programs')],
            'study_degrees' => ['nullable', 'array', 'list'],
            'study_degrees.*' => ['required', 'distinct', Rule::enum(DegreeEnum::class)->only(DegreeEnum::wholeLevels())],
            'study_program_note' => ['nullable', 'array'],
            'study_program_note.lt' => ['nullable', 'string', 'max:100'],
            'study_program_note.en' => ['nullable', 'string', 'max:100'],
            'additional_email' => ['nullable', 'email'],
            ...$this->termPhotoRules('', $this->model('user_id', User::class), $this->duty()),
            'description' => ['nullable', 'array'],
            'description.lt' => ['nullable', 'string'],
            'description.en' => ['nullable', 'string'],
            'use_original_duty_name' => ['nullable', 'boolean'],
            'tenant_id' => $this->quotaTenantRules($this->duty()),
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [
            function (Validator $v): void {
                if ($v->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->isCreatingMember() && $this->overlapsExistingTerm()) {
                    $v->errors()->add('user_id', __('dutiables.assign.already_assigned'));

                    return;
                }

                $this->validateTenantQuota($v);

                if ($v->errors()->isEmpty()) {
                    $this->sendAssignmentOptions();
                }
            },
        ];
    }

    private function sendAssignmentOptions(): void
    {
        $duty = $this->duty();
        if (! $this->isPrecognitive() || ! $this->headers->has('Precognition-Validate-Only') || $duty === null) {
            return;
        }

        $member = $this->model('user_id', User::class);
        if ($member === null && ! $this->isCreatingMember()) {
            return;
        }

        $options = AssignBaseTerm::preview($duty, $member, $this->user(), $this->input('start_date'), $this->input('end_date'));
        abort(204, headers: [
            'Precognition-Success' => 'true',
            'Duty-Assignment-Options' => json_encode($options, JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * The tenant a cross-tenant admin assigns the member *for* (or the one an `assignQuota` holder
     * chose), or null for an ordinary seat. Delegated seats must carry the tenant, otherwise the
     * owning tenant's next duty save reads them as its own.
     */
    public function delegatedTenantId(): ?int
    {
        $duty = $this->duty();

        if ($this->choosesQuotaTenant()) {
            return $this->filled('tenant_id') ? (int) $this->input('tenant_id') : null;
        }

        if ($duty === null) {
            return null;
        }

        $member = $this->model('user_id', User::class);
        if ($member === null && ! $this->isCreatingMember()) {
            return null;
        }

        return app(DutyPolicy::class)->delegatedTenantId($this->user(), $duty, $member);
    }

    public function choosesQuotaTenant(): bool
    {
        return $this->has('tenant_id') && $this->canAssignQuota($this->duty());
    }

    private function duty(): ?Duty
    {
        return once(fn () => $this->model('duty_id', Duty::class));
    }

    private function overlapsExistingTerm(): bool
    {
        $duty = $this->duty();
        if ($duty === null) {
            return false;
        }

        return app(DutyAssignmentService::class)->hasConflictingOverlap(
            $duty,
            (string) $this->input('user_id'),
            $this->delegatedTenantId(),
            (string) $this->input('start_date'),
            $this->input('end_date'),
            StudyScopeKey::forAttributes($this->only(['study_program_ids', 'study_degrees', 'study_program_note'])),
        );
    }

    private function validateTenantQuota(Validator $validator): void
    {
        $duty = $this->duty();
        $tenantId = $this->delegatedTenantId();

        // Whoever picks the quota tenant by hand, or owns the duty, may knowingly go over it, e.g. during a handover.
        if ($duty === null || $tenantId === null || $this->choosesQuotaTenant() || $this->user()->can('update', $duty)
            || ($this->filled('end_date') && Carbon::parse($this->input('end_date'))->lt(today()))) {
            return;
        }

        $assignments = app(DutyAssignmentService::class);
        $quota = $assignments->tenantQuota($duty, $tenantId);

        $period = DutiableQuotaPeriods::dates($this->input('start_date'), $this->input('end_date'));
        $seat = ['user_id' => $this->input('user_id') ?? '', ...$period, 'ex_officio' => false];
        if ($quota !== null && $assignments->exceedsTenantQuota($duty, $tenantId, $quota, [$seat], [$period])) {
            $validator->errors()->add('user_id', __('dutiables.assign.quota_exceeded', ['quota' => $quota]));
        }
    }
}
