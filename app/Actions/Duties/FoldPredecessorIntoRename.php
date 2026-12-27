<?php

namespace App\Actions\Duties;

use App\Actions\MergeDuties;
use App\Actions\Responsibilities\AssignableDutyTypes;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\Pivots\DutySuccession;
use App\Models\ResponsibilityGrant;
use App\Models\User;
use App\Services\Duties\DutyAssignmentService;
use App\Support\MorphMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Undoes a rename that was recorded as a new duty: the predecessor's terms move onto the
 * successor and its name becomes a former name, valid until the day before the link.
 */
class FoldPredecessorIntoRename
{
    /** Only a one-to-one link inside one institution can have been a plain rename. */
    public static function isEligible(DutySuccession $link): bool
    {
        $predecessor = $link->predecessor;
        $successor = $link->successor;

        if ($predecessor === null || $successor === null || $predecessor->institution_id !== $successor->institution_id) {
            return false;
        }

        $day = $link->effective_on->toDateString();

        return DutySuccession::query()->where('predecessor_id', $predecessor->id)->whereDate('effective_on', $day)->count() === 1
            && DutySuccession::query()->where('successor_id', $successor->id)->whereDate('effective_on', $day)->count() === 1;
    }

    public static function execute(DutySuccession $link, ?User $actor = null): void
    {
        DB::transaction(function () use ($link, $actor): void {
            $dutyIds = [$link->predecessor_id, $link->successor_id];
            $duties = Duty::query()->whereKey($dutyIds)->get();
            $incoming = Duty::query()->whereHas('exOfficioTargetDuties', fn ($query) => $query->whereKey($dutyIds))->get();
            app(DutyAssignmentService::class)->lockDuties($duties->concat($incoming));

            $duties = Duty::query()->whereKey($dutyIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $link = DutySuccession::query()->lockForUpdate()->findOrFail($link->id);
            $link->setRelation('predecessor', $duties->get($link->predecessor_id));
            $link->setRelation('successor', $duties->get($link->successor_id));
            $predecessor = $link->predecessor;
            $successor = $link->successor;

            if ($predecessor === null || $successor === null || ! self::isEligible($link)) {
                throw ValidationException::withMessages([
                    'succession' => __('Pervadinimu galima paversti tik vienos pareigybės ryšį su viena pareigybe toje pačioje institucijoje.'),
                ]);
            }

            if ($actor !== null) {
                abort_unless($actor->can('update', $predecessor) && $actor->can('update', $successor), 403);
            }

            if (($reason = self::blockedReason($link, $actor, forUpdate: true)) !== null) {
                throw ValidationException::withMessages(['succession' => $reason]);
            }

            DutyName::query()->create([
                'duty_id' => $successor->id,
                'name' => $predecessor->getTranslations('name'),
                'used_until' => $link->effective_on->copy()->subDay()->toDateString(),
            ]);

            $link->delete();

            MergeDuties::execute($successor, collect([$predecessor]), $actor);
        });
    }

    public static function blockedReason(DutySuccession $link, ?User $actor, bool $forUpdate = false): ?string
    {
        $predecessor = $link->predecessor;
        $successor = $link->successor;
        if ($predecessor === null || $successor === null) {
            return null;
        }

        $dutyIds = [$predecessor->id, $successor->id];
        if (MergeDuties::hasDifferentBases($dutyIds, $forUpdate)) {
            return __('dutiables.nesting.merge_base_conflict', ['field' => __('dutiables.nesting.chosen_from')]);
        }

        if (MergeDuties::bypassesExemptions($dutyIds, $forUpdate)) {
            return __('responsibilities.validation.merge_exemption_conflict');
        }

        $lock = $forUpdate ? true : null;
        if (self::losesInheritedAccess($predecessor, $successor, $lock)
            || self::losesInheritedAccess($successor, $predecessor, $lock)) {
            return __('dutiables.fold.exemption_removes_access');
        }

        if ($actor === null || $actor->isSuperAdmin()) {
            return null;
        }

        return self::changesAccess($predecessor, $successor, $actor, $lock) ? __('dutiables.fold.access_changed') : null;
    }

    private static function changesAccess(Duty $predecessor, Duty $successor, User $actor, ?bool $lock): bool
    {
        $before = self::accessKeys($predecessor, $lock);
        $after = self::accessKeys($successor, $lock);

        return self::addsUnassignableType($predecessor, $successor, $actor, $lock)
            || self::loosensTenantQuota($predecessor, $successor, $lock)
            || array_diff($before, $after) !== []
            || (array_diff($after, $before) !== [] && $predecessor->dutiables()->notEnded()->lock($lock)->first(['id']) !== null);
    }

    private static function losesInheritedAccess(Duty $duty, Duty $other, ?bool $lock): bool
    {
        $otherExemptions = $other->responsibilityExemptions()->lock($lock)->pluck('role_id');
        if ($otherExemptions->isEmpty()
            || $duty->dutiables()->notEnded()->where('dutiable_type', MorphMap::alias(User::class))->lock($lock)->first(['id']) === null) {
            return false;
        }

        if ($lock) {
            $duty->load(['types' => fn ($types) => $types->lockForUpdate()]);
        }

        $suppressed = ResponsibilityGrant::inheritedBy($duty)->whereIn('role_id', $otherExemptions)
            ->whereNotIn('role_id', $duty->responsibilityExemptions()->select('role_id'))
            ->lock($lock)->get(['role_id', 'scope_type', 'scope_id']);
        if ($suppressed->isEmpty()) {
            return false;
        }

        $direct = ResponsibilityGrant::query()->where('grantee_type', MorphMap::alias(Duty::class))
            ->whereIn('grantee_id', [$duty->id, $other->id])
            ->whereIn('role_id', $suppressed->pluck('role_id'))->lock($lock)->get(['role_id', 'scope_type', 'scope_id']);

        return $suppressed->contains(fn (ResponsibilityGrant $grant): bool => ! $direct
            ->contains(fn (ResponsibilityGrant $kept): bool => $kept->role_id === $grant->role_id
                && $kept->scope_type === $grant->scope_type && $kept->scope_id === $grant->scope_id));
    }

    /** Reads the pivot, so a trashed type counts too: it moves along and works again once restored. */
    private static function addsUnassignableType(Duty $predecessor, Duty $successor, User $actor, ?bool $lock): bool
    {
        $typeIds = fn (Duty $duty): array => DB::table('duty_duty_type')->where('duty_id', $duty->id)->lock($lock)->pluck('duty_type_id')->all();
        $current = $typeIds($successor);

        return ! AssignableDutyTypes::allowsChanges($actor, $current, array_values(array_unique([...$current, ...$typeIds($predecessor)])));
    }

    /** The merge keeps the looser of two quotas; null means unlimited. */
    private static function loosensTenantQuota(Duty $predecessor, Duty $successor, ?bool $lock): bool
    {
        $quotas = fn (Duty $duty) => DB::table('duty_tenant')->where('duty_id', $duty->id)->lock($lock)->pluck('quota', 'tenant_id');
        $current = $quotas($successor);

        return $quotas($predecessor)->contains(fn (?int $quota, int $tenantId): bool => $current->get($tenantId) !== null
            && ($quota === null || $quota > $current->get($tenantId)));
    }

    /** @return list<string> */
    private static function accessKeys(Duty $duty, ?bool $lock): array
    {
        if ($lock) {
            $duty->load(['types' => fn ($types) => $types->lockForUpdate()]);
        }

        $dutyMorph = MorphMap::alias(Duty::class);
        $roles = DB::table('model_has_roles')->where('model_type', $dutyMorph)->where('model_id', $duty->id)
            ->lock($lock)->pluck('role_id');
        $permissions = DB::table('model_has_permissions')->where('model_type', $dutyMorph)->where('model_id', $duty->id)
            ->lock($lock)->pluck('permission_id');
        $grants = DB::table('responsibility_grants')
            ->where('grantee_type', $dutyMorph)->where('grantee_id', $duty->id)
            ->lock($lock)->get(['role_id', 'scope_type', 'scope_id']);
        $grants = $grants->concat(ResponsibilityGrant::inheritedBy($duty)
            ->whereNotIn('role_id', $duty->responsibilityExemptions()->select('role_id'))
            ->lock($lock)->get(['role_id', 'scope_type', 'scope_id']));

        $assignableTenants = DB::table('duty_tenant')->where('duty_id', $duty->id)->lock($lock)->pluck('tenant_id');
        $targets = DB::table('ex_officio_duties')->where('source_duty_id', $duty->id)->lock($lock)->pluck('target_duty_id');
        $sources = DB::table('ex_officio_duties')->where('target_duty_id', $duty->id)->lock($lock)->pluck('source_duty_id');

        return [
            ...$roles->map(fn ($id) => "role:{$id}"),
            ...$permissions->map(fn ($id) => "permission:{$id}"),
            ...$grants->map(fn (object $grant) => "grant:{$grant->role_id}:{$grant->scope_type}:{$grant->scope_id}"),
            ...$assignableTenants->map(fn ($id) => "assignable_tenant:{$id}"),
            ...$targets->map(fn ($id) => "ex_officio_target:{$id}"),
            ...$sources->map(fn ($id) => "ex_officio_source:{$id}"),
        ];
    }
}
