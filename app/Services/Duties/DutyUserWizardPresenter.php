<?php

namespace App\Services\Duties;

use App\Enums\StudyLanguage;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Services\ModelAuthorizer;
use App\Services\SystemDutyTypes;
use App\Support\Dutiables\DutiableQuotaPeriods;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DutyUserWizardPresenter
{
    /**
     * @param  Collection<int, Institution>  $institutions
     * @return array<string, bool> Duty id => true when every term is the actor's, false when only their tenants' seats are.
     */
    public static function managedDutyIds(Collection $institutions, User $actor): array
    {
        new EloquentCollection($institutions->pluck('duties')->collapse()->all())->loadMissing('assignableTenants');

        $managed = [];
        foreach ($institutions as $institution) {
            foreach ($institution->duties as $duty) {
                $duty->setRelation('institution', $institution);
                $duty->setRelation('institution', $institution);
                if ($actor->can('managePeople', $duty)) {
                    $managed[$duty->id] = $actor->can('update', $duty);
                }
                $duty->unsetRelation('institution');
            }
        }

        return $managed;
    }

    /**
     * @param  Collection<int, Institution>  $institutions
     * @param  array<string, bool>  $managedDutyIds
     * @return list<string>
     */
    public static function curatorDutyIds(Collection $institutions, array $managedDutyIds): array
    {
        $typeIds = app(SystemDutyTypes::class)->curatorIds();
        if ($typeIds === [] || $managedDutyIds === []) {
            return [];
        }

        /** @var list<Duty> $managed */
        $managed = $institutions->pluck('duties')->collapse()->whereIn('id', array_keys($managedDutyIds))->values()->all();
        new EloquentCollection($managed)->load(['types' => fn ($query) => $query->whereIn('duty_types.id', $typeIds)]);

        $ids = [];
        foreach ($managed as $duty) {
            if ($duty->types->isNotEmpty()) {
                $ids[] = $duty->id;
            }
        }

        return $ids;
    }

    /**
     * @param  Collection<int, Institution>  $institutions
     * @param  array<string, bool>  $managedDutyIds
     * @param  list<int>  $externalTenantIds
     * @param  list<int>  $updatableTenantIds
     * @return list<array{id: string, name: string|null, alias: string, tenant_id: int|null, is_active: int, is_external: bool, tenant: array{id: int, shortname: string}|null, logo_url: string|null, duties: list<array{id: string, name: string|null, description: string|null, institution_id: string, order: int, email: string|null, contacts_grouping: string, places_to_occupy: int|null, is_active: bool, created_at: string|null, updated_at: string|null, deleted_at: string|null, assignable_tenants: list<array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null, pivot: array{duty_id: string, tenant_id: int, quota: int|null, created_at: string|null, updated_at: string|null}}>, current_or_upcoming_users: list<array{id: string, name: string, email: string|null, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, duty_id: string, dutiable_id: string, dutiable_type: string, start_date: string, end_date: string|null, via_dutiable_id: string|null, tenant_id: int|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<string>|null, study_program_note: array{lt: string, en: string}|null, description: array{lt: string, en: string}|null, additional_email: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, use_original_duty_name: bool, created_at: string|null, updated_at: string|null}}>}>}>
     */
    public static function institutions(Collection $institutions, array $managedDutyIds, array $externalTenantIds, array $updatableTenantIds): array
    {
        new EloquentCollection($institutions->all())->load('media');
        new EloquentCollection($institutions->pluck('duties')->collapse()
            ->flatMap(fn (Duty $duty) => $duty->current_or_upcoming_users->pluck('pivot'))->all())
            ->load(['studyPrograms', 'photoMedia', 'curatorLeadPhotoMedia']);

        $rows = [];
        foreach ($institutions as $institution) {
            $isExternal = (bool) $institution->getAttribute('is_external');
            $duties = [];
            foreach ($institution->duties as $duty) {
                $duty->setRelation('institution', $institution);
                $users = [];
                foreach ($duty->current_or_upcoming_users as $user) {
                    $managesAll = $managedDutyIds[$duty->id] ?? null;
                    $tenantId = $user->getRelation('pivot')->tenant_id;
                    $users[] = self::holder($user, $managesAll === true
                        || ($managesAll === false && in_array($tenantId, $updatableTenantIds, true)));
                }

                $duties[] = [
                    'id' => $duty->id,
                    'name' => $duty->getRawOriginal('name') === null ? null : (string) $duty->name,
                    'description' => $duty->getRawOriginal('description') === null ? null : (string) $duty->description,
                    'institution_id' => $duty->institution_id,
                    'order' => $duty->order,
                    'email' => $duty->email,
                    'contacts_grouping' => $duty->contacts_grouping,
                    'places_to_occupy' => $duty->places_to_occupy,
                    'is_active' => ! $duty->isArchived(),
                    'is_archived' => $duty->isArchived(),
                    'archived_at' => $duty->archived_at?->toJSON(),
                    'created_at' => $duty->created_at->toISOString(),
                    'updated_at' => $duty->updated_at->toISOString(),
                    'deleted_at' => $duty->deleted_at?->toISOString(),
                    'assignable_tenants' => $isExternal ? self::externalTenants($duty, $externalTenantIds) : [],
                    'current_or_upcoming_users' => $users,
                ];
            }

            $rows[] = [
                'id' => $institution->id,
                'name' => $institution->getRawOriginal('name') === null ? null : (string) $institution->name,
                'alias' => $institution->alias,
                'tenant_id' => $institution->tenant_id,
                'is_active' => (int) ! $institution->isArchived(),
                'is_archived' => $institution->isArchived(),
                'archived_at' => $institution->archived_at?->toJSON(),
                'is_public' => $institution->is_public,
                'is_external' => $isExternal,
                'tenant' => $institution->tenant === null ? null : [
                    'id' => $institution->tenant->id,
                    'shortname' => $institution->tenant->shortname,
                ],
                'logo_url' => $institution->imageData('logo')['thumb'] ?? null,
                'duties' => $duties,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<int>  $externalTenantIds
     * @return list<array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null, pivot: array{duty_id: string, tenant_id: int, quota: int|null, created_at: string|null, updated_at: string|null}}>
     */
    private static function externalTenants(Duty $duty, array $externalTenantIds): array
    {
        $rows = [];
        foreach ($duty->assignableTenants->whereIn('id', $externalTenantIds) as $tenant) {
            $pivot = $tenant->getRelation('pivot');
            $rows[] = DutyPresenter::tenant($tenant) + [
                'pivot' => [
                    'duty_id' => $duty->id,
                    'tenant_id' => $tenant->id,
                    'quota' => $pivot->quota === null ? null : (int) $pivot->quota,
                    'created_at' => $pivot->created_at?->toISOString(),
                    'updated_at' => $pivot->updated_at?->toISOString(),
                ],
            ];
        }

        return $rows;
    }

    /** @return array{id: string, name: string, email: string|null, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, duty_id: string, dutiable_id: string, dutiable_type: string, start_date: string, end_date: string|null, via_dutiable_id: string|null, tenant_id: int|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<string>|null, study_program_note: array{lt: string, en: string}|null, description: array{lt: string, en: string}|null, additional_email: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, use_original_duty_name: bool, created_at: string|null, updated_at: string|null}} */
    private static function holder(User $user, bool $canManage): array
    {
        /** @var Dutiable $term */
        $term = $user->getRelation('pivot');
        $study = DutyPresenter::studyDetails($term);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'profile_photo_path' => $user->profile_photo_path,
            'profile_photo_focal_point' => $user->profile_photo_focal_point,
            'pivot' => [
                'id' => $term->id,
                'duty_id' => $term->duty_id,
                'dutiable_id' => $term->dutiable_id,
                'dutiable_type' => $term->dutiable_type,
                'start_date' => $term->start_date->toDateString(),
                'end_date' => $term->end_date?->toDateString(),
                'via_dutiable_id' => $term->via_dutiable_id,
                'tenant_id' => $term->tenant_id,
                'study_programs' => $study['study_programs'],
                'study_degrees' => $study['study_degrees'],
                'languages' => $term->languages?->map(fn (StudyLanguage $language): string => $language->value)->values()->all(),
                'study_program_note' => $canManage ? self::translations($term, 'study_program_note') : null,
                'description' => $canManage ? self::translations($term, 'description') : null,
                'additional_email' => $canManage ? $term->additional_email : null,
                'additional_photo' => $term->additional_photo,
                ...DutyPresenter::termPhotos($term, $canManage),
                'additional_photo_focal_point' => $term->additional_photo_focal_point,
                'use_original_duty_name' => $term->use_original_duty_name,
                'created_at' => $term->created_at->toISOString(),
                'updated_at' => $term->updated_at->toISOString(),
            ],
        ];
    }

    /** @return array{lt: string, en: string}|null */
    private static function translations(Dutiable $term, string $attribute): ?array
    {
        $translations = $term->getTranslations($attribute);
        $values = ['lt' => (string) ($translations['lt'] ?? ''), 'en' => (string) ($translations['en'] ?? '')];

        foreach ($values as $value) {
            $text = html_entity_decode($attribute === 'description' ? strip_tags($value) : $value, ENT_QUOTES | ENT_HTML5);
            if (Str::trim($text) !== '' || ($attribute === 'description' && preg_match('/<(?:img|iframe)\b/i', $value))) {
                return $values;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, Institution>  $institutions
     * @return list<array{duty_id: string, tenant_id: int, limit: int|null, seats: list<array{user_id: string, start_date: string, end_date: string|null, ex_officio: bool}>}>
     */
    public static function assignmentQuotas(Collection $institutions, User $actor, ModelAuthorizer $authorizer): array
    {
        $tenantIds = $authorizer->tenants($actor, 'duties.update.padalinys')->modelKeys();
        if ($tenantIds === []) {
            return [];
        }

        $delegatedDuties = [];
        foreach ($institutions as $institution) {
            foreach ($institution->duties as $duty) {
                $duty->setRelation('institution', $institution);
                $duty->setRelation('institution', $institution);
                $canUpdate = $actor->can('update', $duty);
                $duty->unsetRelation('institution');
                if (! $canUpdate) {
                    $delegatedDuties[] = $duty;
                }
            }
        }

        if ($delegatedDuties === []) {
            return [];
        }

        $delegated = new EloquentCollection($delegatedDuties);
        $delegated->loadMissing('assignableTenants');
        $seats = DutyAssignmentService::quotaSeatRows($delegated->modelKeys(), $tenantIds)
            ->groupBy(['duty_id', 'tenant_id']);

        $quotas = [];
        foreach ($delegated as $duty) {
            $tenantId = collect($tenantIds)->intersect($duty->assignableTenants->modelKeys())->first();
            if ($tenantId === null) {
                continue;
            }

            $rows = $seats->get($duty->id)?->get($tenantId) ?? collect();
            $limit = $duty->assignableTenants->find($tenantId)->getRelation('pivot')->quota;
            $quotas[] = [
                'duty_id' => $duty->id,
                'tenant_id' => $tenantId,
                'limit' => $limit === null ? null : (int) $limit,
                'seats' => $rows->map(DutiableQuotaPeriods::seat(...))->values()->all(),
            ];
        }

        return $quotas;
    }
}
