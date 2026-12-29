<?php

namespace App\Models;

use App\Actions\ForgetUserAccess;
use App\Actions\GetInstitutionManagers;
use App\Actions\ResyncTaskAssigneesForCadence;
use App\Contracts\Commentable;
use App\Contracts\GuardsForceDelete;
use App\Contracts\ImageMediaOwner;
use App\Contracts\KeepsHistory;
use App\Contracts\SharepointFileableContract;
use App\Enums\AgendaItemTemplate;
use App\Enums\MeetingKind;
use App\Enums\TenantType;
use App\Events\FileableNameUpdated;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\InstitutionInstitutionType;
use App\Models\Pivots\InstitutionMeeting;
use App\Models\Pivots\InstitutionSuccession;
use App\Models\Traits\GuardsForceDeleteWhenReferenced;
use App\Models\Traits\HasActiveFlag;
use App\Models\Traits\HasArchive;
use App\Models\Traits\HasComments;
use App\Models\Traits\HasImageMedia;
use App\Models\Traits\HasPublicSearchMirror;
use App\Models\Traits\HasSharepointFiles;
use App\Models\Traits\HasTasks;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use App\Models\Traits\RetiresPublicUrls;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\InstitutionActivityStatusService;
use App\Services\InstitutionRelationService;
use App\Services\InstitutionScopeResolver;
use App\Services\PublicUrlService;
use App\Services\RepStatisticsScope;
use App\Services\Typesense\SearchText;
use App\Settings\MeetingSettings;
use App\Support\LocalizedRouteSlugs;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property array|string|null $name
 * @property array|string|null $short_name
 * @property string $alias
 * @property array|string|null $description
 * @property array|string|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property array|string|null $working_hours
 * @property string|null $website
 * @property string|null $logo_url
 * @property string|null $facebook_url
 * @property string|null $instagram_url
 * @property int|null $tenant_id
 * @property bool $is_active
 * @property int|null $meeting_periodicity_days
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property Carbon|null $archived_at
 * @property bool $is_public
 * @property-read Collection<int, InstitutionCheckIn> $activeCheckIns
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, FileableFile> $availableFiles
 * @property string|null $cadence_institution_id
 * @property-read Collection<int, CadenceStart> $cadenceStarts
 * @property-read Collection<int, InstitutionCheckIn> $checkIns
 * @property-read Collection<int, Comment> $comments
 * @property-read Collection<int, Document> $documents
 * @property-read Collection<int, Duty> $duties
 * @property-read Collection<int, FileableFile> $fileableFiles
 * @property-read InstitutionInstitutionType|InstitutionSecretary|InstitutionSuccession|InstitutionMeeting|InstitutionFollow|null $pivot
 * @property-read Collection<int, User> $followers
 * @property-read string|null $force_delete_blocked_reason
 * @property-read bool $has_protocol
 * @property-read bool $has_report
 * @property-read bool $is_archived
 * @property-read array $translatable_columns_from
 * @property-read mixed $governance_scope
 * @property-read mixed $has_public_meetings
 * @property-read Collection<int, InstitutionLink> $incomingLinks
 * @property-read mixed $maybe_short_name
 * @property-read MediaCollection<int, Media> $media
 * @property-read Collection<int, Meeting> $meetings
 * @property-read Collection<int, InstitutionLink> $outgoingLinks
 * @property-read Collection<int, InstitutionSuccession> $predecessorLinks
 * @property-read Collection<int, Institution> $predecessors
 * @property-read Collection<int, Problem> $problems
 * @property-read Collection<int, PublicUrl> $publicUrls
 * @property-read Collection<int, ResponsibilityGrant> $responsibilityGrants
 * @property-read Collection<int, Comment> $rootComments
 * @property-read Collection<int, User> $secretaries
 * @property-read Collection<int, InstitutionSecretary> $secretaryAssignments
 * @property-read Collection<int, StudyProgram> $studyPrograms
 * @property-read Collection<int, Institution> $successors
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Task> $tasksFromMeetings
 * @property-read Tenant|null $tenant
 * @property-read Tenant|null $tenants
 * @property-read mixed $translations
 * @property-read Collection<int, InstitutionType> $types
 * @property-read Collection<int, User> $users
 * @property-read int|null $tasks_from_meetings_count
 * @property-read int|null $users_count
 *
 * @method static Builder<static>|Institution archived()
 * @method static \Database\Factories\InstitutionFactory factory($count = null, $state = [])
 * @method static Builder<static>|Institution hasActiveDuties()
 * @method static Builder<static>|Institution newModelQuery()
 * @method static Builder<static>|Institution newQuery()
 * @method static Builder<static>|Institution notArchived()
 * @method static Builder<static>|Institution onlyTrashed()
 * @method static Builder<static>|Institution pkpAlias(string $alias)
 * @method static Builder<static>|Institution publiclyVisible()
 * @method static Builder<static>|Institution query()
 * @method static Builder<static>|Institution whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Institution whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Institution whereLocale(string $column, string $locale)
 * @method static Builder<static>|Institution whereLocales(string $column, array $locales)
 * @method static Builder<static>|Institution whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|Institution withSearchableRelations()
 * @method static Builder<static>|Institution withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Institution withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class Institution extends Model implements Commentable, GuardsForceDelete, ImageMediaOwner, KeepsHistory, SharepointFileableContract
{
    use GuardsForceDeleteWhenReferenced, HasActiveFlag, HasArchive, HasComments, HasFactory, HasImageMedia, HasPublicSearchMirror, HasRelationships, HasSharepointFiles, HasTasks, HasTranslations, HasUlids, LogsModelActivity, LogsRelationshipChanges, RetiresPublicUrls, Searchable, SoftDeletes;

    public $translatable = ['name', 'short_name', 'description', 'address', 'working_hours'];

    #[\Override]
    protected $attributes = ['is_public' => true];

    #[\Override]
    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }

    /** Off when the old alias was shared by several institutions: it cannot redirect to one of them. */
    public bool $recordsLegacyUrl = true;

    /**
     * `description` is Tiptap `full` preset HTML, rendered with `v-html` on the
     * public institution page and contact cards (ShowInstitution.vue,
     * InstitutionFigure.vue, NewInstitutionCard.vue).
     */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    /**
     * @return HasMany<Duty, $this>
     */
    public function duties(): HasMany
    {
        return $this->hasMany(Duty::class);
    }

    /** @return HasMany<CadenceStart, $this> */
    public function cadenceStarts(): HasMany
    {
        return $this->hasMany(CadenceStart::class)->orderBy('date');
    }

    /** @return BelongsTo<Institution, $this> */
    public function cadenceInstitution(): BelongsTo
    {
        return $this->belongsTo(self::class, 'cadence_institution_id');
    }

    /** @return HasMany<Duty, $this> */
    public function cadenceDutyFollowers(): HasMany
    {
        return $this->hasMany(Duty::class, 'cadence_institution_id');
    }

    /** @return HasMany<Institution, $this> */
    public function cadenceInstitutionFollowers(): HasMany
    {
        return $this->hasMany(self::class, 'cadence_institution_id');
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('archived_at'))->where($this->qualifyColumn('is_public'), true);
    }

    public function isPubliclyVisible(): bool
    {
        return ! $this->trashed() && ! $this->isArchived() && $this->is_public;
    }

    /** `/{lang}/{alias}` of these institutions redirects to their contacts page. */
    #[Scope]
    protected function pkpAlias(Builder $query, string $alias): void
    {
        $query->where('alias', $alias)->whereHas('types', fn (Builder $types) => $types->where('slug', 'pkp'));
    }

    public function scopeHasActiveDuties($query)
    {
        return $query->whereHas('duties.current_users');
    }

    /** @return BelongsToMany<InstitutionType, $this, InstitutionInstitutionType> */
    public function types(): BelongsToMany
    {
        return $this->belongsToMany(InstitutionType::class)->using(InstitutionInstitutionType::class);
    }

    /**
     * Responsibilities every duty in this institution receives; rare, for membership-wide access.
     *
     * @return MorphMany<ResponsibilityGrant, $this>
     */
    public function responsibilityGrants(): MorphMany
    {
        return $this->morphMany(ResponsibilityGrant::class, 'grantee');
    }

    /** @return BelongsToMany<StudyProgram, $this> */
    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(StudyProgram::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return MorphMany<PublicUrl, $this> */
    public function publicUrls(): MorphMany
    {
        return $this->morphMany(PublicUrl::class, 'urlable')->latest();
    }

    public function publicUrl(string $locale): ?string
    {
        if (blank($this->alias)) {
            return null;
        }

        return self::publicBaseUrl($this->tenant, $locale).'/'.$this->alias;
    }

    /**
     * PKP tenants have no site of their own, so their institutions live on www
     * (mirrors useInstitutionCard.ts).
     */
    public static function publicBaseUrl(?Tenant $tenant, string $locale = 'lt'): string
    {
        $subdomain = $tenant === null || $tenant->isMain() || $tenant->type === TenantType::Pkp ? 'www' : $tenant->subdomain();
        $url = LocalizedRouteSlugs::route('contacts.alias', [
            'subdomain' => $subdomain,
            'institution' => '__alias__',
        ], $locale);

        return substr($url, 0, (int) strrpos($url, '/'));
    }

    /**
     * Alias of {@see self::tenant()} for the callers that ask every model for its "tenants"
     * (ModelIndexer, eager loads shared with models that really do have many).
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenants(): BelongsTo
    {
        return $this->tenant();
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<InstitutionCheckIn, $this>
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(InstitutionCheckIn::class);
    }

    public function activeCheckIns(): HasMany
    {
        return $this->checkIns()
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
    }

    /**
     * @return BelongsToMany<Meeting, $this, InstitutionMeeting>
     */
    public function meetings(): BelongsToMany
    {
        return $this->belongsToMany(Meeting::class)->using(InstitutionMeeting::class);
    }

    /** @return BelongsToMany<Problem, $this> */
    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class);
    }

    /**
     * Get all tasks from meetings belonging to this institution.
     */
    public function tasksFromMeetings(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->meetings(), (new Meeting)->tasks());
    }

    public function lastMeeting(): ?Meeting
    {
        // get earliest in the future, or if none, latest in past meeting
        $futureMeeting = $this->meetings()->where('start_time', '>=', now())->orderBy('start_time', 'asc')->first();
        if ($futureMeeting) {
            /** @var Meeting $futureMeeting */
            return $futureMeeting;
        }

        $pastMeeting = $this->meetings()->where('start_time', '<', now())->orderBy('start_time', 'desc')->first();

        /** @var Meeting|null $pastMeeting */
        return $pastMeeting;
    }

    /** Every term ever held, including ended terms. Use GetInstitutionMembers for current holders. */
    public function users(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->duties(), (new Duty)->users());
    }

    /**
     * Users who are explicitly following this institution.
     *
     * @return BelongsToMany<User, $this, InstitutionFollow, 'pivot'>
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'institution_follows')
            ->using(InstitutionFollow::class)
            ->withTimestamps();
    }

    /**
     * People nominated to look after this body for a term (O22).
     *
     * Deliberately kept out of users()/duties(): a secretary carries the
     * institution's tasks and notifications without being a member of it, so
     * nothing here may leak into contacts, duty listings or the search index.
     *
     * @return BelongsToMany<User, $this, InstitutionSecretary, 'pivot'>
     */
    public function secretaries(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'institution_secretaries')
            ->using(InstitutionSecretary::class)
            ->withPivot('cadence_id')
            ->withTimestamps();
    }

    /**
     * The nomination rows themselves, for the roster editor.
     *
     * @return HasMany<InstitutionSecretary, $this>
     */
    public function secretaryAssignments(): HasMany
    {
        return $this->hasMany(InstitutionSecretary::class);
    }

    public function managers()
    {
        return GetInstitutionManagers::execute($this);
    }

    /** @return HasMany<InstitutionLink, $this> */
    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(InstitutionLink::class, 'source_institution_id');
    }

    /** @return HasMany<InstitutionLink, $this> */
    public function incomingLinks(): HasMany
    {
        return $this->hasMany(InstitutionLink::class, 'target_institution_id');
    }

    /**
     * The institutions whose work this one took over; grants no access to them.
     *
     * @return BelongsToMany<Institution, $this, InstitutionSuccession>
     */
    public function predecessors(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class, 'institution_successions', 'successor_id', 'predecessor_id')
            ->using(InstitutionSuccession::class)->withPivot(['id', 'effective_on'])->withTimestamps();
    }

    /**
     * Resolve a succession id through this, so a crafted id cannot reach another institution's history.
     *
     * @return HasMany<InstitutionSuccession, $this>
     */
    public function predecessorLinks(): HasMany
    {
        return $this->hasMany(InstitutionSuccession::class, 'successor_id');
    }

    /** @return BelongsToMany<Institution, $this, InstitutionSuccession> */
    public function successors(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class, 'institution_successions', 'predecessor_id', 'successor_id')
            ->using(InstitutionSuccession::class)->withPivot(['id', 'effective_on'])->withTimestamps();
    }

    /**
     * Get the name of the index for the model.
     */
    public function searchableAs(): string
    {
        return config('scout.prefix').'institutions';
    }

    /**
     * Get the engine used to index the model.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    public function scopeWithSearchableRelations(Builder $query): void
    {
        app(InstitutionActivityStatusService::class)->withSummary($query)
            ->with(['tenant', 'duties.current_users', 'duties.users']);
    }

    /**
     * @template TModel of Institution
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['tenant', 'duties.current_users', 'duties.users', 'types']);

        $currentUserNames = $this->duties
            ->flatMap(fn (Duty $duty) => $duty->current_users->pluck('name'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $dutyNames = $this->duties
            ->map(fn (Duty $duty) => $duty->getTranslation('name', 'lt'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'name_lt' => $this->getTranslation('name', 'lt') ?? '',
            'name_en' => $this->getTranslation('name', 'en'),
            'short_name_lt' => $this->getTranslation('short_name', 'lt'),
            'short_name_en' => $this->getTranslation('short_name', 'en'),
            'alias' => $this->alias,
            'email' => $this->email,
            'tenant_id' => $this->tenant_id,
            'tenant_ids' => $this->tenant_id ? [$this->tenant_id] : [],
            'tenant_shortname' => $this->tenant?->shortname,
            'type_titles_lt' => $this->types
                ->map(fn (InstitutionType $type) => (string) $type->getTranslation('title', 'lt'))
                ->values()
                ->all(),
            'type_titles_en' => $this->types
                ->map(fn (InstitutionType $type) => (string) $type->getTranslation('title', 'en'))
                ->values()
                ->all(),
            'type_titles' => $this->types
                ->map(fn (InstitutionType $type) => $type->getTranslation('title', 'lt'))
                ->filter()
                ->values()
                ->all(),
            // Self-referential institution_ids for .own permission filtering
            'institution_ids' => [(string) $this->id],
            // Transitional(archive): remove when the admin search client uses is_archived.
            'is_active' => ! $this->isArchived(),
            'is_archived' => $this->isArchived(),
            'is_public' => $this->is_public,
            'type_ids' => $this->types->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'activity_status' => ! $this->trashed() && RepStatisticsScope::counts($this)
                ? app(InstitutionActivityStatusService::class)->resolve($this)->status->value
                : null,
            'current_user_names' => $currentUserNames,
            'members_total' => $this->duties->flatMap(fn (Duty $duty) => $duty->users->pluck('id'))->unique()->count(),
            'duty_names' => $dutyNames,
            'created_at' => $this->created_at->timestamp,
            'updated_at' => $this->updated_at->timestamp,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->registerImageCollection('image');
        $this->registerImageCollection('logo');
    }

    /**
     * Saving refreshes the public caches and the public search index.
     */
    public function afterImageMediaChanged(string $collection): void
    {
        $this->touch();
    }

    public function imageCacheColumns(): array
    {
        return ['logo' => ['url' => 'logo_url', 'conversion' => 'thumb']];
    }

    /** @var list<string> */
    private array $cadenceFollowersBeforeDelete = [];

    public bool $resyncCadenceWindowsOnSave = true;

    #[\Override]
    protected static function booted()
    {
        static::updated(function (Institution $institution): void {
            if ($institution->wasChanged('name')) {
                FileableNameUpdated::dispatch($institution);
            }
        });

        // The shared tenant list carries each tenant's primary institution; institution-list
        // blocks are resolved from institutions. A void closure: Cache::forget() returns false
        // on a miss, which would stop the listeners below.
        $forgetPublicCaches = function (): void {
            Cache::forget(HandleInertiaRequests::TENANTS_CACHE_KEY);
            Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
        };
        static::saved($forgetPublicCaches);
        static::deleted($forgetPublicCaches);
        static::restored($forgetPublicCaches);

        static::saved(function (Institution $institution): void {
            $oldAlias = $institution->getRawOriginal('alias');

            if (! $institution->wasChanged('alias') || blank($oldAlias) || ! $institution->recordsLegacyUrl) {
                return;
            }

            // Still shared with another institution: the old address cannot pick one of them.
            if (self::withTrashed()->where('alias', $oldAlias)->whereKeyNot($institution->getKey())->exists()) {
                return;
            }

            $original = (new self)->setRawAttributes($institution->getRawOriginal(), true);

            foreach (['lt', 'en'] as $locale) {
                $oldUrl = $original->publicUrl($locale);

                if ($oldUrl !== null && $oldUrl !== $institution->publicUrl($locale)) {
                    app(PublicUrlService::class)->recordLegacyUrl($institution, $locale, $oldUrl);
                }
            }
        });

        // Duty::toSearchableArray() derives tenant_ids from its institution, so the
        // duties have to be reindexed when the institution's visibility changes.
        static::updated(function (Institution $institution): void {
            if ($institution->resyncCadenceWindowsOnSave && $institution->wasChanged('cadence_institution_id')) {
                ResyncTaskAssigneesForCadence::institutionWindowsChanged(collect([$institution->id]));
            }
            if ($institution->wasChanged('tenant_id')) {
                InstitutionRelationService::flush();
                ForgetUserAccess::execute(Dutiable::query()->notEnded()
                    ->where('dutiable_type', MorphMap::alias(User::class))
                    ->whereIn('duty_id', $institution->duties()->select('id'))
                    ->pluck('dutiable_id'));
            }
            if ($institution->wasChanged(['archived_at', 'tenant_id'])) {
                $institution->reindexDuties();
            }
        });
        static::forceDeleting(function (Institution $institution): void {
            $institution->cadenceFollowersBeforeDelete = $institution->cadenceInstitutionFollowers()->pluck('id')->all();
        });
        static::forceDeleted(function (Institution $institution): void {
            if ($institution->cadenceFollowersBeforeDelete !== []) {
                ResyncTaskAssigneesForCadence::institutionWindowsChanged(collect($institution->cadenceFollowersBeforeDelete));
            }
        });

        static::deleted(fn () => InstitutionRelationService::flush());
        static::restored(fn () => InstitutionRelationService::flush());

        static::deleted(fn (Institution $institution) => $institution->reindexDuties());
        static::restored(fn (Institution $institution) => $institution->reindexDuties());
    }

    protected static function publicSearchMirror(): string
    {
        return PublicInstitution::class;
    }

    protected function maybeShortName(): Attribute
    {
        return Attribute::make(get: fn () => $this->short_name ?? $this->name);
    }

    /**
     * Which governance world this institution belongs to, resolved from its types.
     *
     * Not auto-appended, for the same reason as has_public_meetings: it needs `types`.
     */
    protected function governanceScope(): Attribute
    {
        return Attribute::make(get: fn () => app(InstitutionScopeResolver::class)->forInstitution($this));
    }

    /**
     * Check if this institution type allows public meetings.
     * Based on MeetingSettings::getPublicMeetingInstitutionTypeIds().
     */
    protected function hasPublicMeetings(): Attribute
    {
        return Attribute::make(get: function () {
            $settings = app(MeetingSettings::class);
            $allowedTypeIds = $settings->getPublicMeetingInstitutionTypeIds();
            if ($allowedTypeIds->isEmpty()) {
                return false;
            }
            // Load types if not already loaded
            if (! $this->relationLoaded('types')) {
                $this->load('types');
            }

            return $this->types->pluck('id')->intersect($allowedTypeIds)->isNotEmpty();
        });
    }

    /** The first type by id that declares a kind, otherwise a sitting. */
    public function resolvedMeetingKind(): MeetingKind
    {
        $this->loadMissing('types');

        return $this->types
            ->sortBy('id')
            ->map(fn ($type) => MeetingKind::tryFrom((string) ($type->extra_attributes['meeting_kind'] ?? '')))
            ->first(fn (?MeetingKind $kind) => $kind !== null)
            ?? MeetingKind::Sitting;
    }

    /** @return list<AgendaItemTemplate> */
    public function agendaTemplates(): array
    {
        $this->loadMissing('types');

        return self::agendaTemplatesForTypes($this->types);
    }

    /**
     * @param  iterable<InstitutionType>  $types
     * @return list<AgendaItemTemplate>
     */
    public static function agendaTemplatesForTypes(iterable $types): array
    {
        $offered = [];

        foreach ($types as $type) {
            $templates = $type->extra_attributes['agenda_templates'] ?? null;

            if (! is_array($templates) || ! array_is_list($templates)) {
                continue;
            }

            foreach ($templates as $template) {
                if (is_string($template)) {
                    $offered[$template] = true;
                }
            }
        }

        $result = [];
        foreach (AgendaItemTemplate::cases() as $template) {
            if (isset($offered[$template->value])) {
                $result[] = $template;
            }
        }

        return $result;
    }

    /**
     * Get meeting periodicity in days.
     * Priority: 1) Institution override, 2) Minimum from assigned types, 3) Default 30 days.
     */
    protected function meetingPeriodicityDays(): Attribute
    {
        return Attribute::make(get: function () {
            // 1) Use institution-level override if set
            if ($this->attributes['meeting_periodicity_days'] ?? null) {
                return (int) $this->attributes['meeting_periodicity_days'];
            }
            // 2) Inherit from types - use minimum periodicity if multiple types have it set
            if (! $this->relationLoaded('types')) {
                $this->load('types');
            }
            $periodicities = $this->types
                ->map(fn ($type) => $type->extra_attributes['meeting_periodicity_days'] ?? null)
                ->filter()
                ->values();
            if ($periodicities->isNotEmpty()) {
                return (int) $periodicities->min();
            }

            // 3) Default to 30 days
            return 30;
        });
    }

    /** @return array<string, int> */
    public function historyCounts(): array
    {
        return [
            'entities.meeting.model' => $this->meetings()->count(),
            'entities.dutiable.model' => Dutiable::query()->whereIn('duty_id', $this->duties()->withTrashed()->select('id'))->count(),
        ];
    }

    /**
     * Meetings, trainings, check-ins and the primary-institution link all restrict
     * deletes, and `duties.institution_id` carries no foreign key at all — permanently
     * deleting would silently orphan every duty of this institution.
     */
    public function forceDeleteBlockedReason(): ?string
    {
        return $this->forceDeleteReasonFor([
            'entities.meeting.model' => $this->countedWithTrashed('meetings'),
            'entities.duty.model' => $this->countedWithTrashed('duties'),
            'trash.blockers.check_ins' => $this->countedRelation('checkIns'),
            'trash.blockers.primary_institution_of_tenant' => Tenant::query()->where('primary_institution_id', $this->id)->count(),
        ]);
    }

    /**
     * Refresh the search documents of this institution's duties, whose indexed
     * tenant scope is derived from it.
     */
    protected function reindexDuties(): void
    {
        $this->duties()->withTrashed()->withSearchableRelations()->get()->searchable();
    }
}
