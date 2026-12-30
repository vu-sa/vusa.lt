<?php

namespace App\Services\Institutions;

use App\Actions\ActivityRequests\GetInstitutionActivityRequestHistory;
use App\Actions\GetInstitutionSecretaries;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\InstitutionActivityStatus;
use App\Enums\InstitutionRelationKind;
use App\Enums\InstitutionScope;
use App\Enums\MeetingType;
use App\Enums\StudyLanguage;
use App\Http\Resources\InstitutionMeetingResource;
use App\Http\Resources\ProblemSummaryResource;
use App\Models\Duty;
use App\Models\DutyType;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionLink;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Problem;
use App\Models\StudyProgram;
use App\Models\Task;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Cadences\CadencePresenter;
use App\Services\Duties\DutyPanelPresenter;
use App\Services\Duties\DutyPresenter;
use App\Services\Duties\LastDutyMembers;
use App\Services\DutyAccessService;
use App\Services\FileableFilePresenter;
use App\Services\InstitutionRelationService;
use App\Services\Meetings\MeetingPanelPresenter;
use App\Services\RepStatisticsScope;
use App\Services\Sharepoint\SharepointFileService;
use App\Support\MorphMap;
use App\Tasks\Enums\ActionType;
use App\ValueObjects\InstitutionActivityStatusData;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type CadenceRow from CadencePresenter
 * @phpstan-import-type StartRow from CadencePresenter
 *
 * @phpstan-type CadenceFollower array{id: string, name: string, context: string|null, can_update: bool}
 */
class InstitutionPresenter
{
    /** Up to this many duties show in the overview instead of a tab (`DUTIES_IN_OVERVIEW` in ShowInstitution.vue). */
    public const int OVERVIEW_DUTY_LIMIT = 3;

    public const string DUTY_HOLDERS = 'current_users:id,name,profile_photo_path,profile_photo_focal_point,pronouns';

    /**
     * @param  Collection<int, Tenant>  $tenants
     * @return array<int, string> the public address an institution's alias is appended to, by tenant id
     */
    public static function aliasBaseUrls(Collection $tenants): array
    {
        $urls = [];
        foreach ($tenants as $tenant) {
            $urls[$tenant->id] = Institution::publicBaseUrl($tenant);
        }

        return $urls;
    }

    /** @return array{id: string, name: string, is_active: bool, description: string|null, tenant: array{id: int, shortname: string}|null, types: list<array{id: int, parent_id: int|null, title: string|null, description: string|null, slug: string|null, extra_attributes: array<array-key, mixed>|null, created_at: string|null, updated_at: string|null, deleted_at: string|null, pivot: array{institution_id: string, institution_type_id: int}}>, has_public_meetings: bool, governance_scope: InstitutionScope, duties_count: int, meetings_count: int, problems_count: int, related_institutions_count: int, has_files: bool, files_count: int, managers: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null}}>, secretaries: list<array{id: string, name: string, email: string|null, profile_photo_path: string|null}>, sharepointPath: string|null, sharepointFolderUrl: string|null} */
    public static function forShow(Institution $institution, bool $readOnly): array
    {
        $types = [];
        foreach ($institution->types as $type) {
            $types[] = DutyPresenter::institutionType($type);
        }
        $managers = [];
        foreach ($institution->managers() as $manager) {
            $managers[] = self::member($manager);
        }
        $filesCount = $readOnly ? 0 : $institution->availableFiles()->count();

        return [
            'id' => $institution->id,
            'name' => trim((string) $institution->name) ?: __('Be pavadinimo').' · '.($institution->alias ?: $institution->id),
            'is_active' => ! $institution->isArchived(),
            'is_archived' => $institution->isArchived(),
            'archived_at' => $institution->archived_at?->toJSON(),
            'is_public' => $institution->is_public,
            'description' => $institution->description,
            'tenant' => $institution->tenant ? ['id' => $institution->tenant->id, 'shortname' => $institution->tenant->shortname] : null,
            'types' => $types,
            'has_public_meetings' => $institution->has_public_meetings,
            'governance_scope' => $institution->governance_scope,
            'duties_count' => (int) $institution->getAttribute('duties_count'),
            'meetings_count' => (int) $institution->getAttribute('meetings_count'),
            'problems_count' => (int) $institution->getAttribute('problems_count'),
            'related_institutions_count' => app(InstitutionRelationService::class)->relatedTo($institution->id)->count(),
            // Without files, the Failai tab gives way to an "add" action.
            'has_files' => $filesCount > 0,
            'files_count' => $filesCount,
            'managers' => $managers,
            'secretaries' => $readOnly ? [] : InstitutionSecretaryPresenter::users(GetInstitutionSecretaries::execute($institution)),
            'sharepointPath' => $readOnly ? null : SharepointFileService::pathOrNull($institution),
            'sharepointFolderUrl' => $readOnly ? null : SharepointFileService::folderUrlOrNull($institution),
        ];
    }

    /** @return array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null}} */
    public static function member(User $user): array
    {
        $pivot = $user->pivot->attributesToArray();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'profile_photo_path' => $user->profile_photo_path,
            'profile_photo_focal_point' => $user->profile_photo_focal_point,
            'pivot' => [
                'id' => $pivot['id'],
                'start_date' => $pivot['start_date'],
                'end_date' => $pivot['end_date'],
            ],
        ];
    }

    /** @return array<string, array{terms: list<array{user_id: string, tenant_id: int|null, via_dutiable_id: string|null, start_date: string, end_date: string|null}>, delegatedSeatTenants: array<string, int>|null}> */
    public static function assignmentPicker(Institution $institution, User $actor): array
    {
        $institution->loadMissing('tenant');

        $duties = $institution->duties()->with('users:id')->get();

        return $duties->mapWithKeys(function (Duty $duty) use ($institution, $actor): array {
            $duty->setRelation('institution', $institution);
            $duty->setRelation('institution', $institution);
            if (! $actor->can('managePeople', $duty)) {
                return [];
            }

            $terms = $duty->users->map(fn (User $holder) => [
                'user_id' => $holder->id,
                'tenant_id' => $holder->pivot->tenant_id,
                'via_dutiable_id' => $holder->pivot->via_dutiable_id,
                'start_date' => $holder->pivot->start_date->toDateString(),
                'end_date' => $holder->pivot->end_date?->toDateString(),
            ])->all();

            return [$duty->id => [
                'terms' => $terms,
                'delegatedSeatTenants' => DutyPanelPresenter::delegatedSeatTenants($duty, $actor),
            ]];
        })->all();
    }

    /** @return list<array{duty_id: string, dutiable_id: string, dutiable_type: string, id: string, via_dutiable_id: string|null, tenant_id: int|null, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, additional_email: string|null, use_original_duty_name: bool, description: array{lt: string, en: string}|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<StudyLanguage>|null, study_program_note: array{lt: string, en: string}|null, created_at: string, updated_at: string}> */
    public static function assignmentTerms(Institution $institution, User $actor): array
    {
        $duties = $institution->duties()->with(['current_users:id', 'assignableTenants'])->get();
        $institution->loadMissing('tenant');
        new EloquentCollection($duties->flatMap(fn (Duty $duty) => $duty->current_users->pluck('pivot'))->all())
            ->load(['studyPrograms', 'photoMedia', 'curatorLeadPhotoMedia']);
        $terms = [];
        foreach ($duties as $duty) {
            $duty->setRelation('institution', $institution);
            foreach ($duty->current_users as $user) {
                $user->pivot->setRelation('duty', $duty)->setRelation('user', $user);
                $terms[] = self::assignmentTerm($user, $actor->can('manageDutiable', $user->pivot));
            }
        }

        return $terms;
    }

    /** @return array{duty_id: string, dutiable_id: string, dutiable_type: string, id: string, via_dutiable_id: string|null, tenant_id: int|null, start_date: string, end_date: string|null, additional_photo: string|null, additional_photo_focal_point: string|null, additional_email: string|null, use_original_duty_name: bool, description: array{lt: string, en: string}|null, study_programs: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null}>, study_degrees: list<string>, languages: list<StudyLanguage>|null, study_program_note: array{lt: string, en: string}|null, created_at: string, updated_at: string} */
    private static function assignmentTerm(User $user, bool $canEdit): array
    {
        $pivot = $user->pivot->attributesToArray();
        $term = [
            'duty_id' => $pivot['duty_id'],
            'dutiable_id' => $pivot['dutiable_id'],
            'dutiable_type' => $pivot['dutiable_type'],
            'id' => $pivot['id'],
            'via_dutiable_id' => $pivot['via_dutiable_id'],
            'tenant_id' => $pivot['tenant_id'],
            'start_date' => $pivot['start_date'],
            'end_date' => $pivot['end_date'],
            'additional_photo' => $pivot['additional_photo'],
            ...DutyPresenter::termPhotos($user->pivot, $canEdit),
            'additional_photo_focal_point' => $pivot['additional_photo_focal_point'],
            'additional_email' => $pivot['additional_email'],
            'use_original_duty_name' => $pivot['use_original_duty_name'],
            'description' => $user->pivot->getRawOriginal('description') === null ? null : [
                'lt' => (string) $user->pivot->getTranslation('description', 'lt'),
                'en' => (string) $user->pivot->getTranslation('description', 'en'),
            ],
            'languages' => $user->pivot->languages?->values()->all(),
            ...DutyPresenter::studyDetails($user->pivot),
            'study_program_note' => $user->pivot->getRawOriginal('study_program_note') === null ? null : [
                'lt' => (string) $user->pivot->getTranslation('study_program_note', 'lt'),
                'en' => (string) $user->pivot->getTranslation('study_program_note', 'en'),
            ],
            'created_at' => $pivot['created_at'],
            'updated_at' => $pivot['updated_at'],
        ];

        return $term;
    }

    /** @return list<array{id: string, name: string|null, description: string|null, institution_id: string, order: int, email: string|null, contacts_grouping: string, places_to_occupy: int|null, is_active: bool, types: list<array{id: int}>, created_at: string, updated_at: string, deleted_at: string|null, current_users: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, duty_pronouns: array{lt: string, en: string}, pivot: array{id: string, start_date: string, end_date: string|null, use_original_duty_name: bool}}>, upcoming_users: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null}}>, last_members: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, end_date: string}>}> */
    public static function duties(Institution $institution, ?int $limit = null, bool $withUpcoming = false, bool $withLastMembers = false): array
    {
        if ($institution->relationLoaded('duties')) {
            $ordered = $institution->duties->sortBy('order');
            $selected = $limit === null || $limit < 0 ? $ordered : $ordered->take($limit);
            $selected = $selected->values()->loadMissing([self::DUTY_HOLDERS, 'types:id']);
        } else {
            $selected = $institution->duties()->with([self::DUTY_HOLDERS, 'types:id'])->orderBy('order')
                ->when($limit !== null, fn ($query) => $query->limit($limit))->get();
        }

        if ($withUpcoming) {
            $selected->loadMissing('current_or_upcoming_users:id,name,profile_photo_path,profile_photo_focal_point');
        }

        $lastMembers = $withLastMembers ? LastDutyMembers::for($selected) : [];
        $duties = [];
        foreach ($selected as $duty) {
            $duty->setRelation('institution', $institution);
            $upcoming = [];
            foreach ($withUpcoming ? $duty->current_or_upcoming_users->sortBy('pivot.start_date') : [] as $user) {
                if ($user->pivot->start_date->isAfter(today())) {
                    $upcoming[] = self::member($user);
                }
            }
            $attributes = $duty->attributesToArray();
            $users = [];
            foreach ($duty->current_users as $user) {
                $member = self::member($user);
                $member['duty_pronouns'] = [
                    'lt' => (string) $user->getTranslation('pronouns', 'lt', false),
                    'en' => (string) $user->getTranslation('pronouns', 'en', false),
                ];
                $member['pivot']['use_original_duty_name'] = $user->pivot->use_original_duty_name;
                $users[] = $member;
            }
            $duties[] = [
                'id' => $attributes['id'],
                'name' => $duty->getRawOriginal('name') === null ? null : (string) $duty->name,
                'description' => $duty->getRawOriginal('description') === null ? null : (string) $duty->description,
                'institution_id' => $attributes['institution_id'],
                'order' => $attributes['order'],
                'email' => $attributes['email'],
                'contacts_grouping' => $attributes['contacts_grouping'],
                'places_to_occupy' => $attributes['places_to_occupy'],
                'is_active' => $attributes['is_active'],
                'is_archived' => $attributes['is_archived'],
                'archived_at' => $attributes['archived_at'],
                'types' => $duty->types->map(fn (DutyType $type): array => ['id' => $type->id])->values()->all(),
                'created_at' => $attributes['created_at'],
                'updated_at' => $attributes['updated_at'],
                'deleted_at' => $attributes['deleted_at'],
                'current_users' => $users,
                'upcoming_users' => $upcoming,
                'last_members' => $lastMembers[$duty->id] ?? [],
            ];
        }

        return $duties;
    }

    /** @return list<array{id: string, name: string|null, can_view: bool, current_users: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null}}>, last_members: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, end_date: string}>}> */
    public static function formDuties(Institution $institution, User $actor): array
    {
        $duties = $institution->duties()->with(self::DUTY_HOLDERS)->orderBy('order')->get(['id', 'name', 'order', 'institution_id']);
        $lastMembers = LastDutyMembers::for($duties);

        $rows = [];
        foreach ($duties as $duty) {
            $canView = $actor->can('view', $duty->setRelation('institution', $institution));
            $rows[] = [
                'id' => $duty->id,
                'name' => $duty->getRawOriginal('name') === null ? null : (string) $duty->name,
                'can_view' => $canView,
                'current_users' => array_values($duty->current_users->map(self::member(...))->all()),
                'last_members' => $canView ? $lastMembers[$duty->id] ?? [] : [],
            ];
        }

        return $rows;
    }

    /**
     * The last people to represent students here, the latest first, once nobody does.
     *
     * @return list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, end_date: string}>
     */
    public static function lastRepresentatives(Institution $institution): array
    {
        if ($institution->duties->contains(fn (Duty $duty): bool => $duty->current_users->isNotEmpty())) {
            return [];
        }

        $members = array_merge(...array_values(LastDutyMembers::for($institution->duties)));

        return collect($members)->sortByDesc('end_date')->unique('id')->take(5)->values()->all();
    }

    /**
     * Deleted duties the actor may restore.
     *
     * @return list<array{id: string, name: string, deleted_at: string|null, holders: list<array{id: string, name: string, deleted: bool}>}>
     */
    public static function trashedDuties(Institution $institution, User $actor): array
    {
        $duties = $institution->duties()->onlyTrashed()->orderByDesc('deleted_at')->get()
            ->filter(fn (Duty $duty): bool => $actor->can('restore', $duty->setRelation('institution', $institution)));

        return self::dutiesWithHolders($duties);
    }

    /**
     * Every duty of a deleted institution, the live ones it left behind included.
     *
     * @return list<array{id: string, name: string, deleted_at: string|null, holders: list<array{id: string, name: string, deleted: bool}>}>
     */
    public static function dutiesInTrashPreview(Institution $institution): array
    {
        return self::dutiesWithHolders($institution->duties()->withTrashed()->orderBy('order')->get());
    }

    /**
     * @param  EloquentCollection<int, Duty>  $duties
     * @return list<array{id: string, name: string, deleted_at: string|null, holders: list<array{id: string, name: string, deleted: bool}>}>
     */
    private static function dutiesWithHolders(EloquentCollection $duties): array
    {
        $duties->load(['users' => fn ($users) => $users->withTrashed()->orderByDesc('dutiables.start_date')]);

        $rows = [];
        foreach ($duties as $duty) {
            $holders = [];
            foreach ($duty->users->unique('id') as $holder) {
                $holders[] = ['id' => (string) $holder->id, 'name' => (string) $holder->name, 'deleted' => $holder->trashed()];
            }
            $rows[] = [
                'id' => (string) $duty->id,
                'name' => (string) $duty->name,
                'deleted_at' => $duty->deleted_at?->toIso8601String(),
                'holders' => $holders,
            ];
        }

        return $rows;
    }

    /** @return list<array{id: string, title: string, start_time: string, type: MeetingType|null, agenda_items_count: int, vote_matches: int, vote_mismatches: int, incomplete_vote_data: int, outcome: array<string, int|string|null>, has_protocol: bool, has_report: bool, can_discard: bool}> */
    public static function meetings(Collection $meetings): array
    {
        $rows = [];
        foreach ($meetings as $meeting) {
            $row = new InstitutionMeetingResource($meeting)->resolve(request());
            $rows[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'start_time' => $row['start_time'],
                'type' => $meeting->type,
                'agenda_items_count' => $row['agenda_items_count'],
                'vote_matches' => $row['vote_matches'],
                'vote_mismatches' => $row['vote_mismatches'],
                'incomplete_vote_data' => $row['incomplete_vote_data'],
                'outcome' => $row['outcome'],
                'has_protocol' => $row['has_protocol'],
                'has_report' => $row['has_report'],
                'can_discard' => $row['can_discard'],
            ];
        }

        return $rows;
    }

    /** @return array{tracks_periodicity: bool, activity_status: array{status: InstitutionActivityStatus, requires_action: bool, priority: int, periodicity_days: int, effective_days_since_activity: int|null, progress_percentage: int|null, last_activity_type: 'meeting'|'check_in'|null, last_activity_at: string|null, last_meeting_at: string|null, next_meeting_at: string|null, active_check_in_until: string|null, last_completed_check_in_at: string|null}|null, current_users: list<array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null, pivot: array{id: string, start_date: string, end_date: string|null}}>, recentMeetings: list<array{id: string, title: string, start_time: string, type: MeetingType|null, agenda_items_count: int, vote_matches: int, vote_mismatches: int, incomplete_vote_data: int, outcome: array<string, int|string|null>, has_protocol: bool, has_report: bool, can_discard: bool}>, meetings_count: int, meetings_hidden: bool} */
    public static function overview(Institution $institution, bool $showsMeetings, InstitutionActivityStatusData $status, Collection $meetings): array
    {
        $tracked = RepStatisticsScope::counts($institution);
        $activity = $status->toArray();
        $activity['status'] = $status->status;
        if (! $tracked) {
            $activity['requires_action'] = false;
            $activity['priority'] = 0;
        }
        $users = [];
        foreach ($institution->duties->pluck('current_users')->flatten()->unique('id')->values() as $user) {
            $users[] = self::member($user);
        }

        return [
            'tracks_periodicity' => $tracked,
            'activity_status' => $showsMeetings ? $activity : null,
            'current_users' => $users,
            'recentMeetings' => self::meetings($meetings),
            'meetings_count' => $showsMeetings ? (int) $institution->getAttribute('meetings_count') : 0,
            'meetings_hidden' => ! $showsMeetings && $institution->meetings_count > 0,
        ];
    }

    public static function incompleteTasksCount(Institution $institution): int
    {
        return Task::query()->incomplete()->where(fn ($query) => $query
            ->whereMorphedTo('taskable', $institution)
            ->orWhere(fn ($meetings) => $meetings->where('taskable_type', MorphMap::alias(Meeting::class))
                ->whereIn('taskable_id', $institution->meetings()->select('meetings.id'))))
            ->count();
    }

    /** @return list<array{id: string, name: string, description: string|null, due_date: string|null, completed_at: string|null, cancelled_at: string|null, created_at: string, updated_at: string, action_type: ActionType|null, metadata: array<string, mixed>|null, progress: array{current: int, total: int, percentage: int}|null, is_overdue: bool, can_be_manually_completed: bool, can_update: bool, icon: string, color: string, taskable: array{id: int|string, name: string|null, type: string}|null, taskable_type: string, taskable_id: string, users: list<array{id: string, name: string, profile_photo_path: string|null}>}> */
    public static function tasks(Institution $institution): array
    {
        $tasks = $institution->tasks()->withListingRelations()->get()
            ->merge(Task::query()->where('taskable_type', MorphMap::alias(Meeting::class))
                ->whereIn('taskable_id', $institution->meetings()->select('meetings.id'))
                ->withListingRelations()->get())
            ->sortByDesc('created_at')->values();

        return MeetingPanelPresenter::taskRows($tasks, request()->user());
    }

    /** @return list<array{id: string, fileable_type: string, fileable_id: string, sharepoint_id: string, sharepoint_path: string|null, name: string, file_type: string|null, mime_type: string|null, size_bytes: int|null, file_date: string|null, description: string|null, public_link: string|null, public_link_expires_at: string|null, last_synced_at: string|null, deleted_externally_at: string|null, created_at: string|null, updated_at: string|null, formatted_size: string|null}> */
    public static function files(Institution $institution): array
    {
        $rows = [];
        foreach ($institution->availableFiles()->orderByDesc('file_date')->get() as $file) {
            $row = FileableFilePresenter::file($file);
            $rows[] = $row;
        }

        return $rows;
    }

    /** @return list<array{id: string, title: string, status: string, occurred_at: string, resolved_at: string|null, tenant: array{id: int, shortname: string}|null, responsible_user: array{id: string, name: string}|null}> */
    public static function problems(Institution $institution): array
    {
        $rows = [];
        foreach ($institution->problems()->with(['tenant:id,shortname', 'responsibleUser:id,name'])
            ->orderByRaw('status = ?', [Problem::STATUS_RESOLVED])->orderByDesc('occurred_at')->get() as $problem) {
            $row = new ProblemSummaryResource($problem)->resolve(request());
            $rows[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'status' => $problem->status,
                'occurred_at' => $row['occurred_at'],
                'resolved_at' => $row['resolved_at'],
                'tenant' => $row['tenant'],
                'responsible_user' => $row['responsible_user'],
            ];
        }

        return $rows;
    }

    /** @return list<array{id: string, name: string|null, is_active: bool, is_archived: bool, archived_at: string|null, is_public: bool, direction: 'outgoing'|'incoming'|'mutual', via: 'direct'|'type', kind: InstitutionRelationKind, kind_label: string, cross_tenant: bool, authorized: bool}> */
    public static function relatedInstitutions(Institution $institution): array
    {
        $rows = [];
        foreach (app(InstitutionRelationService::class)->summaryFor($institution) as $row) {
            $rows[] = [
                'id' => $row['id'],
                'name' => $row['name'],
                'is_active' => $row['is_active'],
                'is_archived' => $row['is_archived'],
                'archived_at' => $row['archived_at']?->toJSON(),
                'is_public' => $row['is_public'],
                'direction' => $row['direction'],
                'via' => $row['via'],
                'kind' => InstitutionRelationKind::from($row['kind']),
                'kind_label' => $row['kind_label'],
                'cross_tenant' => $row['cross_tenant'],
                'authorized' => $row['authorized'],
            ];
        }

        return $rows;
    }

    /** @return list<array{id: int, created_at: string|null, updated_at: string|null, other: array{id: string, name: string|null, is_active: bool}, direction: 'outgoing'|'incoming', kind: InstitutionRelationKind, kind_label: string, mutual: bool, passes: array<string, object>|null}> */
    public static function institutionLinks(Institution $institution): array
    {
        $rows = [];
        foreach (app(InstitutionRelationService::class)->linksOf($institution) as $row) {
            $rows[] = [
                'id' => $row['id'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at'],
                'other' => $row['other'],
                'direction' => $row['direction'],
                'kind' => InstitutionRelationKind::from($row['kind']),
                'kind_label' => $row['kind_label'],
                'mutual' => $row['mutual'],
                'passes' => $row['passes'],
            ];
        }

        return $rows;
    }

    /** @return array{cadenceStarts: list<StartRow>, globalCadences: list<CadenceRow>, cadenceFollowers: array{duties: list<CadenceFollower>, institutions: list<CadenceFollower>}, cadenceInstitution: array{id: string, name: string}|null, secretaryRosters: array, studyPrograms: list<array{id: string, name: string, degree: string, languages: list<StudyLanguage>|null, tenant_id: int}>} */
    public static function management(Institution $institution, User $viewer): array
    {
        $programs = [];
        $assigned = Dutiable::query()->whereIn('duty_id', $institution->duties()->select('duties.id'))
            ->activeOn()
            ->select('id');
        $options = StudyProgram::query()
            ->where(fn ($query) => $query->notArchived()->where('tenant_id', $institution->tenant_id))
            ->orWhereIn('id', DB::table('dutiable_study_program')->whereIn('dutiable_id', $assigned)->select('study_program_id'));

        foreach ($options->get(['id', 'name', 'degree', 'tenant_id', 'languages']) as $program) {
            $programs[] = ['id' => $program->id, 'name' => (string) $program->name, 'degree' => $program->degree, 'languages' => $program->languages?->values()->all(), 'tenant_id' => $program->tenant_id];
        }

        return [
            'cadenceStarts' => CadencePresenter::starts($institution, $viewer),
            'globalCadences' => CadencePresenter::all(),
            ...self::cadenceFollowers($institution, $viewer),
            'secretaryRosters' => InstitutionSecretaryPresenter::rosters($institution),
            'studyPrograms' => $programs,
        ];
    }

    /**
     * @return array{cadenceFollowers: array{duties: list<CadenceFollower>, institutions: list<CadenceFollower>}, cadenceInstitution: array{id: string, name: string}|null}
     */
    public static function cadenceFollowers(Institution $institution, User $viewer): array
    {
        $source = $institution->cadenceInstitution()->first();
        $dutyFollowers = $institution->cadenceDutyFollowers()->with('institution.tenant')->get();
        $visibleDutyIds = app(DutyAccessService::class)
            ->visibleDuties(Duty::query()->whereKey($dutyFollowers->modelKeys()), $viewer)->pluck('duties.id')->flip();
        $duties = [];
        foreach ($dutyFollowers as $duty) {
            $canUpdate = $viewer->can('update', $duty);
            if ($canUpdate || $visibleDutyIds->has($duty->id)) {
                $home = $duty->institution;
                $duties[] = [
                    'id' => $duty->id,
                    'name' => (string) $duty->getTranslation('name', app()->getLocale()),
                    'context' => $home === null ? null : (string) $home->getTranslation('name', app()->getLocale()),
                    'can_update' => $canUpdate,
                ];
            }
        }

        $institutions = [];
        foreach ($institution->cadenceInstitutionFollowers()->with('tenant')->get() as $record) {
            $canUpdate = $viewer->can('update', $record);
            if ($canUpdate || $viewer->can('view', $record)) {
                $institutions[] = [
                    'id' => $record->id,
                    'name' => (string) $record->getTranslation('name', app()->getLocale()),
                    'context' => $record->tenant?->shortname,
                    'can_update' => $canUpdate,
                ];
            }
        }

        return [
            'cadenceFollowers' => ['duties' => $duties, 'institutions' => $institutions],
            'cadenceInstitution' => $source !== null && $viewer->can('view', $source)
                ? ['id' => $source->id, 'name' => (string) $source->name]
                : null,
        ];
    }

    /** @return list<array{value: InstitutionRelationKind, label: string}> */
    public static function relationKinds(bool $allowed): array
    {
        $options = [];
        if ($allowed) {
            foreach (InstitutionRelationKind::cases() as $kind) {
                $options[] = ['value' => $kind, 'label' => $kind->label()];
            }
        }

        return $options;
    }

    /** @return array{update: bool, delete: bool, unarchive: bool, recordMeeting: bool, createProblem: bool, createDuty: bool, mergeDuties: bool, reportActivity: bool, manageLinks: bool, askAboutActivity: bool} */
    public static function abilities(Institution $institution, User $user, bool $readOnly): array
    {
        $open = ! $institution->isArchived();

        return [
            'update' => $user->can('update', $institution),
            'delete' => $user->can('delete', $institution),
            'unarchive' => ! $open && $user->can('unarchive', $institution),
            'recordMeeting' => ! $readOnly && $user->can('createFor', [Meeting::class, $institution]),
            'createProblem' => $open && $user->can('create', Problem::class),
            'createDuty' => $open && ! $readOnly && $user->can('create', Duty::class),
            'mergeDuties' => $open && ! $readOnly && $user->can('merge', Duty::class),
            'reportActivity' => ! $readOnly && $user->can('create', [InstitutionCheckIn::class, $institution]),
            'manageLinks' => $open && ! $readOnly && $user->can('create', InstitutionLink::class),
            'askAboutActivity' => ! $readOnly && $user->can('askAboutActivity', [InstitutionCheckIn::class, $institution]),
        ];
    }

    /** @return array{is_followed: bool, is_duty_based: bool}|null */
    public static function subscription(Institution $institution, User $user): ?array
    {
        $followed = $user->follows($institution);

        return $followed || $user->can('follow', $institution)
            ? ['is_followed' => $followed, 'is_duty_based' => $user->hasInstitution($institution)]
            : null;
    }

    /** @return array{data: list<array{id: string, campaigns: array<string, list<array{id: string, campaign_type: InstitutionActivityCampaign, requester: string|null, requester_person: array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null}|null, automatic: bool, recipient: string|null, recipient_person: array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null}|null, period_start: string, period_end: string|null, legacy: bool, note: string|null, answer: InstitutionActivityAnswer|null, created_at: string|null, answered_at: string|null, resolved_at: string|null, expires_at: string, resolution_source: string|null, resolved_by: string|null, resolved_by_person: array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null}|null, resolved_by_request_id: string|null, status: 'pending'|'answered'|'resolved'|'expired', meetings: list<array{id: string, date: string, url: string|null, start_time?: string, type?: string|null}>, check_ins: list<array{id: string, start: string, end: string}>}>>}>, next_page: int|null} */
    public static function activityRequests(Institution $institution, User $user, int $page): array
    {
        $history = app(GetInstitutionActivityRequestHistory::class)->execute($institution, $user, $page);
        $batches = [];
        foreach ($history['data'] as $batch) {
            $campaigns = [];
            foreach ($batch['campaigns'] as $campaign => $requests) {
                $rows = [];
                foreach ($requests as $row) {
                    $rows[] = [
                        'id' => $row['id'],
                        'campaign_type' => InstitutionActivityCampaign::from($row['campaign_type']),
                        'requester' => $row['requester'],
                        'requester_person' => $row['requester_person'],
                        'automatic' => $row['automatic'],
                        'recipient' => $row['recipient'],
                        'recipient_person' => $row['recipient_person'],
                        'period_start' => $row['period_start'],
                        'period_end' => $row['period_end'],
                        'legacy' => $row['legacy'],
                        'note' => $row['note'],
                        'answer' => $row['answer'] === null ? null : InstitutionActivityAnswer::from($row['answer']),
                        'created_at' => $row['created_at'],
                        'answered_at' => $row['answered_at'],
                        'resolved_at' => $row['resolved_at'],
                        'expires_at' => $row['expires_at'],
                        'resolution_source' => $row['resolution_source'],
                        'resolved_by' => $row['resolved_by'],
                        'resolved_by_person' => $row['resolved_by_person'],
                        'resolved_by_request_id' => $row['resolved_by_request_id'],
                        'status' => $row['status'],
                        'meetings' => $row['meetings'],
                        'check_ins' => $row['check_ins'],
                    ];
                }
                $campaigns[$campaign] = $rows;
            }
            $batches[] = ['id' => $batch['id'], 'campaigns' => $campaigns];
        }

        return ['data' => $batches, 'next_page' => $history['next_page']];
    }
}
