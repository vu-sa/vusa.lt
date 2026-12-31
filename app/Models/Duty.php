<?php

namespace App\Models;

use App\Actions\ProjectDutyResponsibilities;
use App\Contracts\Commentable;
use App\Contracts\GuardsForceDelete;
use App\Contracts\KeepsHistory;
use App\Contracts\SharepointFileableContract;
use App\Enums\ResponsibilityPurpose;
use App\Events\FileableNameUpdated;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\DutyDutyType;
use App\Models\Pivots\DutySuccession;
use App\Models\Traits\HasActiveFlag;
use App\Models\Traits\HasArchive;
use App\Models\Traits\HasComments;
use App\Models\Traits\HasSharepointFiles;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use App\Services\ContactSearchIndexSynchronizer;
use App\Services\Typesense\SearchText;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\Permission\Traits\HasRoles;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property array|string|null $name
 * @property array|string|null $description
 * @property string $institution_id
 * @property int $order Order of duty in institution
 * @property string|null $email Commonly the @vusa.lt email address, which is used as the OAuth login. Personal mail is stored in users.email.
 * @property string $contacts_grouping
 * @property int|null $places_to_occupy Manually maintained informational seat count
 * @property bool $is_active
 * @property Carbon $created_at
 * @property string|null $cadence_institution_id
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property Carbon|null $archived_at
 * @property string|null $base_duty_id
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, AgendaItem> $agendaItems
 * @property-read Institution|null $archiveInstitution
 * @property-read Collection<int, Tenant> $assignableTenants
 * @property-read Collection<int, FileableFile> $availableFiles
 * @property-read Duty|null $baseDuty
 * @property-read Collection<int, Comment> $comments
 * @property-read DutyDutyType|DutySuccession|Dutiable|null $pivot
 * @property-read Collection<int, User> $current_or_upcoming_users
 * @property-read Collection<int, User> $current_users
 * @property-read Collection<int, Document> $documents
 * @property-read Collection<int, Dutiable> $dutiables
 * @property-read Collection<int, Duty> $exOfficioSourceDuties
 * @property-read Collection<int, Duty> $exOfficioTargetDuties
 * @property-read Collection<int, FileableFile> $fileableFiles
 * @property-read Collection<int, DutyName> $formerNames
 * @property-read string|null $force_delete_blocked_reason
 * @property-read bool $has_protocol
 * @property-read bool $has_report
 * @property-read bool $is_archived
 * @property-read array $translatable_columns_from
 * @property-read Institution|null $institution
 * @property-read Collection<int, Meeting> $meetings
 * @property-read Collection<int, Duty> $nestedDuties
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read Collection<int, Permission> $permissions
 * @property-read Collection<int, DutySuccession> $predecessorLinks
 * @property-read Collection<int, Duty> $predecessors
 * @property-read Collection<int, User> $previous_users
 * @property-read Collection<int, Reservation> $reservations
 * @property-read Collection<int, \App\Models\Resource> $resources
 * @property-read Collection<int, ResponsibilityExemption> $responsibilityExemptions
 * @property-read Collection<int, ResponsibilityGrant> $responsibilityGrants
 * @property-read Collection<int, Role> $roles
 * @property-read Collection<int, Comment> $rootComments
 * @property-read Collection<int, Duty> $successors
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Permission> $teams
 * @property-read Collection<int, Tenant> $tenants
 * @property-read mixed $translations
 * @property-read Collection<int, DutyType> $types
 * @property-read Collection<int, User> $users
 * @property-read int|null $tenants_count
 * @property-read int|null $meetings_count
 * @property-read int|null $documents_count
 * @property-read int|null $agenda_items_count
 * @property-read int|null $tasks_count
 * @property-read int|null $reservations_count
 * @property-read int|null $resources_count
 *
 * @method static Builder<static>|Duty archived()
 * @method static \Database\Factories\DutyFactory factory($count = null, $state = [])
 * @method static Builder<static>|Duty holdingPurpose(ResponsibilityPurpose $purpose)
 * @method static Builder<static>|Duty newModelQuery()
 * @method static Builder<static>|Duty newQuery()
 * @method static Builder<static>|Duty notArchived()
 * @method static Builder<static>|Duty onlyTrashed()
 * @method static Builder<static>|Duty permission($permissions, bool $without = false)
 * @method static Builder<static>|Duty query()
 * @method static Builder<static>|Duty role($roles, ?string $guard = null, bool $without = false)
 * @method static Builder<static>|Duty team($teams, bool $without = false)
 * @method static Builder<static>|Duty vacant()
 * @method static Builder<static>|Duty whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Duty whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Duty whereLocale(string $column, string $locale)
 * @method static Builder<static>|Duty whereLocales(string $column, array $locales)
 * @method static Builder<static>|Duty whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|Duty withSearchableRelations()
 * @method static Builder<static>|Duty withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Duty withoutPermission($permissions)
 * @method static Builder<static>|Duty withoutRole($roles, ?string $guard = null)
 * @method static Builder<static>|Duty withoutTeam($teams)
 * @method static Builder<static>|Duty withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'name', 'description', 'email', 'phone', 'order', 'institution_id', 'base_duty_id', 'contacts_grouping', 'places_to_occupy',
])]
#[Unguarded]
class Duty extends Model implements AuthorizableContract, Commentable, GuardsForceDelete, KeepsHistory, SharepointFileableContract
{
    use Authorizable, HasComments, HasFactory, HasRelationships, HasRoles, HasSharepointFiles, HasTranslations, HasUlids, LogsModelActivity, LogsRelationshipChanges, Notifiable, Searchable, SoftDeletes;
    use HasActiveFlag;
    use HasArchive {
        scopeArchived as private scopeOwnArchived;
        scopeNotArchived as private scopeOwnNotArchived;
    }

    // Note: types are NOT auto-loaded to prevent N+1 in collections.
    // Load explicitly where needed: ->with('duties.types') or ->load('types').

    protected $guard_name = 'web';

    public $translatable = ['name', 'description'];

    /**
     * `description` is Tiptap `full` preset HTML, shown publicly in the contacts
     * popover (ContactWithPhoto.vue) to anonymous visitors, while any
     * padalinys-scoped admin may write it.
     */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    /**
     * Get the engine used to index the model.
     *
     * Admin search runs on Typesense (scoped keys), so force the typesense
     * engine even though the default Scout driver is the database engine.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    public function isArchived(): bool
    {
        $this->loadMissingColumn('archived_at');
        $this->loadMissingColumn('institution_id');

        return $this->archived_at !== null
            || $this->archiveInstitutionModel()?->isArchived() === true;
    }

    protected function serializedArchiveState(): bool
    {
        return $this->archived_at !== null
            || (($this->relationLoaded('institution') || $this->relationLoaded('archiveInstitution')) && $this->isArchived());
    }

    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $this->scopeOwnArchived($query);
            $query->orWhereHas('archiveInstitution', fn (Builder $institution) => $institution->whereNotNull('institutions.archived_at'));
        });
    }

    #[Scope]
    protected function notArchived(Builder $query): void
    {
        $this->scopeOwnNotArchived($query);
        $query->whereDoesntHave('archiveInstitution', fn (Builder $institution) => $institution->whereNotNull('institutions.archived_at'));
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with([
            'institution.tenant',
            'types',
            'assignableTenants',
            'formerNames',
            'current_users' => fn ($users) => $users->select(['users.id', 'users.name']),
            'previous_users' => fn ($users) => $users->select(['users.id', 'users.name'])->orderByDesc('dutiables.end_date'),
        ]);
    }

    /**
     * @param  Builder<Duty>  $query
     * @return Builder<Duty>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing([
            'institution.tenant',
            'types',
            'assignableTenants',
            'formerNames',
            'current_users' => fn ($users) => $users->select(['users.id', 'users.name']),
            'previous_users' => fn ($users) => $users->select(['users.id', 'users.name'])->orderByPivot('end_date', 'desc'),
        ]);

        $homeTenantId = $this->institution?->tenant_id ? (int) $this->institution->tenant_id : null;

        // tenant_ids drives the scoped-key access filter. It combines the duty's
        // home tenant with any tenants it is assignable to, so cross-tenant admins
        // can find duties they may staff (mirrors DutyController@index OR-clause).
        $tenantIds = $this->assignableTenants
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->when($homeTenantId !== null, fn ($ids) => $ids->push($homeTenantId))
            ->unique()
            ->values()
            ->all();

        $currentUsers = $this->current_users;
        $currentUsersCount = $currentUsers->count();
        $previousUsers = $this->previous_users->sortByDesc(fn (User $user) => $user->pivot?->end_date)->values();

        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'name_lt' => $this->getTranslation('name', 'lt') ?? '',
            'name_en' => $this->getTranslation('name', 'en'),
            'email' => $this->email,
            // Transitional(archive): remove when the admin search client uses is_archived.
            'is_active' => ! $this->isArchived(),
            'is_archived' => $this->isArchived(),
            'former_names' => $this->formerNames
                ->flatMap(fn (DutyName $former) => [$former->getTranslation('name', 'lt'), $former->getTranslation('name', 'en')])
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'tenant_ids' => $tenantIds,
            'home_tenant_id' => $homeTenantId,
            'tenant_shortname' => $this->institution?->tenant?->shortname,
            'institution_id' => $this->institution_id ? (string) $this->institution_id : null,
            'institution_name_lt' => $this->institution?->getTranslation('name', 'lt'),
            'institution_name_en' => $this->institution?->getTranslation('name', 'en'),
            // Transitional(archive): remove when the admin search client uses institution_is_archived.
            'institution_is_active' => $this->archiveInstitutionModel()?->isArchived() === false,
            'institution_is_archived' => $this->archiveInstitutionModel()?->isArchived() ?? false,
            'type_titles_lt' => $this->types
                ->map(fn (DutyType $type) => (string) $type->getTranslation('title', 'lt'))
                ->values()
                ->all(),
            'type_titles_en' => $this->types
                ->map(fn (DutyType $type) => (string) $type->getTranslation('title', 'en'))
                ->values()
                ->all(),
            'type_titles' => $this->types
                ->map(fn (DutyType $type) => $type->getTranslation('title', 'lt'))
                ->filter()
                ->values()
                ->all(),
            'type_ids' => $this->types->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            // Names + ids stay index-aligned so the detail pane can render clickable member links.
            'current_user_names' => $currentUsers->pluck('name')->values()->all(),
            'current_user_ids' => $currentUsers->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            'current_users_count' => $currentUsersCount,
            'previous_user_names' => $previousUsers->pluck('name')->values()->all(),
            'previous_user_ids' => $previousUsers->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            'created_at' => $this->created_at->timestamp,
        ];
    }

    /** @return HasMany<Dutiable, $this> */
    public function dutiables(): HasMany
    {
        return $this->hasMany(Dutiable::class);
    }

    /** Concurrent manual terms on the same duty are allowed when holders are distinguished by study scope. */
    public function allowsConcurrentTerms(): bool
    {
        return $this->contacts_grouping === 'study_program';
    }

    /** @return array<string, int> */
    public function historyCounts(): array
    {
        return ['entities.dutiable.model' => $this->dutiables()->count()];
    }

    /**
     * Membership history is deliberately permanent — removing a member stamps
     * `dutiables.end_date` instead of deleting the row, and `dutiables.duty_id`
     * restricts deletes. A duty that ever had a member therefore cannot be erased
     * without destroying that history, so permanent deletion is refused.
     *
     * Reads a pre-loaded `dutiables_count` when the caller eager-loaded it
     * (see DutyController::index), which keeps the admin table free of N+1.
     */
    public function forceDeleteBlockedReason(): ?string
    {
        $dutiableCount = $this->dutiables_count ?? $this->dutiables()->count();

        if ($dutiableCount < 1) {
            return null;
        }

        return __('trash.blocked.duty_has_membership_history', ['count' => $dutiableCount]);
    }

    /**
     * Appendable form of {@see forceDeleteBlockedReason()} so the admin index can
     * serialize the reason per row and disable the action in the table.
     */
    public function getForceDeleteBlockedReasonAttribute(): ?string
    {
        return $this->forceDeleteBlockedReason();
    }

    /**
     * Every term ever held, including ended terms. Use {@see current_users()} for current holders.
     *
     * @return MorphToMany<User, $this, Dutiable, 'pivot'>
     */
    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'dutiable')
            ->using(Dutiable::class)
            ->withPivot(['id', 'via_dutiable_id', 'tenant_id', 'start_date', 'end_date', 'additional_photo', 'additional_photo_focal_point', 'photo_media_id', 'curator_lead_photo_media_id', 'additional_email', 'use_original_duty_name', 'description', 'study_degrees', 'study_program_note', 'languages']);
    }

    public function current_users(): MorphToMany
    {
        return $this->users()
            ->where(function ($query): void {
                $query->whereDate('dutiables.start_date', '<=', now()->toDateString())
                    ->where(function ($q): void {
                        $q->whereNull('dutiables.end_date')
                            ->orWhereDate('dutiables.end_date', '>=', today());
                    });
            })
            ->withTimestamps();
    }

    /** @return MorphToMany<User, $this, Dutiable, 'pivot'> */
    public function current_or_upcoming_users(): MorphToMany
    {
        return $this->users()
            ->where(fn ($query) => $query->whereNull('dutiables.end_date')
                ->orWhereDate('dutiables.end_date', '>=', today()))
            ->withTimestamps();
    }

    public function previous_users(): MorphToMany
    {
        return $this->users()
            ->where(function ($query): void {
                $query->whereNotNull('dutiables.end_date')
                    ->whereDate('dutiables.end_date', '<', today());
            })
            ->withTimestamps();
    }

    /** @return HasMany<ResponsibilityExemption, $this> */
    public function responsibilityExemptions(): HasMany
    {
        return $this->hasMany(ResponsibilityExemption::class);
    }

    /**
     * Responsibilities given to this duty itself; `roles()` also holds those it gets through its
     * types and institution.
     *
     * @return MorphMany<ResponsibilityGrant, $this>
     */
    public function responsibilityGrants(): MorphMany
    {
        return $this->morphMany(ResponsibilityGrant::class, 'grantee');
    }

    /**
     * Spatie's role API on a duty writes direct grants; the projection, not this call, writes
     * `model_has_roles`, so a role given here survives the next re-projection.
     *
     * @param  string|int|array<int, mixed>|Role|\Illuminate\Support\Collection<int, mixed>|\BackedEnum  ...$roles
     */
    public function assignRole(...$roles): static
    {
        throw_unless($this->exists, \LogicException::class, 'Save the duty before granting it responsibilities.');

        foreach ($this->collectRoles($roles) as $roleId) {
            $this->responsibilityGrants()->firstOrCreate(['role_id' => $roleId, 'scope_type' => null, 'scope_id' => null]);
        }

        return $this->afterGrantsChanged();
    }

    /**
     * @param  string|int|array<int, mixed>|Role|\Illuminate\Support\Collection<int, mixed>|\BackedEnum  ...$role
     */
    public function removeRole(...$role): static
    {
        $this->responsibilityGrants()->whereIn('role_id', $this->collectRoles($role))->get()->each->delete();

        return $this->afterGrantsChanged();
    }

    /**
     * @param  string|int|array<int, mixed>|Role|\Illuminate\Support\Collection<int, mixed>|\BackedEnum  ...$roles
     */
    public function syncRoles(...$roles): static
    {
        $roleIds = $this->collectRoles($roles);

        $this->responsibilityGrants()->whereNotIn('role_id', $roleIds)->get()->each->delete();

        return $this->assignRole($roleIds);
    }

    /**
     * Duties holding the responsibility that carries the purpose, however it was granted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function holdingPurpose(Builder $query, ResponsibilityPurpose $purpose): void
    {
        $query->whereHas('roles', fn (Builder $roles) => $roles->where('purpose', $purpose));
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function vacant(Builder $query): void
    {
        $query->notArchived()->whereDoesntHave('current_users');
    }

    private function afterGrantsChanged(): static
    {
        $this->unsetRelation('roles');
        $this->forgetWildcardPermissionIndex();

        return $this;
    }

    /** @return BelongsToMany<DutyType, $this, DutyDutyType> */
    public function types(): BelongsToMany
    {
        return $this->belongsToMany(DutyType::class)->using(DutyDutyType::class);
    }

    /** @return BelongsTo<Duty, $this> */
    public function baseDuty(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    /** @return HasMany<Duty, $this> */
    public function nestedDuties(): HasMany
    {
        return $this->hasMany(self::class, 'base_duty_id');
    }

    /** @return BelongsTo<Institution, $this> */
    public function cadenceInstitution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'cadence_institution_id');
    }

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** @return BelongsTo<Institution, $this> */
    public function archiveInstitution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id')->withTrashed();
    }

    private function archiveInstitutionModel(): ?Institution
    {
        if ($this->relationLoaded('institution') && $this->institution !== null) {
            return $this->institution;
        }

        return $this->loadMissing('archiveInstitution')->archiveInstitution;
    }

    // it has only one tenant all times, but it's better to have this method with this name
    public function tenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institution(), (new Institution)->tenant());
    }

    public function meetings(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institution(), (new Institution)->meetings());
    }

    /**
     * The files of the duty's institution, which `documents.*.own` reaches.
     */
    public function documents(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institution(), (new Institution)->documents());
    }

    public function agendaItems(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institution(), (new Institution)->meetings(), (new Meeting)->agendaItems());
    }

    // TODO: tasks should not be completable through duties, only by users
    public function tasks(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->users(), (new User)->tasks());
    }

    public function reservations(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->users(), (new User)->reservations());
    }

    public function resources(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->tenants(), (new Tenant)->resources());
    }

    /**
     * Duties that are automatically granted when a user holds this duty.
     *
     * @return BelongsToMany<Duty, $this>
     */
    public function exOfficioTargetDuties(): BelongsToMany
    {
        return $this->belongsToMany(Duty::class, 'ex_officio_duties', 'source_duty_id', 'target_duty_id');
    }

    /**
     * Duties that automatically grant this duty.
     *
     * @return BelongsToMany<Duty, $this>
     */
    public function exOfficioSourceDuties(): BelongsToMany
    {
        return $this->belongsToMany(Duty::class, 'ex_officio_duties', 'target_duty_id', 'source_duty_id');
    }

    /**
     * Names the duty went by before, newest first.
     *
     * @return HasMany<DutyName, $this>
     */
    public function formerNames(): HasMany
    {
        return $this->hasMany(DutyName::class)->orderByDesc('used_until');
    }

    /**
     * The name the duty carried on a given day, so a term from 2019 reads as it did then.
     *
     * @return array<string, string>|string|null
     */
    public function nameOn(\DateTimeInterface|string|null $date): array|string|null
    {
        if ($date === null) {
            return $this->name;
        }

        $day = Carbon::parse($date)->toDateString();

        // Oldest first: the earliest rename after the day is the name in force on it.
        $former = $this->formerNames
            ->sortBy(fn (DutyName $name) => $name->used_until->toDateString())
            ->first(fn (DutyName $name) => $name->used_until->toDateString() >= $day);

        return $former->name ?? $this->name;
    }

    /**
     * Duties whose work this one took over (e.g. a combined coordinator split in two).
     *
     * @return BelongsToMany<Duty, $this, DutySuccession>
     */
    public function predecessors(): BelongsToMany
    {
        return $this->belongsToMany(Duty::class, 'duty_successions', 'successor_id', 'predecessor_id')
            ->using(DutySuccession::class)->withPivot(['id', 'effective_on'])->withTimestamps();
    }

    /**
     * Resolve a succession id through this, so a crafted id cannot reach another duty's history.
     *
     * @return HasMany<DutySuccession, $this>
     */
    public function predecessorLinks(): HasMany
    {
        return $this->hasMany(DutySuccession::class, 'successor_id');
    }

    /** @return BelongsToMany<Duty, $this, DutySuccession> */
    public function successors(): BelongsToMany
    {
        return $this->belongsToMany(Duty::class, 'duty_successions', 'predecessor_id', 'successor_id')
            ->using(DutySuccession::class)->withPivot(['id', 'effective_on'])->withTimestamps();
    }

    /** Additional tenants whose admins may assign their own reps to this duty, with per-tenant quotas. */
    public function assignableTenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'duty_tenant')->withPivot(['quota'])->withTimestamps();
    }

    #[\Override]
    protected static function booted()
    {
        static::saving(function (Duty $duty): void {
            if ($duty->exists && $duty->isDirty('institution_id') && $duty->dutiables()->notEnded()->exists()
                && ! Institution::withTrashed()->notArchived()->whereKey($duty->institution_id)->exists()) {
                throw ValidationException::withMessages([
                    'institution_id' => __('forms.helpers.institution_assignment_closed'),
                ]);
            }
        });

        static::updated(function (Duty $duty): void {
            if ($duty->wasChanged('name')) {
                FileableNameUpdated::dispatch($duty);
            }
        });

        // Trashing keeps direct grants for a restore; no foreign key removes them with the duty.
        static::forceDeleting(fn (Duty $duty) => $duty->responsibilityGrants()->get()->each->delete());

        static::deleted(function (Duty $duty): void {
            $duty->reindexRelatedSearchDocuments();
            ProjectDutyResponsibilities::forDuties([$duty->id]);
        });
        static::restored(function (Duty $duty): void {
            $duty->reindexRelatedSearchDocuments();
            ProjectDutyResponsibilities::forDuties([$duty->id]);
        });
        static::saved(function (Duty $duty): void {
            if ($duty->wasChanged(['name', 'institution_id', 'order'])) {
                app(ContactSearchIndexSynchronizer::class)->dutyChanged($duty);
            }

            // Institution grants follow the duty to its new institution.
            if ($duty->wasRecentlyCreated || $duty->wasChanged('institution_id')) {
                ProjectDutyResponsibilities::forDuties([$duty->id]);
            }
        });
    }

    protected function reindexRelatedSearchDocuments(): void
    {
        app(ContactSearchIndexSynchronizer::class)->dutyChanged($this);
    }
}
