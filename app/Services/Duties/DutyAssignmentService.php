<?php

namespace App\Services\Duties;

use App\Actions\Dutiables\AssignBaseTerm;
use App\Actions\Responsibilities\AuthorizeDutyAssignment;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Policies\DutyPolicy;
use App\Support\Archive\ArchiveLock;
use App\Support\Dutiables\DutiablePeriods;
use App\Support\Dutiables\DutiableQuotaPeriods;
use App\Support\Dutiables\DutyAssignmentActor;
use App\Support\Dutiables\StudyScopeKey;
use App\Support\MorphMap;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @phpstan-import-type Period from DutiablePeriods
 * @phpstan-import-type Seat from DutiableQuotaPeriods
 */
class DutyAssignmentService
{
    /** @var array<string, Closure>|null */
    private static ?array $membershipAudits = null;

    /** Called inside a transaction so closure and automatic assignment serialize on the same institutions. */
    public function lockExOfficioContext(Dutiable $source, Duty $target): bool
    {
        $sourceInstitutionId = Duty::withTrashed()->whereKey($source->duty_id)->value('institution_id');
        $institutions = Institution::withTrashed()->whereIn('id', [$sourceInstitutionId, $target->institution_id])
            ->orderBy('id')->lockForUpdate()->get();
        $source->refresh();

        return ! $source->ended_by_institution_deactivation
            && $target->archived_at === null
            && $institutions->firstWhere('id', $sourceInstitutionId)?->isArchived() === false
            && $institutions->firstWhere('id', $target->institution_id)?->isArchived() === false;
    }

    /** @return Builder<Dutiable> */
    public function manualTerms(string $dutyId, string $userId, ?int $tenantId): Builder
    {
        return $this->manualDutyTerms($dutyId, $tenantId)->where('dutiable_id', $userId);
    }

    /** @return Builder<Dutiable> */
    private function manualDutyTerms(string $dutyId, ?int $tenantId): Builder
    {
        $query = Dutiable::query()
            ->where('duty_id', $dutyId)
            ->where('dutiable_type', MorphMap::alias(User::class))
            ->whereNull('via_dutiable_id');

        return $tenantId === null ? $query->whereNull('tenant_id') : $query->where('tenant_id', $tenantId);
    }

    /** @param array<string, mixed> $attributes */
    public function startTerm(Duty $duty, string $userId, ?int $tenantId, array $attributes = [], bool $audit = true, string $dateAttribute = 'end_date', ?User $actor = null): Dutiable
    {
        return DB::transaction(function () use ($duty, $userId, $tenantId, $attributes, $audit, $dateAttribute, $actor): Dutiable {
            $this->lockDuty($duty);
            // The duty may have been trashed while this write waited for the lock.
            if (! Duty::query()->whereKey($duty->id)->exists()) {
                throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.duty_deleted')]);
            }
            if ($actor !== null) {
                ArchiveLock::authorize($duty->refresh());
            }

            unset($attributes['assignment_origin']);
            $attributes['start_date'] = isset($attributes['start_date'])
                ? Carbon::parse($attributes['start_date'])->toDateString()
                : $this->newTermStartDate($duty, $userId, $tenantId, lock: true);
            $end = isset($attributes['end_date']) ? Carbon::parse($attributes['end_date'])->toDateString() : null;

            $this->validateDateOrder($attributes['start_date'], $end, $dateAttribute);

            if ($this->hasConflictingOverlap(
                $duty, $userId, $tenantId, $attributes['start_date'], $end,
                StudyScopeKey::forAttributes($attributes), lock: true,
            )) {
                throw ValidationException::withMessages(['user_id' => __('dutiables.assign.already_assigned')]);
            }

            $create = fn (): Dutiable => Dutiable::create([
                ...$attributes,
                'end_date' => $end,
                'duty_id' => $duty->id,
                'dutiable_type' => MorphMap::alias(User::class),
                'dutiable_id' => $userId,
                'tenant_id' => $tenantId,
                'via_dutiable_id' => null,
            ]);

            return DutyAssignmentActor::as($actor, fn () => $audit
                ? $this->auditMemberships(collect([$duty]), User::whereKey($userId)->get(), $create)
                : $create());
        });
    }

    /** @return Collection<string, Institution> */
    public function lockDuty(Duty $duty): Collection
    {
        return $this->lockDuties(collect([$duty]));
    }

    /**
     * @param  Collection<int, Duty>  $duties
     * @return Collection<string, Institution>
     */
    public function lockDuties(Collection $duties, array $additionalInstitutionIds = []): Collection
    {
        $dutyIds = $duties->pluck('id')->unique()->all();
        $targetsQuery = Duty::query()->whereHas('exOfficioSourceDuties', fn ($query) => $query->whereKey($dutyIds));
        $targets = $targetsQuery->get(array_values($targetsQuery->qualifyColumns(['id', 'institution_id'])));
        $context = $duties->concat($targets);

        $institutions = Institution::withTrashed()->whereKey($context->pluck('institution_id')->concat($additionalInstitutionIds)->unique()->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        Duty::withTrashed()->whereKey($context->pluck('id')->unique()->all())
            ->orderBy('id')->lockForUpdate()->get();

        return $institutions;
    }

    /**
     * @param  Collection<int, Duty>  $duties
     * @param  Collection<int, User>  $members
     */
    public function auditMemberships(Collection $duties, Collection $members, Closure $mutation, ?User $actor = null): mixed
    {
        return DutyAssignmentActor::as($actor, fn () => $this->batchMembershipAudits(function () use ($duties, $members, $mutation): mixed {
            foreach ($duties as $duty) {
                self::$membershipAudits['duty:'.$duty->id] ??= $duty->prepareRelationAudit('current_or_upcoming_users');
            }

            foreach ($members as $member) {
                self::$membershipAudits['user:'.$member->id] ??= $member->prepareRelationAudit('current_or_upcoming_duties');
            }

            return $mutation();
        }));
    }

    /** Keep the first snapshot and actor per subject until the outer write succeeds. */
    public function batchMembershipAudits(Closure $mutation): mixed
    {
        if (self::$membershipAudits !== null) {
            return $mutation();
        }

        self::$membershipAudits = [];

        try {
            $result = $mutation();
            $audits = self::$membershipAudits;
        } finally {
            self::$membershipAudits = null;
        }

        array_walk($audits, static function (Closure $finish): void {
            $finish();
        });

        return $result;
    }

    public function validateTermMove(Dutiable $row, Duty $source, Duty $target, ?string $startDate, ?string $endDate, ?int $tenantId, User $actor, bool $explicitTenant, ?string $scopeKey = null): ?int
    {
        if ($row->via_dutiable_id !== null) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.move_ex_officio')]);
        }
        if ($row->ended_by_institution_deactivation) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.move_closed_period')]);
        }

        $institution = $target->archiveInstitution;
        if ($target->trashed() || $institution === null || $institution->trashed()) {
            throw ValidationException::withMessages(['duty_id' => __('dutiables.assign.duty_deleted')]);
        }
        if ($target->isArchived()) {
            throw ValidationException::withMessages(['duty_id' => __('forms.helpers.institution_assignment_closed')]);
        }

        $policy = app(DutyPolicy::class);
        $member = $row->user;
        abort_unless($policy->managePeople($actor, $source, $member) && $policy->managePeople($actor, $target, $member), 403);
        AuthorizeDutyAssignment::execute($actor, $source, $row->dutiable_id);
        AuthorizeDutyAssignment::execute($actor, $target, $row->dutiable_id);

        $tenantId = $this->movedTenant($target, $member, $actor, $tenantId, $explicitTenant);

        $this->validateTermEdit($row, $startDate, $endDate, $tenantId, 'duty_id', $target->id, $scopeKey);
        AssignBaseTerm::requireCoverageForMove($row, $target, $startDate ?? $row->start_date->toDateString(), $endDate);
        AssignBaseTerm::requireNestedCoverageWithout($row);

        return $tenantId;
    }

    /** The term keeps its padalinys when the target duty offers it, else takes one the actor may assign there. */
    private function movedTenant(Duty $target, ?User $member, User $actor, ?int $tenantId, bool $explicitTenant): ?int
    {
        $policy = app(DutyPolicy::class);
        $ownsTarget = $actor->can('update', $target);
        $sharedTenants = $ownsTarget ? collect() : $policy->sharedAssignableTenantIds($actor, $target);
        $memberTenants = $ownsTarget ? collect() : ($member?->current_or_upcoming_tenants()->pluck('tenants.id') ?? collect());
        $eligibleTenants = $sharedTenants->intersect($memberTenants);
        $offeredTenants = $target->assignableTenants()->newPivotQuery()->lockForUpdate()->pluck('tenant_id')->map(fn ($id): int => (int) $id);

        if ($explicitTenant) {
            if ($tenantId !== null && ! $offeredTenants->contains($tenantId)) {
                throw ValidationException::withMessages(['tenant_id' => __('validation.in', ['attribute' => __('forms.fields.tenant')])]);
            }
        } elseif (! $offeredTenants->contains($tenantId) || (! $ownsTarget && ! $eligibleTenants->contains($tenantId))) {
            $delegateTenant = $eligibleTenants->intersect($offeredTenants)->first();
            $tenantId = $delegateTenant === null ? null : (int) $delegateTenant;
        }
        abort_unless($ownsTarget || ($tenantId !== null && $eligibleTenants->contains($tenantId)), 403);

        return $tenantId;
    }

    public function validateTermEdit(Dutiable $row, ?string $startDate, ?string $endDate, ?int $tenantId, string $attribute, ?string $targetDutyId = null, ?string $scopeKey = null): void
    {
        $start = $startDate === null ? $row->start_date->toDateString() : Carbon::parse($startDate)->toDateString();
        $end = $endDate === null ? null : Carbon::parse($endDate)->toDateString();
        $this->validateDateOrder($start, $end, $attribute);

        if ($row->via_dutiable_id !== null || ($targetDutyId === null && $row->dutiable_type !== MorphMap::alias(User::class))) {
            return;
        }

        $duty = $targetDutyId !== null ? Duty::withTrashed()->find($targetDutyId) : $row->duty;
        $allowsConcurrent = $duty?->allowsConcurrentTerms() ?? false;
        $terms = $targetDutyId === null
            ? $this->manualTerms($row->duty_id, $row->dutiable_id, $tenantId)
            : Dutiable::query()->where('duty_id', $targetDutyId)->where('dutiable_type', $row->dutiable_type)->where('dutiable_id', $row->dutiable_id);

        $query = $terms->whereKeyNot($row->id)->overlapping($start, $end)->lockForUpdate();
        if (! $allowsConcurrent) {
            if ($query->first(['id']) !== null) {
                throw ValidationException::withMessages([$attribute => __('dutiables.assign.already_assigned')]);
            }

            return;
        }

        $incomingScope = $scopeKey ?? StudyScopeKey::forTerm($row);
        if ($query->with('studyPrograms')->get()->contains(fn (Dutiable $existing): bool => StudyScopeKey::forTerm($existing) === $incomingScope)) {
            throw ValidationException::withMessages([$attribute => __('dutiables.assign.already_assigned')]);
        }
    }

    /**
     * Checks whether a manual term in [$start, $end] collides with an existing manual term.
     * Study-programme-grouped duties allow concurrent terms as long as their study scope or note differs.
     */
    public function hasConflictingOverlap(Duty $duty, string $userId, ?int $tenantId, string $start, ?string $end, ?string $scopeKey = null, ?string $ignoreId = null, bool $lock = false): bool
    {
        $query = $this->manualTerms($duty->id, $userId, $tenantId)
            ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
            ->overlapping($start, $end);

        if ($lock) {
            $query->lockForUpdate();
        }

        if (! $duty->allowsConcurrentTerms()) {
            return $query->first(['id']) !== null;
        }

        $targetScope = $scopeKey ?? StudyScopeKey::forAttributes([]);

        return $query->with('studyPrograms')->get()
            ->contains(fn (Dutiable $existing): bool => StudyScopeKey::forTerm($existing) === $targetScope);
    }

    private function validateDateOrder(string $startDate, ?string $endDate, string $attribute): void
    {
        if ($endDate !== null && $endDate < $startDate) {
            throw ValidationException::withMessages([
                $attribute => __('validation.after_or_equal', [
                    'attribute' => __('forms.fields.duty_end_date'),
                    'date' => __('forms.fields.duty_start_date'),
                ]),
            ]);
        }
    }

    /** @return Builder<Dutiable> */
    private function quotaSeats(Duty $duty): Builder
    {
        return self::quotaSeatQuery()->where('duty_id', $duty->id);
    }

    /** @return Builder<Dutiable> */
    private static function quotaSeatQuery(): Builder
    {
        return Dutiable::query()->notEnded()
            ->where('dutiable_type', MorphMap::alias(User::class))->whereNotNull('tenant_id')
            ->whereIn('dutiable_id', User::query()->select('id'));
    }

    /**
     * @param  list<string>  $dutyIds
     * @param  list<int>  $tenantIds
     * @return \Illuminate\Database\Eloquent\Collection<int, Dutiable>
     */
    public static function quotaSeatRows(array $dutyIds, array $tenantIds): \Illuminate\Database\Eloquent\Collection
    {
        return self::quotaSeatQuery()->whereIn('duty_id', $dutyIds)->whereIn('tenant_id', $tenantIds)
            ->get(['duty_id', 'tenant_id', 'dutiable_id', 'via_dutiable_id', 'start_date', 'end_date']);
    }

    /** @return Collection<int, int> */
    public function occupiedTenantSeats(Duty $duty): Collection
    {
        return $this->quotaSeats($duty)->selectRaw('tenant_id, count(distinct dutiable_id) as seats')
            ->groupBy('tenant_id')->pluck('seats', 'tenant_id');
    }

    /**
     * @param  list<Seat>|null  $addedSeats  Null reads the written seats under the duty lock.
     * @param  list<Period>  $windows
     * @param  array<string, string>  $removalLastDays
     * @param  list<string>  $editedRowIds
     */
    public function exceedsTenantQuota(Duty $duty, int $tenantId, int $quota, ?array $addedSeats, array $windows, array $removalLastDays = [], array $editedRowIds = []): bool
    {
        $query = $this->quotaSeats($duty)->where('tenant_id', $tenantId);
        $rows = ($addedSeats === null ? $query->lockForUpdate() : $query)
            ->get(['id', 'dutiable_id', 'via_dutiable_id', 'start_date', 'end_date']);

        $seats = $addedSeats ?? [];
        foreach ($rows as $row) {
            if (in_array($row->id, $editedRowIds, true)) {
                continue;
            }

            $seat = DutiableQuotaPeriods::seat($row);
            $lastDay = $removalLastDays[strtolower($seat['user_id'])] ?? null;
            if ($lastDay !== null && ! $seat['ex_officio']) {
                if ($lastDay < $seat['start_date']) {
                    continue;
                }
                $seat['end_date'] = min($lastDay, $seat['end_date'] ?? $lastDay);
            }
            $seats[] = $seat;
        }

        return DutiableQuotaPeriods::peak($seats, $windows) > $quota;
    }

    public function tenantQuota(Duty $duty, int $tenantId): ?int
    {
        $quota = $duty->assignableTenants->find($tenantId)?->getAttribute('pivot')?->quota;

        return $quota === null ? null : (int) $quota;
    }

    /** @param list<Period> $windows */
    public function enforceTenantQuota(Duty $duty, ?int $tenantId, ?User $actor, string $attribute, array $windows): void
    {
        if ($windows === [] || $tenantId === null || $actor === null || $actor->can('update', $duty)) {
            return;
        }

        $quota = $duty->assignableTenants()->newPivotQuery()->where('tenant_id', $tenantId)->lockForUpdate()->value('quota');
        if ($quota !== null && $this->exceedsTenantQuota($duty, $tenantId, (int) $quota, null, $windows)) {
            throw ValidationException::withMessages([$attribute => __('dutiables.assign.quota_exceeded', ['quota' => $quota])]);
        }
    }

    /** @return list<Period> */
    public function addedSeatPeriods(Dutiable $row, ?string $startDate, ?string $endDate, ?int $tenantId, ?string $targetDutyId = null): array
    {
        if ($tenantId === null || $row->via_dutiable_id !== null || $row->dutiable_type !== MorphMap::alias(User::class)) {
            return [];
        }

        $after = DutiableQuotaPeriods::dates($startDate ?? $row->start_date->toDateString(), $endDate);

        if ($targetDutyId !== null && $after['end_date'] !== null && $after['end_date'] < today()->toDateString()) {
            return [];
        }

        return $targetDutyId !== null || $row->tenant_id !== $tenantId
            ? [$after]
            : DutiableQuotaPeriods::addedDays(DutiablePeriods::dates($row), $after);
    }

    public function wizardTermToEdit(Duty $duty, string $userId, ?int $tenantId, ?string $termId, bool $lock = false): ?Dutiable
    {
        $query = $this->manualTerms($duty->id, $userId, $tenantId)->notEnded()
            ->when($termId !== null, fn ($terms) => $terms->whereKey($termId))
            ->orderBy('start_date')->orderBy('id');

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    /** @param Builder<Dutiable> $query */
    public function endTerms(Builder $query, DateTimeInterface|string|null $endDate = null, string $attribute = 'end_date', ?User $actor = null): void
    {
        $lastDay = DutiableQuotaPeriods::removalLastDay($endDate);
        $terms = $query->orderBy('id')->lockForUpdate()->get();

        foreach ($terms as $term) {
            if ($term->start_date->toDateString() > $lastDay) {
                DutyAssignmentActor::as($actor, fn () => $term->delete());
            } elseif ($term->end_date === null || $term->end_date->toDateString() > $lastDay) {
                $this->validateTermEdit($term, null, $lastDay, $term->tenant_id, $attribute);
                // Every caller logs the member leaving; only a later last day is a fact of its own.
                if ($lastDay < today()->toDateString()) {
                    $term->disableLogging();
                }
                DutyAssignmentActor::as($actor, fn () => $term->update(['end_date' => $lastDay]));
            }
        }
    }

    /** @param list<string> $userIds */
    public function syncRepresentatives(Duty $duty, array $userIds, ?int $tenantId = null, ?User $actor = null, string $quotaAttribute = 'user_ids'): void
    {
        DB::transaction(function () use ($duty, $userIds, $tenantId, $actor, $quotaAttribute): void {
            $this->lockDuty($duty);
            $currentUserIds = $this->manualDutyTerms($duty->id, $tenantId)->notEnded()->lockForUpdate()->pluck('dutiable_id')->all();
            $toRemove = array_unique(array_diff($currentUserIds, $userIds));
            $toAdd = array_unique(array_diff($userIds, $currentUserIds));

            if (($assignmentActor = $actor ?? DutyAssignmentActor::current()) !== null) {
                foreach ($toAdd as $userId) {
                    AuthorizeDutyAssignment::execute($assignmentActor, $duty, (string) $userId);
                }
            }

            $members = User::whereKey([...$toRemove, ...$toAdd])->get();
            $windows = $this->auditMemberships(collect([$duty]), $members, function () use ($duty, $toRemove, $toAdd, $tenantId): array {
                foreach ($toRemove as $userId) {
                    $this->endTerms($this->manualTerms($duty->id, $userId, $tenantId)->notEnded());
                }

                $windows = [];
                foreach ($toAdd as $userId) {
                    $windows[] = DutiablePeriods::dates($this->startTerm($duty, $userId, $tenantId, audit: false));
                }

                return $windows;
            }, actor: $actor);

            $this->enforceTenantQuota($duty, $tenantId, $actor, $quotaAttribute, $windows);
        });
    }

    /**
     * @param  list<array{tenant_id: int, quota?: int|null, user_ids?: list<string>|null}>  $items
     */
    public function syncTenantRepresentatives(Duty $duty, array $items, ?User $actor): void
    {
        foreach ($items as $index => $item) {
            if (array_key_exists('user_ids', $item)) {
                $this->syncRepresentatives($duty, $item['user_ids'] ?? [], (int) $item['tenant_id'], $actor, "assignable_tenants.$index.user_ids");
            }
        }
    }

    public function newTermStartDate(Duty $duty, string $userId, ?int $tenantId, bool $lock = false): string
    {
        $query = Dutiable::query()->where('duty_id', $duty->id)
            ->where('dutiable_type', MorphMap::alias(User::class))->where('dutiable_id', $userId)
            ->when($tenantId === null, fn ($query) => $query->whereNull('tenant_id'), fn ($query) => $query->where('tenant_id', $tenantId))
            ->whereNotNull('end_date')->orderByDesc('end_date');
        $lastEnd = ($lock ? $query->lockForUpdate() : $query)->value('end_date');
        $start = today()->toDateString();

        // The end date is inclusive, so a returning member's new period must start after it (closures included).
        return $lastEnd === null ? $start : max($start, Carbon::parse($lastEnd)->addDay()->toDateString());
    }

    /** @param Builder<Dutiable> $query */
    public function endDateDutiables(Builder $query, DateTimeInterface|string $endDate, bool $institutionDeactivation = false): void
    {
        DB::transaction(function () use ($query, $endDate, $institutionDeactivation): void {
            $lastDay = Carbon::parse($endDate)->toDateString();
            $terms = $query->get();
            foreach ($terms as $dutiable) {
                $this->validateDateOrder($dutiable->start_date->toDateString(), $lastDay, 'end_date');
                if ($institutionDeactivation) {
                    $dutiable->forceFill(['ended_by_institution_deactivation' => true]);
                }
                $dutiable->update(['end_date' => $lastDay]);
            }
        });
    }

    /**
     * @param  list<array{tenant_id: int, quota?: int|null, user_ids?: list<string>|null}>  $items
     * @return array<int, array{quota: int|null}>
     */
    public function buildAssignableTenantsSync(array $items): array
    {
        $sync = [];
        foreach ($items as $item) {
            $sync[$item['tenant_id']] = ['quota' => $item['quota'] ?? null];
        }

        return $sync;
    }
}
