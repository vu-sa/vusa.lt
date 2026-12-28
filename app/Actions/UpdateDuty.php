<?php

namespace App\Actions;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Actions\Dutiables\SyncExOfficioTargets;
use App\Actions\Duties\ChooseBaseDuty;
use App\Actions\Duties\SplitDutyHistory;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Rules\SoftDeleteRules;
use App\Rules\WithinAuthorizedTenantScope;
use App\Services\Duties\DutyAssignmentService;
use App\Services\ModelAuthorizer;
use App\Support\Activity\RelationLog;
use App\Support\Archive\ArchiveLock;
use App\Support\Dutiables\DutyAssignmentActor;
use App\Support\MorphMap;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UpdateDuty
{
    public function __construct(private readonly DutyAssignmentService $assignments) {}

    /**
     * @param array{name: array<string, string|null>|string, institution_id: string, places_to_occupy?: int|string|null, contacts_grouping: string,
     *     base_duty_id?: string|null, description?: array<string, string|null>|string|null, email?: string|null, current_users?: list<string>|null,
     *     types?: list<int>|null, ex_officio_target_duty_ids?: list<string>|null, assignable_tenants?: list<array{tenant_id: int, quota?: int|null, user_ids?: list<string>|null}>|null,
     *     former_names?: list<array{name: array<string, string|null>, used_until: string}>|null,
     *     history?: 'move'|'split'|null, effective_on?: string|null} $data
     */
    public function execute(Duty $duty, array $data, ?User $actor = null): void
    {
        DB::transaction(function () use ($duty, $data, $actor): void {
            $relatedDuties = Duty::query()->whereKey($data['ex_officio_target_duty_ids'] ?? [])
                ->orWhereHas('exOfficioTargetDuties', fn ($query) => $query->whereKey($duty->id))->get();
            $institutions = $this->assignments->lockDuties($relatedDuties->push($duty), [$data['institution_id']]);
            $institution = $institutions->get($data['institution_id']);
            if ($institution === null || $institution->trashed()) {
                throw ValidationException::withMessages(['institution_id' => __('validation.exists', ['attribute' => __('forms.field_models.institution')])]);
            }

            $duty->refreshForUpdate();
            if ($actor !== null) {
                ArchiveLock::authorize($duty);
            }
            $previousInstitutionId = $duty->institution_id;
            $institutionChanged = $previousInstitutionId !== $data['institution_id'];
            if ($institutionChanged && $actor === null) {
                throw ValidationException::withMessages(['institution_id' => __('validation.outside_tenant_scope')]);
            }
            Validator::make($data, [
                'institution_id' => [
                    'bail', 'required', 'ulid', $actor === null ? Rule::exists('institutions', 'id')->withoutTrashed() : SoftDeleteRules::existsOpen('institutions'),
                    ...($institutionChanged ? [new WithinAuthorizedTenantScope(Institution::class, 'duties.update.padalinys', $actor)] : []),
                ],
            ])->validate();

            $authorizer = app(ModelAuthorizer::class);
            $editableTenantIds = $actor !== null && ! $authorizer->allows($actor, 'duties.update.*')
                ? $authorizer->tenants($actor, 'duties.update.padalinys')->modelKeys()
                : null;

            $duty->update(Arr::only($data, ['name', 'description', 'email', 'places_to_occupy', 'contacts_grouping']));

            if (array_key_exists('former_names', $data)) {
                RelationLog::around($duty, 'formerNames', fn (): array => self::formerNameLabels($duty), fn () => $this->syncFormerNames($duty, $data['former_names'] ?? []));
            }

            $duty->institution()->dissociate();
            $duty->institution()->associate($data['institution_id']);
            ChooseBaseDuty::apply($duty, $data);
            $duty->save();

            $duty->syncAudited('types', [
                ...($data['types'] ?? []),
                ...$duty->types()->onlyTrashed()->pluck('duty_types.id')->all(),
            ]);

            DutyAssignmentActor::as($actor, fn () => $this->assignments->batchMembershipAudits(
                fn () => $this->syncMemberships($duty, $data, $editableTenantIds, $actor, $institutionChanged),
            ));

            if ($institutionChanged && ($data['history'] ?? null) === 'split') {
                app(SplitDutyHistory::class)->execute($duty, $institutions->get($previousInstitutionId), CarbonImmutable::parse($data['effective_on']), $actor);
            }
        });
    }

    private function syncMemberships(Duty $duty, array $data, ?array $editableTenantIds, ?User $actor, bool $institutionChanged): void
    {
        if (isset($data['current_users'])) {
            $this->assignments->syncRepresentatives($duty, $data['current_users'], actor: $actor);
        }

        $targetIds = array_values(array_filter($data['ex_officio_target_duty_ids'] ?? []));
        SyncExOfficioTargets::execute($duty, $targetIds);

        $tenantIdsChanged = $this->syncAssignableTenants($duty, $data['assignable_tenants'] ?? [], $editableTenantIds, $actor);

        if ($institutionChanged || $tenantIdsChanged) {
            ReconcileExOfficioSeats::forDuty($duty);
        }

    }

    /**
     * @param  list<array{tenant_id: int|string, quota?: int|string|null, user_ids?: list<string>|null}>  $rows
     * @param  list<int>|null  $editableTenantIds
     */
    private function syncAssignableTenants(Duty $duty, array $rows, ?array $editableTenantIds, ?User $actor): bool
    {
        $previousTenantIds = $duty->assignableTenants()->pluck('tenants.id')->all();

        if ($editableTenantIds !== null) {
            $previousTenantIds = array_intersect($previousTenantIds, $editableTenantIds);
            $rows = array_values(array_filter($rows, fn (array $row) => in_array((int) $row['tenant_id'], $editableTenantIds, true)));
        }

        $newTenantIds = array_column($rows, 'tenant_id');
        $removedTenantIds = array_diff($previousTenantIds, $newTenantIds);

        if ($removedTenantIds !== []) {
            $terms = Dutiable::query()
                ->where('duty_id', $duty->id)
                ->where('dutiable_type', MorphMap::alias(User::class))
                ->whereIn('tenant_id', $removedTenantIds)
                ->whereNull('via_dutiable_id')
                ->notEnded();
            $members = User::whereKey($terms->pluck('dutiable_id')->unique()->all())->get();
            $this->assignments->auditMemberships(collect([$duty]), $members, fn () => $this->assignments->endTerms($terms));
        }

        RelationLog::around($duty, 'assignableTenants', fn (): array => self::quotaLabels($duty), function () use ($duty, $removedTenantIds, $rows): void {
            $duty->assignableTenants()->detach($removedTenantIds);
            $duty->assignableTenants()->syncWithoutDetaching($this->assignments->buildAssignableTenantsSync($rows));
        });

        $this->assignments->syncTenantRepresentatives($duty, $rows, $actor);

        return $removedTenantIds !== [] || array_diff($newTenantIds, $previousTenantIds) !== [];
    }

    /**
     * The list is small and edited whole, so replacing it keeps the form the single source.
     *
     * @param  list<array{name: array<string, string|null>, used_until: string}>  $formerNames
     */
    private function syncFormerNames(Duty $duty, array $formerNames): void
    {
        $duty->formerNames()->delete();

        foreach ($formerNames as $formerName) {
            $duty->formerNames()->create([
                'name' => array_filter($formerName['name']),
                'used_until' => $formerName['used_until'],
            ]);
        }

        $duty->unsetRelation('formerNames');
    }

    /** @return list<string> */
    private static function quotaLabels(Duty $duty): array
    {
        return $duty->assignableTenants()->get()
            ->map(function (Model $tenant): string {
                $quota = $tenant->getRelationValue('pivot')?->quota;

                return $tenant->getAttribute('shortname').($quota === null ? '' : " ({$quota})");
            })
            ->values()->all();
    }

    /** @return list<string> */
    private static function formerNameLabels(Duty $duty): array
    {
        return $duty->formerNames()->get()
            ->map(fn (DutyName $former): string => "{$former->name} ({$former->used_until->toDateString()})")
            ->values()->all();
    }
}
