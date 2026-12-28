<?php

namespace App\Services\Duties;

use App\Actions\Cadences\ResolveCadenceForDuty;
use App\Actions\Duties\BuildDutyLineage;
use App\Actions\Duties\LoadDutyCadenceHistory;
use App\Enums\StudyLanguage;
use App\Models\Cadence;
use App\Models\Duty;
use App\Models\FileableFile;
use App\Models\Pivots\Dutiable;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\DutyPolicy;
use App\Services\FileableFilePresenter;
use App\Services\UserPresenter;
use Illuminate\Support\Collection;

class DutyPanelPresenter
{
    /**
     * @param  Collection<int, FileableFile>  $files
     * @return list<array{id: string, fileable_type: string, fileable_id: string, sharepoint_id: string, sharepoint_path: string|null, name: string, file_type: string|null, mime_type: string|null, size_bytes: int|null, file_date: string|null, description: string|null, public_link: string|null, public_link_expires_at: string|null, last_synced_at: string|null, deleted_externally_at: string|null, created_at: string|null, updated_at: string|null, formatted_size: string|null}>
     */
    public static function files(Collection $files): array
    {
        $payload = [];
        foreach ($files as $file) {
            $item = FileableFilePresenter::file($file);
            $payload[] = $item;
        }

        return $payload;
    }

    /** @return list<array{id: string, name: string|null, institution_id: string, order: int, current_users: list<array{id: string, name: string, profile_photo_path: string|null}>, last_members: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, end_date: string}>}> */
    public static function otherDuties(Duty $duty, User $viewer): array
    {
        $payload = [];
        if ($duty->institution === null) {
            return $payload;
        }
        $siblings = $duty->institution->duties()->where('id', '!=', $duty->id)->orderBy('order')
            ->with('current_users:id,name,profile_photo_path')->get(['id', 'name', 'institution_id', 'order']);
        $lastMembers = LastDutyMembers::for($siblings);
        foreach ($siblings as $sibling) {
            $sibling->setRelation('institution', $duty->institution);
            $users = [];
            foreach ($sibling->current_users as $user) {
                $item = UserPresenter::avatar($user);
                $users[] = $item;
            }
            $payload[] = [
                'id' => $sibling->id,
                'name' => $sibling->name === null ? null : (string) $sibling->name,
                'institution_id' => $sibling->institution_id,
                'order' => $sibling->order,
                'current_users' => $users,
                'last_members' => isset($lastMembers[$sibling->id]) && $viewer->can('view', $sibling) ? $lastMembers[$sibling->id] : [],
            ];
        }

        return $payload;
    }

    /**
     * @param  Collection<int, StudyProgram>  $programs
     * @return list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null, tenant_id: int, created_at: string, updated_at: string, deleted_at: string|null}>
     */
    public static function studyPrograms(Collection $programs): array
    {
        $payload = [];
        foreach ($programs as $program) {
            $attributes = $program->attributesToArray();
            $payload[] = [
                'id' => $program->id,
                'name' => (string) $program->name,
                'degree' => $program->degree,
                'languages' => $program->languages?->values()->all(),
                'tenant_id' => $program->tenant_id,
                'created_at' => $attributes['created_at'],
                'updated_at' => $attributes['updated_at'],
                'deleted_at' => $attributes['deleted_at'],
            ];
        }

        return $payload;
    }

    /** @return array<string, list<array{id: string, ordinal: int}>> */
    public static function servedCadences(Duty $duty, User $viewer): array
    {
        return LoadDutyCadenceHistory::execute($duty, $duty->users->pluck('id')->unique(), $viewer)['terms'];
    }

    /** @return list<array{id: string, label: string, start_date: string, end_date: string}> */
    public static function cadences(Duty $duty): array
    {
        return ResolveCadenceForDuty::applicableFor($duty)
            ->sortByDesc('start_date')
            ->map(self::cadence(...))
            ->values()
            ->all();
    }

    /** @return array{id: string, label: string, start_date: string, end_date: string} */
    public static function cadence(Cadence $cadence): array
    {
        return [
            'id' => $cadence->id,
            'label' => $cadence->label,
            'start_date' => $cadence->start_date->toDateString(),
            'end_date' => $cadence->end_date->toDateString(),
        ];
    }

    /** @return array{events: list<array{kind: 'rename', date: string, name: string|null}|array{kind: 'took_over', date: string, duties: list<array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null, can_fold: bool, fold_blocked_reason: string|null}>}|array{kind: 'handed_over', date: string, duties: list<array{id: string, link_id: int, name: string|null, is_active: bool, institution_name: string|null}>}>, predecessorTerms: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null}, duty_name: string|null, via_duty_id: string, cadences: list<array{id: string, ordinal: int}>}>, predecessorCadences: list<array{id: string, label: string, start_date: string, end_date: string}>, suggestedLinkDate: string} */
    public static function lineage(Duty $duty, ?User $user): array
    {
        return BuildDutyLineage::execute($duty, $user);
    }

    /** @return array{update: bool, managePeople: bool, assignQuota: bool, reviewExOfficio: bool} */
    public static function abilities(Duty $duty, ?User $user): array
    {
        return [
            'update' => (bool) $user?->can('update', $duty),
            'unarchive' => $user !== null && DutyPresenter::canUnarchive($duty, $user),
            'managePeople' => (bool) $user?->can('managePeople', $duty),
            'assignQuota' => (bool) $user?->can('assignQuota', [Dutiable::class, $duty]),
            'reviewExOfficio' => (bool) $user?->can('managePeople', $duty)
                && ($duty->exOfficioTargetDuties()->exists() || $duty->exOfficioSourceDuties()->exists()),
        ];
    }

    /** @return array<string, int>|null */
    public static function delegatedSeatTenants(Duty $duty, User $actor): ?array
    {
        if ($actor->can('update', $duty) || ! $actor->can('managePeople', $duty)) {
            return null;
        }

        $sharedTenantIds = app(DutyPolicy::class)->sharedAssignableTenantIds($actor, $duty);
        $holders = $duty->users->unique('id')->loadMissing('current_or_upcoming_tenants:tenants.id');
        $tenants = [];
        foreach ($holders as $holder) {
            $tenantId = $sharedTenantIds->intersect($holder->current_or_upcoming_tenants->modelKeys())->first();
            if ($tenantId !== null) {
                $tenants[$holder->id] = (int) $tenantId;
            }
        }

        return $tenants;
    }

    /**
     * The padaliniai the duty offers seats to, with how many current seats count toward each.
     *
     * @return list<array{id: int, shortname: string, quota: int|null, occupied: int}>
     */
    public static function quotaTenants(Duty $duty): array
    {
        $occupied = app(DutyAssignmentService::class)->occupiedTenantSeats($duty);

        /** @var \Illuminate\Database\Eloquent\Collection<int, Tenant> $tenants */
        $tenants = $duty->assignableTenants()->orderBy('shortname')->get(['tenants.id', 'tenants.shortname']);

        return $tenants->map(fn (Tenant $tenant) => [
            'id' => $tenant->id,
            'shortname' => $tenant->shortname,
            'quota' => $tenant->getAttribute('pivot')?->quota,
            'occupied' => (int) ($occupied[$tenant->id] ?? 0),
        ])->values()->all();
    }
}
