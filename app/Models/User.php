<?php

namespace App\Models;

use App\Contracts\GuardsForceDelete;
use App\Contracts\ImageMediaOwner;
use App\Helpers\AddressivizeHelper;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\ReservationUser;
use App\Models\Traits\GuardsForceDeleteWhenReferenced;
use App\Models\Traits\HasImageMedia;
use App\Models\Traits\HasNotificationPreferences;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\HasUIPreferences;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use App\Services\ContactSearchIndexSynchronizer;
use App\Services\ModelAuthorizer;
use App\Services\NotificationRouter;
use App\Services\TreeOrnamentPresenter;
use App\Services\Typesense\SearchText;
use App\Support\DutyPriority;
use App\Support\PushEndpoints;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use NotificationChannels\WebPush\PushSubscription;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $facebook_url
 * @property string $name
 * @property array|string|null $pronouns
 * @property bool $show_pronouns
 * @property string|null $password
 * @property int $is_active
 * @property string|null $email_verified_at
 * @property string|null $remember_token
 * @property Carbon|null $last_action
 * @property array<array-key, mixed>|null $tutorial_progress
 * @property array $notification_preferences
 * @property array $ui_preferences
 * @property string|null $microsoft_token
 * @property Carbon $updated_at
 * @property Carbon $created_at
 * @property string|null $profile_photo_path
 * @property string|null $profile_photo_focal_point
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Comment> $authoredComments
 * @property-read Collection<int, Problem> $createdProblems
 * @property-read InstitutionSecretary|ReservationUser|InstitutionFollow|Dutiable|null $pivot
 * @property-read Collection<int, Duty> $current_duties
 * @property-read Collection<int, Duty> $current_or_upcoming_duties
 * @property-read Collection<int, Tenant> $current_or_upcoming_tenants
 * @property-read Collection<int, Dutiable> $dutiables
 * @property-read Collection<int, Duty> $duties
 * @property-read Collection<int, Institution> $followedInstitutions
 * @property-read string|null $force_delete_blocked_reason
 * @property-read array $translatable_columns_from
 * @property-read mixed $has_password
 * @property-read Collection<int, InstitutionCheckIn> $institutionCheckIns
 * @property-read Collection<int, Institution> $institutions
 * @property-read Collection<int, LearningProgress> $learningProgress
 * @property int|null $profile_photo_media_id
 * @property-read Media|null $profilePhotoMedia
 * @property-read MediaCollection<int, Media> $media
 * @property-read Collection<int, UserMicrosoftIdentity> $microsoftIdentities
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read Collection<int, Permission> $permissions
 * @property-read Collection<int, Duty> $previous_duties
 * @property-read Collection<int, PushSubscription> $pushSubscriptions
 * @property-read ReservationDraft|null $reservationDraft
 * @property-read Collection<int, Reservation> $reservations
 * @property-read Collection<int, Role> $roles
 * @property-read Collection<int, Institution> $secretariedInstitutions
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Permission> $teams
 * @property-read Collection<int, Tenant> $tenants
 * @property-read mixed $translations
 * @property-read Collection<int, Duty> $upcoming_duties
 * @property-read int|null $tenants_count
 * @property-read int|null $current_or_upcoming_tenants_count
 * @property-read int|null $institutions_count
 *
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static Builder<static>|User former()
 * @method static Builder<static>|User newModelQuery()
 * @method static Builder<static>|User newQuery()
 * @method static Builder<static>|User notFormer()
 * @method static Builder<static>|User onlyTrashed()
 * @method static Builder<static>|User permission($permissions, bool $without = false)
 * @method static Builder<static>|User query()
 * @method static Builder<static>|User role($roles, ?string $guard = null, bool $without = false)
 * @method static Builder<static>|User superAdmins()
 * @method static Builder<static>|User team($teams, bool $without = false)
 * @method static Builder<static>|User whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|User whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|User whereLocale(string $column, string $locale)
 * @method static Builder<static>|User whereLocales(string $column, array $locales)
 * @method static Builder<static>|User whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|User withSearchableRelations()
 * @method static Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|User withoutPermission($permissions)
 * @method static Builder<static>|User withoutRole($roles, ?string $guard = null)
 * @method static Builder<static>|User withoutTeam($teams)
 * @method static Builder<static>|User withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'name', 'email', 'facebook_url', 'password', 'phone', 'profile_photo_path', 'profile_photo_focal_point', 'pronouns', 'show_pronouns',
    'notification_preferences',
    'ui_preferences',
])]
#[Hidden([
    'password',
    'remember_token',
    'email_verified_at',
    'tutorial_progress',
    'notification_preferences',
    'ui_preferences',
    'last_action',
    'microsoft_token',
    'profile_photo_media_id',
    'profilePhotoMedia',
    'media',
])]
class User extends Authenticatable implements GuardsForceDelete, ImageMediaOwner
{
    use GuardsForceDeleteWhenReferenced, HasFactory, HasImageMedia, HasNotificationPreferences, HasPushSubscriptions, HasRelationships, HasRoles, HasTranslations, HasUIPreferences, HasUlids, LogsModelActivity, LogsRelationshipChanges, Notifiable, Searchable, SoftDeletes;

    public const string PHOTOS = 'photos';

    /** 9999-12-31, for an open term and for people who never had one. */
    private const int NO_LAST_TERM_DAY = 253402214400;

    public $translatable = [
        'pronouns',
    ];

    #[\Override]
    protected function casts(): array
    {
        return [
            // Explicit, because save() turns timestamps off for settings-only writes, which drops their implicit cast.
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'last_action' => 'datetime',
            'show_pronouns' => 'boolean',
            'profile_photo_media_id' => 'integer',
            'tutorial_progress' => 'array',
            'notification_preferences' => 'array',
            'ui_preferences' => 'array',
        ];
    }

    /**
     * Columns that record a user's own state rather than who they are or what they may access.
     */
    public const BOOKKEEPING_ATTRIBUTES = [
        'ui_preferences', 'notification_preferences', 'tutorial_progress',
        'last_action', 'last_changelog_check', 'remember_token', 'microsoft_token', 'updated_at',
    ];

    /**
     * Whether the last save changed only bookkeeping columns, so access caches, search and syncs can skip it.
     */
    public function changedOnlyBookkeeping(): bool
    {
        return ! $this->wasRecentlyCreated
            && array_diff(array_keys($this->getChanges()), self::BOOKKEEPING_ATTRIBUTES) === [];
    }

    public function searchIndexShouldBeUpdated(): bool
    {
        return ! $this->changedOnlyBookkeeping();
    }

    /**
     * notification_preferences and ui_preferences are large JSON blobs that
     * churn on every settings tweak; password is already covered by the
     * global default_except_attributes exclusion.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()
            ->logExcept(['notification_preferences', 'ui_preferences', 'profile_photo_media_id']);
    }

    /**
     * Get the engine used to index the model.
     * Users should use Typesense for admin search.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with(['current_duties.institution.tenant', 'current_duties.institution.types', 'current_duties.types', 'previous_duties', 'duties', 'profilePhotoMedia']);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['current_duties.institution.tenant', 'current_duties.institution.types', 'current_duties.types', 'previous_duties', 'duties', 'profilePhotoMedia']);

        // The first one stands beside the name in search results.
        $currentDuties = DutyPriority::sort($this->current_duties);
        // Order previous duties most-recent-first so the freshest history surfaces first.
        $previousDuties = $this->previous_duties->sortByDesc(fn (Duty $duty) => $duty->pivot?->end_date)->values();

        $tenantIds = $currentDuties->pluck('institution.tenant_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $institutionIds = $currentDuties->pluck('institution_id')
            ->filter()
            ->unique()
            ->values()
            ->map(fn ($id) => (string) $id)
            ->all();

        $tenantShortname = $currentDuties->first()?->institution?->tenant?->shortname;

        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'profile_photo_url' => $this->imageData('profile_photo')['thumb'] ?? ($this->profile_photo_path ?: null),
            'tenant_ids' => $tenantIds,
            'tenant_shortname' => $tenantShortname,
            'institution_ids' => $institutionIds,
            // Current duties are indexed (and weighted) above previous ones for search relevance.
            // Names + ids are kept index-aligned so the detail pane can render clickable links.
            'pronouns_lt' => $this->show_pronouns ? $this->getTranslation('pronouns', 'lt', false) : '',
            'pronouns_en' => $this->show_pronouns ? $this->getTranslation('pronouns', 'en', false) : '',
            'current_duty_names_lt' => $currentDuties->map(fn (Duty $duty) => $duty->getTranslation('name', 'lt'))->all(),
            'current_duty_names_en' => $currentDuties->map(fn (Duty $duty) => $duty->getTranslation('name', 'en'))->all(),
            'current_duty_use_original_names' => $currentDuties->map(fn (Duty $duty) => (bool) $duty->pivot?->use_original_duty_name)->all(),
            'previous_duty_names_lt' => $previousDuties->map(fn (Duty $duty) => $duty->getTranslation('name', 'lt'))->all(),
            'previous_duty_names_en' => $previousDuties->map(fn (Duty $duty) => $duty->getTranslation('name', 'en'))->all(),
            'previous_duty_use_original_names' => $previousDuties->map(fn (Duty $duty) => (bool) $duty->pivot?->use_original_duty_name)->all(),
            'current_duty_names' => $currentDuties->pluck('name')->values()->all(),
            'current_duty_ids' => $currentDuties->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            'previous_duty_names' => $previousDuties->pluck('name')->values()->all(),
            'previous_duty_ids' => $previousDuties->pluck('id')->map(fn ($id) => (string) $id)->values()->all(),
            // Raw, index-aligned term dates: a pre-computed "2021–dabar" would go stale when a term ends.
            'term_start_dates' => $this->duties->map(fn (Duty $duty) => $duty->pivot?->start_date?->toDateString() ?? '')->values()->all(),
            'term_end_dates' => $this->duties->map(fn (Duty $duty) => $duty->pivot?->end_date?->toDateString() ?? '')->values()->all(),
            'last_term_day' => $this->lastTermDay(),
            'is_active' => $this->deleted_at === null,
            'created_at' => $this->created_at->timestamp,
        ];
    }

    /** Unix day the last term ends, so a search can tell former people apart without a nightly reindex. */
    private function lastTermDay(): int
    {
        $endDates = $this->duties->map(fn (Duty $duty) => $duty->pivot?->end_date);

        return $endDates->isEmpty() || $endDates->contains(null)
            ? self::NO_LAST_TERM_DAY
            : (int) $endDates->map(fn (\DateTimeInterface $date) => Carbon::parse($date->format('Y-m-d'), 'UTC')->timestamp)->max();
    }

    /**
     * Check if user has a password set
     */
    protected function hasPassword(): Attribute
    {
        return Attribute::make(get: fn () => ! empty($this->getAttributeValue('password')));
    }

    public function routeNotificationForMail(Notification $notification): array|string
    {
        return app(NotificationRouter::class)->routeForMail($this, $notification);
    }

    /** @return Collection<int, PushSubscription> */
    public function routeNotificationForWebPush(): Collection
    {
        return $this->pushSubscriptions->filter(fn (PushSubscription $subscription): bool => PushEndpoints::allows($subscription->endpoint))->values();
    }

    /** @return MorphToMany<Duty, $this, Dutiable, 'pivot'> */
    public function duties(): MorphToMany
    {
        return $this->morphToMany(Duty::class, 'dutiable')
            ->using(Dutiable::class)
            ->withPivot(['id', 'via_dutiable_id', 'tenant_id', 'start_date', 'end_date', 'additional_photo', 'additional_photo_focal_point', 'photo_media_id', 'curator_lead_photo_media_id', 'additional_email', 'use_original_duty_name', 'description', 'study_degrees', 'study_program_note', 'languages']);
    }

    public function previous_duties(): MorphToMany
    {
        return $this->duties()
            ->where(function ($query): void {
                $query->whereNotNull('dutiables.end_date')
                    ->whereDate('dutiables.end_date', '<', today());
            })
            ->withTimestamps();
    }

    /** @return HasMany<UserMicrosoftIdentity, $this> */
    public function microsoftIdentities(): HasMany
    {
        return $this->hasMany(UserMicrosoftIdentity::class);
    }

    /**
     * @return MorphToMany<Duty, $this, Dutiable, 'pivot'>
     */
    public function current_duties(): MorphToMany
    {
        return $this->duties()
            ->where(function ($query): void {
                $query->whereDate('dutiables.start_date', '<=', now()->toDateString())
                    ->where(function ($q): void {
                        $q->whereNull('dutiables.end_date')
                            ->orWhereDate('dutiables.end_date', '>=', today());
                    });
            })
            ->withTimestamps();
    }

    /**
     * Duties whose terms have not ended, including terms that have yet to start because
     * permissions start before the term does. To find who holds a duty now or whom to
     * contact, use {@see current_duties()}.
     *
     * @return MorphToMany<Duty, $this, Dutiable, 'pivot'>
     */
    public function current_or_upcoming_duties(): MorphToMany
    {
        return $this->duties()
            ->where(fn ($query) => $query->whereNull('dutiables.end_date')
                ->orWhereDate('dutiables.end_date', '>=', today()));
    }

    /**
     * Had a term, and none is current or upcoming. People with no terms at all are not former.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function former(Builder $query): void
    {
        $query->whereHas('duties')->whereDoesntHave('current_or_upcoming_duties');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function notFormer(Builder $query): void
    {
        $query->where(fn (Builder $people) => $people
            ->whereDoesntHave('duties')
            ->orWhereHas('current_or_upcoming_duties'));
    }

    /** @return MorphToMany<Duty, $this, Dutiable, 'pivot'> */
    public function upcoming_duties(): MorphToMany
    {
        return $this->current_or_upcoming_duties()
            ->whereDate('dutiables.start_date', '>', now()->toDateString());
    }

    public function registerMediaCollections(): void
    {
        $this->registerImageCollection(self::PHOTOS, single: false);
    }

    /** @return BelongsTo<Media, $this> */
    public function profilePhotoMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'profile_photo_media_id');
    }

    protected function mediaForImageSlot(string $collection): ?Media
    {
        if ($collection !== 'profile_photo') {
            return $this->getFirstMedia($collection);
        }

        return $this->referencedImage('profilePhotoMedia', $this->profile_photo_media_id);
    }

    /**
     * profile_photo_path and its focal point stay as a cache of the media for the many avatar
     * lists that select only a few user columns.
     */
    public function imageCacheColumns(): array
    {
        return ['profile_photo' => ['url' => 'profile_photo_path', 'focal' => 'profile_photo_focal_point', 'conversion' => 'thumb']];
    }

    public function afterImageMediaChanged(string $collection): void
    {
        $this->unsetRelation('media');

        if (! $this->trashed()) {
            $this->searchable();
        }

        app(ContactSearchIndexSynchronizer::class)->userChanged($this);
    }

    /** Settings, tokens and presence a person changes for themselves; none of them is an edit of the member record. */
    private const array UNTIMESTAMPED_ATTRIBUTES = [
        'ui_preferences', 'notification_preferences', 'tutorial_progress', 'last_changelog_check',
        'last_action', 'microsoft_token', 'remember_token',
    ];

    /** @param  array<string, mixed>  $options */
    #[\Override]
    public function save(array $options = []): bool
    {
        if ($this->exists && $this->isDirty() && array_diff(array_keys($this->getDirty()), self::UNTIMESTAMPED_ATTRIBUTES) === []) {
            return static::withoutTimestamps(fn (): bool => parent::save($options));
        }

        return parent::save($options);
    }

    /** @var list<int> */
    private array $cascadingOrnamentYears = [];

    #[\Override]
    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if ($user->wasChanged(['name', 'email', 'profile_photo_path', 'profile_photo_focal_point'])) {
                app(ContactSearchIndexSynchronizer::class)->userChanged($user);
            }
        });

        static::deleted(fn (User $user) => app(ContactSearchIndexSynchronizer::class)->userChanged($user));
        static::restored(fn (User $user) => app(ContactSearchIndexSynchronizer::class)->userChanged($user));

        static::forceDeleting(function (User $user): void {
            $user->cascadingOrnamentYears = TreeOrnament::query()->where('user_id', $user->id)->pluck('year')->all();
            $user->getConnection()->table('approvals')->where('user_id', $user->id)
                ->update(['user_name' => $user->name, 'updated_at' => DB::raw('updated_at')]);
            $user->getConnection()->table('approvals')->where('reverted_by_id', $user->id)
                ->update(['reverted_by_name' => $user->name, 'updated_at' => DB::raw('updated_at')]);
        });
        static::forceDeleted(function (User $user): void {
            $years = $user->cascadingOrnamentYears;
            $user->cascadingOrnamentYears = [];

            if ($years !== []) {
                $user->getConnection()->afterCommit(function () use ($years): void {
                    foreach ($years as $year) {
                        TreeOrnamentPresenter::forgetBadges($year);
                    }
                });
            }
        });
    }

    /** @return MorphMany<Dutiable, $this> */
    public function dutiables(): MorphMany
    {
        return $this->morphMany(Dutiable::class, 'dutiable');
    }

    /**
     * Tenants from all terms, including ended ones. Use {@see ModelAuthorizer::scope()}
     * for permissions and {@see current_or_upcoming_tenants()} for unit membership.
     *
     * @return HasManyDeep<Tenant, $this>
     */
    public function tenants(): HasManyDeep
    {
        /** @var HasManyDeep<Tenant, $this> $tenants */
        $tenants = $this->hasManyDeepFromRelations($this->duties(), (new Duty)->institution(), (new Institution)->tenant());

        return $tenants;
    }

    /** @return HasManyDeep<Tenant, $this> */
    public function current_or_upcoming_tenants(): HasManyDeep
    {
        return $this->tenants()
            ->where(fn ($query) => $query->whereNull('dutiables.end_date')
                ->orWhereDate('dutiables.end_date', '>=', today()));
    }

    /** @return BelongsToMany<Task, $this> */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class);
    }

    public function institutions(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->duties(), (new Duty)->institution());
    }

    /**
     * Institutions this user is nominated to look after as secretary (O22).
     *
     * Grants the tasks, the notifications and `.own` visibility — never membership,
     * so this must not be merged into institutions()/duties() anywhere.
     *
     * @return BelongsToMany<Institution, $this, InstitutionSecretary, 'pivot'>
     */
    public function secretariedInstitutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class, 'institution_secretaries')
            ->using(InstitutionSecretary::class)
            ->withPivot('cadence_id')
            ->withTimestamps();
    }

    /**
     * Institutions the user is explicitly following.
     */
    public function followedInstitutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class, 'institution_follows')
            ->using(InstitutionFollow::class)
            ->withTimestamps();
    }

    /**
     * Check if the user is following a specific institution.
     */
    public function follows(Institution $institution): bool
    {
        return $this->followedInstitutions()->where('institution_id', $institution->id)->exists();
    }

    /**
     * Whether the user holds a seat there now. A former member is not, so they may follow it.
     */
    public function hasInstitution(Institution $institution): bool
    {
        return $this->current_duties()->where('duties.institution_id', $institution->id)->exists();
    }

    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class)->using(ReservationUser::class)->withTimestamps();
    }

    /** @return HasOne<ReservationDraft, $this> */
    public function reservationDraft(): HasOne
    {
        return $this->hasOne(ReservationDraft::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(config('permission.super_admin_role_name'));
    }

    /** @param  Builder<User>  $query */
    #[Scope]
    protected function superAdmins(Builder $query): void
    {
        $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', config('permission.super_admin_role_name')));
    }

    public function addressivizedName(): string
    {
        return AddressivizeHelper::addressivizeEveryWord($this->name);
    }

    /** @return HasMany<Comment, $this> */
    public function authoredComments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<InstitutionCheckIn, $this> */
    public function institutionCheckIns(): HasMany
    {
        return $this->hasMany(InstitutionCheckIn::class);
    }

    /** @return HasMany<Problem, $this> */
    public function createdProblems(): HasMany
    {
        return $this->hasMany(Problem::class, 'created_by');
    }

    public function forceDeleteBlockedReason(): ?string
    {
        return $this->forceDeleteReasonFor([
            'trash.blockers.comments' => $this->countedRelation('authoredComments'),
            'trash.blockers.check_ins' => $this->countedRelation('institutionCheckIns'),
            'trash.blockers.reported_problems' => $this->countedWithTrashed('createdProblems'),
        ]);
    }

    /** @return HasMany<LearningProgress, $this> */
    public function learningProgress(): HasMany
    {
        return $this->hasMany(LearningProgress::class);
    }
}
