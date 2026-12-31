<?php

namespace App\Services\Duties;

use App\Actions\Duties\ChooseBaseDuty;
use App\Enums\StudyLanguage;
use App\Enums\TenantType;
use App\Models\Duty;
use App\Models\DutyName;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\DutyPolicy;
use App\Services\Sharepoint\SharepointFileService;
use App\Services\UserPresenter;
use App\Support\Media\ImageData;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/** @phpstan-import-type ImageDataArray from ImageData */
class DutyPresenter
{
    /**
     * @param  Collection<int, Duty>  $duties
     * @return list<array<string, mixed>>
     */
    public static function indexRows(Collection $duties, User $actor): array
    {
        $lastMembers = LastDutyMembers::for($duties);
        $rows = [];
        foreach ($duties as $duty) {
            $rows[] = self::forIndex($duty, $actor, $lastMembers[$duty->id] ?? []);
        }

        return $rows;
    }

    /**
     * @param  list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, end_date: string}>  $lastMembers
     * @return array<string, mixed>
     */
    public static function forIndex(Duty $duty, User $actor, array $lastMembers = []): array
    {
        $row = $duty->toFullArray();
        $tenant = $row['institution']['tenant'] ?? null;
        if ($tenant !== null) {
            $row['institution']['tenant'] = Arr::only($tenant, ['id', 'shortname']);
        }

        return [
            ...$row,
            'tenants' => $tenant === null ? [] : [[...$tenant, 'laravel_through_key' => $row['institution']['id']]],
            'last_members' => $lastMembers !== [] && $actor->can('view', $duty) ? $lastMembers : [],
            'can_update' => $actor->can('update', $duty),
            'can_delete' => $actor->can('delete', $duty),
            'can_unarchive' => self::canUnarchive($duty, $actor),
            'can_view_institution' => $duty->institution !== null && $actor->can('viewSummary', $duty->institution),
        ];
    }

    /** A duty archived only through its institution comes back with the institution. */
    public static function canUnarchive(Duty $duty, User $actor): bool
    {
        return $duty->archived_at !== null && $duty->institution?->isArchived() !== true && $actor->can('unarchive', $duty);
    }

    /** @return array{id: string, name: string|null, description: string|null, institution_id: string, order: int, email: string|null, contacts_grouping: string, places_to_occupy: int|null, is_active: bool, created_at: string, updated_at: string, deleted_at: string|null, institution: array{id: string, name: string|null, short_name: string|null, alias: string, description: string|null, address: string|null, phone: string|null, email: string|null, working_hours: string|null, website: string|null, logo_url: string|null, facebook_url: string|null, instagram_url: string|null, tenant_id: int|null, is_active: int, meeting_periodicity_days: int, created_at: string, updated_at: string, deleted_at: string|null, tenant: array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}|null}|array{id: string, name: string|null, short_name: string|null, alias: string, description: string|null, address: string|null, phone: string|null, email: string|null, working_hours: string|null, website: string|null, logo_url: string|null, facebook_url: string|null, instagram_url: string|null, tenant_id: int|null, is_active: int, meeting_periodicity_days: int, created_at: string, updated_at: string, deleted_at: string|null, tenant: array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}|null, types: list<array{id: int, parent_id: int|null, title: string|null, description: string|null, slug: string|null, extra_attributes: array<array-key, mixed>|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, pivot: array{institution_id: string, institution_type_id: int}}>}|null, base_duty: array{id: string, name: string, can_view: bool}|null, nested_marks: object, users: list<array{cadences: list<array{id: string, ordinal: int}>, id: string, email: string|null, phone: string|null, name: string, pronouns: string|null, show_pronouns: bool, updated_at: string, created_at: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, deleted_at: string|null, pivot: array{duty_id: string, dutiable_id: string, dutiable_type: string, id: string, via_dutiable_id: string|null, tenant_id: int|null, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, photo_media: ImageDataArray|null, curator_lead_photo_media: ImageDataArray|null, additional_email: string|null, use_original_duty_name: bool, description: string|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<StudyLanguage>|null, study_program_note: string|null, created_at: string, updated_at: string, tenant: array{id: int, shortname: string}|null}}>, types: list<array{id: int, parent_id: int|null, title: string|null, description: string|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, extra_attributes: array<array-key, mixed>|null, pivot: array{duty_id: string, duty_type_id: int}}>, former_names: list<array{id: string, duty_id: string, name: string, used_until: string, created_at: string|null, updated_at: string|null}>, sharepointPath: string|null, sharepointFolderUrl: string|null}|array{id: string, name: string|null, description: string|null, institution_id: string, order: int, email: string|null, contacts_grouping: string, places_to_occupy: int|null, is_active: bool, created_at: string, updated_at: string, deleted_at: string|null, institution: array{id: string, name: string|null, short_name: string|null, alias: string, description: string|null, address: string|null, phone: string|null, email: string|null, working_hours: string|null, website: string|null, logo_url: string|null, facebook_url: string|null, instagram_url: string|null, tenant_id: int|null, is_active: int, meeting_periodicity_days: int, created_at: string, updated_at: string, deleted_at: string|null, tenant: array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}|null}|array{id: string, name: string|null, short_name: string|null, alias: string, description: string|null, address: string|null, phone: string|null, email: string|null, working_hours: string|null, website: string|null, logo_url: string|null, facebook_url: string|null, instagram_url: string|null, tenant_id: int|null, is_active: int, meeting_periodicity_days: int, created_at: string, updated_at: string, deleted_at: string|null, tenant: array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}|null, types: list<array{id: int, parent_id: int|null, title: string|null, description: string|null, slug: string|null, extra_attributes: array<array-key, mixed>|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, pivot: array{institution_id: string, institution_type_id: int}}>}|null, users: list<array{id: string, email: string|null, phone: string|null, name: string, pronouns: string|null, show_pronouns: bool, updated_at: string, created_at: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, deleted_at: string|null, pivot: array{duty_id: string, dutiable_id: string, dutiable_type: string, id: string, via_dutiable_id: string|null, tenant_id: int|null, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, photo_media: ImageDataArray|null, curator_lead_photo_media: ImageDataArray|null, additional_email: string|null, use_original_duty_name: bool, description: string|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<StudyLanguage>|null, study_program_note: string|null, created_at: string, updated_at: string, tenant: array{id: int, shortname: string}|null}}>, types: list<array{id: int, parent_id: int|null, title: string|null, description: string|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, extra_attributes: array<array-key, mixed>|null, pivot: array{duty_id: string, duty_type_id: int}}>, former_names: list<array{id: string, duty_id: string, name: string, used_until: string, created_at: string|null, updated_at: string|null}>, sharepointPath: string|null, sharepointFolderUrl: string|null, tenants: list<array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null, laravel_through_key: string}>} */
    public static function forShow(Duty $duty, User $viewer): array
    {
        $attributes = $duty->attributesToArray();
        $archived = $duty->isArchived();
        $canUpdate = $viewer->can('update', $duty);
        $cadences = DutyPanelPresenter::servedCadences($duty, $viewer);
        $users = [];
        new EloquentCollection($duty->users->pluck('pivot')->all())->loadMissing(['photoMedia', 'curatorLeadPhotoMedia']);
        foreach ($duty->users as $user) {
            /** @var Dutiable $term */
            $term = $user->getRelation('pivot');
            $term->setRelation('duty', $duty)->setRelation('user', $user);
            $users[] = [
                ...self::holder($user, ! $archived && ($canUpdate || $viewer->can('manageDutiable', $term))),
                'cadences' => $cadences[$term->id] ?? [],
            ];
        }
        $types = [];
        foreach ($duty->types as $type) {
            $types[] = self::type($type);
        }
        $formerNames = [];
        foreach ($duty->formerNames as $former) {
            $formerNames[] = self::formerName($former);
        }

        $payload = [
            'id' => $attributes['id'],
            'name' => $attributes['name'] === null ? null : (string) $duty->name,
            'description' => $attributes['description'] === null ? null : (string) $duty->description,
            'institution_id' => $attributes['institution_id'],
            'order' => $attributes['order'],
            'email' => $attributes['email'],
            'contacts_grouping' => $attributes['contacts_grouping'],
            'places_to_occupy' => $attributes['places_to_occupy'],
            'is_active' => $attributes['is_active'],
            'is_archived' => $attributes['is_archived'],
            'archived_at' => $attributes['archived_at'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'deleted_at' => $attributes['deleted_at'],
            'institution' => $duty->institution === null ? null : self::institution($duty->institution),
            'users' => $users,
            'base_duty' => self::baseDuty($duty, $viewer),
            'nested_marks' => (object) self::nestedMarks($duty, $viewer, $canUpdate),
            'types' => $types,
            'former_names' => $formerNames,
            'sharepointPath' => SharepointFileService::pathOrNull($duty),
            'sharepointFolderUrl' => SharepointFileService::folderUrlOrNull($duty),
        ];
        if ($duty->relationLoaded('tenants')) {
            $tenants = [];
            foreach ($duty->tenants as $tenant) {
                $item = self::tenant($tenant);
                $item['laravel_through_key'] = $tenant->getAttribute('laravel_through_key');
                $tenants[] = $item;
            }
            $payload['tenants'] = $tenants;
        }

        return $payload;
    }

    /** @return array{id: string, name: string, can_view: bool}|null */
    private static function baseDuty(Duty $duty, User $viewer): ?array
    {
        $base = $duty->base_duty_id === null ? null : $duty->baseDuty()->withTrashed()->first();

        return $base === null ? null : [
            'id' => $base->id,
            'name' => (string) $base->name,
            'can_view' => ! $base->trashed() && $viewer->can('view', $base),
        ];
    }

    /** @return list<array{id: string, name: string, institution_id: string}> */
    public static function baseOptions(Collection $institutionIds, ?Duty $duty = null): array
    {
        $options = [];
        foreach (ChooseBaseDuty::candidates($duty)->whereIn('institution_id', $institutionIds)
            ->orderBy('order')->orderBy('id')->get(['id', 'name', 'institution_id']) as $base) {
            $options[] = ['id' => $base->id, 'name' => (string) $base->name, 'institution_id' => $base->institution_id];
        }

        return $options;
    }

    /** @return array<string, list<array{duty_id: string, name: string, use_original_duty_name: bool, pronouns: string|null, show_pronouns: bool, duty_pronouns: array{lt: string, en: string}}>> */
    private static function nestedMarks(Duty $duty, User $viewer, bool $canUpdate): array
    {
        $limit = ! $canUpdate && $viewer->can('managePeople', $duty)
            ? app(DutyPolicy::class)->sharedAssignableTenantIds($viewer, $duty)
            : null;
        $holders = $duty->users->filter(fn (User $user) => self::isRunning($user->pivot)
            && ($limit === null || $limit->contains($user->pivot->tenant_id)))->keyBy('id');

        if ($holders->isEmpty()) {
            return [];
        }

        $nested = $duty->nestedDuties()->with(['current_users' => fn ($query) => $query
            ->whereIn('users.id', $holders->keys())
            ->when($limit !== null, fn ($query) => $query->whereIn('dutiables.tenant_id', $limit))])->get();
        $marks = [];
        foreach ($nested as $child) {
            foreach ($child->current_users->unique('id') as $holder) {
                $person = $holders->get($holder->id);
                $marks[$holder->id][] = [
                    'duty_id' => $child->id,
                    'name' => (string) $child->name,
                    'use_original_duty_name' => (bool) $holder->pivot->use_original_duty_name,
                    'pronouns' => $person->show_pronouns ? (string) $person->pronouns : null,
                    'show_pronouns' => $person->show_pronouns,
                    'duty_pronouns' => [
                        'lt' => (string) $person->getTranslation('pronouns', 'lt', false),
                        'en' => (string) $person->getTranslation('pronouns', 'en', false),
                    ],
                ];
            }
        }

        return $marks;
    }

    /** @return array<string, mixed> */
    public static function forEdit(Duty $duty, User $viewer): array
    {
        $payload = self::withTermPivots($duty, ['current_users'], photoEditor: $viewer);
        $payload['base_duty_id'] = $duty->base_duty_id;
        $payload['has_past_terms'] = $duty->hasPastTerms();
        foreach ($duty->current_users->values() as $index => $user) {
            $payload['current_users'][$index]['can_view'] = $viewer->can('view', $user);
        }
        $payload['former_names'] = $duty->formerNames
            ->map(fn (DutyName $former) => ['name' => $former->getTranslations('name'), 'used_until' => $former->used_until->toDateString()])
            ->values()->all();

        return $payload;
    }

    /**
     * Contacts only while the term runs, so a former holder is a name and dates; term notes are for
     * whoever may edit that term, because the term editor is seeded from this payload.
     *
     * @return array{id: string, email: string|null, phone: string|null, name: string, pronouns: string|null, show_pronouns: bool, updated_at: string, created_at: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, deleted_at: string|null, pivot: array{duty_id: string, dutiable_id: string, dutiable_type: string, id: string, via_dutiable_id: string|null, tenant_id: int|null, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, photo_media: ImageDataArray|null, curator_lead_photo_media: ImageDataArray|null, additional_email: string|null, use_original_duty_name: bool, description: string|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<StudyLanguage>|null, study_program_note: string|null, created_at: string, updated_at: string, tenant: array{id: int, shortname: string}|null}}
     */
    public static function holder(User $user, bool $canEditTerm): array
    {
        $userPayload = UserPresenter::user($user);
        /** @var Dutiable $pivot */
        $pivot = $user->getRelation('pivot');
        $showContacts = $canEditTerm || self::isRunning($pivot);
        $term = self::term($pivot, $canEditTerm);
        if (! $showContacts) {
            $term['additional_email'] = null;
        }
        if (! $canEditTerm) {
            $term['description'] = null;
            $term['study_program_note'] = null;
        }

        return [
            'id' => $userPayload['id'],
            'email' => $showContacts ? $userPayload['email'] : null,
            'phone' => $showContacts ? $userPayload['phone'] : null,
            'name' => $userPayload['name'],
            'pronouns' => $userPayload['pronouns'],
            'show_pronouns' => $userPayload['show_pronouns'],
            'updated_at' => $userPayload['updated_at'],
            'created_at' => $userPayload['created_at'],
            'profile_photo_path' => $userPayload['profile_photo_path'],
            'profile_photo_focal_point' => $userPayload['profile_photo_focal_point'],
            'deleted_at' => $userPayload['deleted_at'],
            'pivot' => $term,
        ];
    }

    private static function isRunning(Dutiable $term): bool
    {
        $today = today()->toDateString();
        $start = $term->getRawOriginal('start_date');
        $end = $term->getRawOriginal('end_date');

        return $start !== null && substr((string) $start, 0, 10) <= $today
            && ($end === null || substr((string) $end, 0, 10) >= $today);
    }

    /** @return array{study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>} */
    public static function studyDetails(Dutiable $term): array
    {
        $programmes = [];
        foreach ($term->studyPrograms as $program) {
            $programmes[] = [
                'id' => $program->id,
                'name' => (string) $program->name,
                'degree' => $program->degree,
                'languages' => $program->languages?->values()->all(),
            ];
        }

        return ['study_programs' => $programmes, 'study_degrees' => $term->studyDegreeValues()];
    }

    /**
     * @param  list<string>  $relations
     * @return array<string, mixed>
     */
    public static function withTermPivots(User|Duty $model, array $relations, bool $localized = false, ?User $photoEditor = null): array
    {
        $payload = $localized ? $model->toArray() : $model->toFullArray();
        $terms = new EloquentCollection(collect($relations)
            ->flatMap(fn (string $relation) => $model->getRelation($relation)->pluck('pivot'))->all());
        $terms->loadMissing(['studyPrograms', ...($photoEditor !== null ? ['photoMedia', 'curatorLeadPhotoMedia'] : [])]);

        foreach ($relations as $relation) {
            foreach ($model->getRelation($relation)->values() as $index => $record) {
                $term = $record->getRelation('pivot');
                if ($photoEditor !== null) {
                    $term->setRelation('duty', $model instanceof Duty ? $model : $record);
                    $term->setRelation('user', $model instanceof User ? $model : $record);
                }

                $payload[$relation][$index]['pivot'] = [
                    ...$payload[$relation][$index]['pivot'],
                    ...self::studyDetails($term),
                    ...($photoEditor !== null ? self::termPhotos($term, $photoEditor->can('manageDutiable', $term)) : []),
                ];
            }
        }

        return $payload;
    }

    /** @return array{photo_media: ImageDataArray|null, curator_lead_photo_media: ImageDataArray|null} */
    public static function termPhotos(Dutiable $term, bool $canEdit): array
    {
        return [
            'photo_media' => $term->imageData('photo'),
            'curator_lead_photo_media' => $canEdit ? $term->imageData('curator_lead_photo') : null,
        ];
    }

    /** @return array{duty_id: string, dutiable_id: string, dutiable_type: string, id: string, via_dutiable_id: string|null, tenant_id: int|null, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, photo_media: ImageDataArray|null, curator_lead_photo_media: ImageDataArray|null, additional_email: string|null, use_original_duty_name: bool, description: string|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<StudyLanguage>|null, study_program_note: string|null, created_at: string, updated_at: string, tenant: array{id: int, shortname: string}|null} */
    public static function term(Dutiable $term, bool $canEdit = false): array
    {
        $attributes = $term->attributesToArray();

        return [
            'duty_id' => $attributes['duty_id'],
            'dutiable_id' => $attributes['dutiable_id'],
            'dutiable_type' => $attributes['dutiable_type'],
            'id' => $attributes['id'],
            'via_dutiable_id' => $attributes['via_dutiable_id'],
            'tenant_id' => $attributes['tenant_id'],
            'start_date' => $attributes['start_date'],
            'end_date' => $attributes['end_date'],
            'additional_photo' => $attributes['additional_photo'],
            ...self::termPhotos($term, $canEdit),
            'additional_photo_focal_point' => $attributes['additional_photo_focal_point'],
            'additional_email' => $attributes['additional_email'],
            'use_original_duty_name' => $attributes['use_original_duty_name'],
            'description' => $attributes['description'] === null ? null : (string) $term->description,
            'languages' => $term->languages?->values()->all(),
            ...self::studyDetails($term),
            'study_program_note' => $attributes['study_program_note'] === null ? null : (string) $term->study_program_note,
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'tenant' => $term->tenant === null ? null : ['id' => $term->tenant->id, 'shortname' => $term->tenant->shortname],
        ];
    }

    /** @return array{id: string, name: string|null, short_name: string|null, alias: string, description: string|null, address: string|null, phone: string|null, email: string|null, working_hours: string|null, website: string|null, logo_url: string|null, facebook_url: string|null, instagram_url: string|null, tenant_id: int|null, is_active: int, meeting_periodicity_days: int, created_at: string, updated_at: string, deleted_at: string|null, tenant: array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}|null}|array{id: string, name: string|null, short_name: string|null, alias: string, description: string|null, address: string|null, phone: string|null, email: string|null, working_hours: string|null, website: string|null, logo_url: string|null, facebook_url: string|null, instagram_url: string|null, tenant_id: int|null, is_active: int, meeting_periodicity_days: int, created_at: string, updated_at: string, deleted_at: string|null, tenant: array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null}|null, types: list<array{id: int, parent_id: int|null, title: string|null, description: string|null, slug: string|null, extra_attributes: array<array-key, mixed>|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, pivot: array{institution_id: string, institution_type_id: int}}>} */
    public static function institution(Institution $institution): array
    {
        $attributes = $institution->attributesToArray();

        $payload = [
            'id' => $attributes['id'],
            'name' => $attributes['name'] === null ? null : (string) $institution->name,
            'short_name' => $attributes['short_name'] === null ? null : (string) $institution->short_name,
            'alias' => $attributes['alias'],
            'description' => $attributes['description'] === null ? null : (string) $institution->description,
            'address' => $attributes['address'] === null ? null : (string) $institution->address,
            'phone' => $attributes['phone'],
            'email' => $attributes['email'],
            'working_hours' => $attributes['working_hours'] === null ? null : (string) $institution->working_hours,
            'website' => $attributes['website'],
            'logo_url' => $attributes['logo_url'],
            'facebook_url' => $attributes['facebook_url'],
            'instagram_url' => $attributes['instagram_url'],
            'tenant_id' => $attributes['tenant_id'],
            'is_active' => $attributes['is_active'],
            'is_archived' => $attributes['is_archived'],
            'archived_at' => $attributes['archived_at'],
            'is_public' => $attributes['is_public'],
            'meeting_periodicity_days' => $attributes['meeting_periodicity_days'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'deleted_at' => $attributes['deleted_at'],
            'tenant' => $institution->tenant === null ? null : self::tenant($institution->tenant),
        ];
        if ($institution->relationLoaded('types')) {
            $types = [];
            foreach ($institution->types as $type) {
                $types[] = self::institutionType($type);
            }
            $payload['types'] = $types;
        }

        return $payload;
    }

    /** @return array{id: int, parent_id: int|null, title: string|null, description: string|null, slug: string|null, extra_attributes: array<array-key, mixed>|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, pivot: array{institution_id: string, institution_type_id: int}} */
    public static function institutionType(InstitutionType $type): array
    {
        $attributes = $type->attributesToArray();

        return [
            'id' => $attributes['id'],
            'parent_id' => $attributes['parent_id'],
            'title' => $attributes['title'] === null ? null : (string) $type->title,
            'description' => $attributes['description'] === null ? null : (string) $type->description,
            'slug' => $attributes['slug'],
            'extra_attributes' => $attributes['extra_attributes'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'deleted_at' => $attributes['deleted_at'],
            'pivot' => [
                'institution_id' => $type->pivot->institution_id,
                'institution_type_id' => $type->pivot->institution_type_id,
            ],
        ];
    }

    /** @return array{id: int, type: TenantType|null, fullname: string, shortname: string, alias: string, phone: string|null, email: string|null, address: string|null, shortname_vu: string|null, primary_institution_id: string|null, goals_enabled: bool, created_at: string|null, updated_at: string|null} */
    public static function tenant(Tenant $tenant): array
    {
        $attributes = $tenant->attributesToArray();

        return [
            'id' => $attributes['id'],
            'type' => $tenant->type,
            'fullname' => $attributes['fullname'],
            'shortname' => $attributes['shortname'],
            'alias' => $attributes['alias'],
            'phone' => $attributes['phone'],
            'email' => $attributes['email'],
            'address' => $attributes['address'],
            'shortname_vu' => $attributes['shortname_vu'],
            'primary_institution_id' => $attributes['primary_institution_id'],
            'goals_enabled' => $attributes['goals_enabled'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
        ];
    }

    /** @return array{id: int, parent_id: int|null, title: string|null, description: string|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, extra_attributes: array<array-key, mixed>|null, pivot: array{duty_id: string, duty_type_id: int}} */
    public static function type(DutyType $type): array
    {
        $attributes = $type->attributesToArray();

        return [
            'id' => $attributes['id'],
            'parent_id' => $attributes['parent_id'],
            'title' => $attributes['title'] === null ? null : (string) $type->title,
            'description' => $attributes['description'] === null ? null : (string) $type->description,
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
            'deleted_at' => $attributes['deleted_at'],
            'extra_attributes' => $attributes['extra_attributes'],
            'pivot' => ['duty_id' => $type->pivot->duty_id, 'duty_type_id' => $type->pivot->duty_type_id],
        ];
    }

    /** @return array{id: string, duty_id: string, name: string, used_until: string, created_at: string|null, updated_at: string|null} */
    public static function formerName(DutyName $former): array
    {
        $attributes = $former->attributesToArray();

        return [
            'id' => $attributes['id'],
            'duty_id' => $attributes['duty_id'],
            'name' => (string) $former->name,
            'used_until' => $attributes['used_until'],
            'created_at' => $attributes['created_at'],
            'updated_at' => $attributes['updated_at'],
        ];
    }
}
