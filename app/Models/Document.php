<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use App\Helpers\ShortUrlHelper;
use App\Models\Traits\LogsModelActivity;
use App\Services\Documents\SharepointDocumentFields;
use App\Services\ModelAuthorizer;
use App\Services\Sharepoint\DocumentSharepointSyncService;
use App\Services\Typesense\SearchText;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Support\LogOptions;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property int $id
 * @property string $name
 * @property string $title
 * @property string $sharepoint_id
 * @property string|null $eTag
 * @property Carbon|null $document_date
 * @property string|null $institution_id
 * @property string|null $meeting_id
 * @property string|null $content_type
 * @property string|null $language
 * @property string|null $summary
 * @property string|null $anonymous_url
 * @property string|null $link_url
 * @property string|null $sharepoint_permission_id
 * @property DocumentStatus $status
 * @property Carbon|null $removed_from_sharepoint_at
 * @property Carbon|null $published_at
 * @property string|null $published_by
 * @property string $sharepoint_site_id
 * @property string $sharepoint_list_id
 * @property string|null $sharepoint_drive_item_id
 * @property string|null $sharepoint_path
 * @property string|null $sharepoint_web_url
 * @property Carbon|null $sharepoint_modified_at
 * @property string|null $sharepoint_institution_label
 * @property Carbon $created_at
 * @property Carbon|null $checked_at
 * @property string $sync_status Status of SharePoint sync: pending, syncing, success, failed
 * @property string|null $sync_error_message Error message from failed sync attempts
 * @property int $sync_attempts Number of sync attempts made
 * @property Carbon|null $last_sync_attempt_at Timestamp of last sync attempt
 * @property Carbon $updated_at
 * @property Carbon|null $effective_date
 * @property Carbon|null $expiration_date
 * @property string|null $thumbnail_path
 * @property string|null $thumbnail_etag
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read DocumentContent|null $content
 * @property-read Institution|null $institution
 * @property-read mixed $is_in_effect
 * @property-read Collection<int, KnowledgeItemSource> $knowledgeItemSources
 * @property-read 'lt'|'en'|'unknown' $language_code
 * @property-read Meeting|null $meeting
 * @property-read Collection<int, Tenant> $tenant
 * @property-read int|null $tenant_count
 *
 * @method static Builder<static>|Document browsableBy(\App\Models\User $user)
 * @method static \Database\Factories\DocumentFactory factory($count = null, $state = [])
 * @method static Builder<static>|Document linkableTo(\App\Models\Meeting $meeting)
 * @method static Builder<static>|Document manageableBy(\App\Models\User $user)
 * @method static Builder<static>|Document newModelQuery()
 * @method static Builder<static>|Document newQuery()
 * @method static Builder<static>|Document published()
 * @method static Builder<static>|Document query()
 * @method static Builder<static>|Document sharepointRetryDue()
 * @method static Builder<static>|Document withSearchableRelations()
 * @method static Builder<static>|Document withoutActiveSharepointSync()
 *
 * @mixin \Eloquent
 */
#[Hidden(['sharepoint_id', 'eTag', 'public_url_created_at', 'sharepoint_site_id', 'sharepoint_list_id', 'sharepoint_permission_id', 'sharepoint_drive_item_id', 'sharepoint_path', 'sharepoint_web_url', 'sharepoint_institution_label', 'thumbnail_path', 'thumbnail_etag', 'published_by', 'created_at', 'updated_at'])]
#[Unguarded]
class Document extends Model
{
    use HasFactory, HasRelationships, LogsModelActivity, Searchable;

    public const string SYNC_STATUS_PENDING = 'pending';

    public const string SYNC_STATUS_SYNCING = 'syncing';

    public const string SYNC_STATUS_SUCCESS = 'success';

    public const string SYNC_STATUS_FAILED = 'failed';

    #[\Override]
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'removed_from_sharepoint_at' => 'datetime',
            'published_at' => 'datetime',
            'sharepoint_modified_at' => 'datetime',
            // The column is a DATE. Cast as plain `datetime` it serialized to a
            // Z-suffixed timestamp, which rendered in full and could shift the day by one
            // in a westward timezone.
            'document_date' => 'date:Y-m-d',
            'effective_date' => 'datetime',
            'expiration_date' => 'datetime',
            'checked_at' => 'datetime',
            'last_sync_attempt_at' => 'datetime',
        ];
    }

    /**
     * eTag/checked_at/sync_* and the SharePoint location churn on every scheduled sync or
     * discovery run — that's a robot, not a person, so exclude it from the human-facing change log.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()
            ->logExcept([
                'eTag', 'checked_at', 'sync_status', 'sync_error_message', 'sync_attempts', 'last_sync_attempt_at',
                'sharepoint_drive_item_id', 'sharepoint_path', 'sharepoint_web_url', 'sharepoint_modified_at',
            ]);
    }

    #[\Override]
    protected static function booted()
    {
        static::saved(function ($document): void {
            Cache::tags(['documents'])->flush();
        });

        static::deleted(function ($document): void {
            Cache::tags(['documents'])->flush();
        });
    }

    /** @param  Builder<Document>  $query */
    #[Scope]
    protected function withoutActiveSharepointSync(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('sync_status', '!=', self::SYNC_STATUS_SYNCING)
            ->orWhereNull('last_sync_attempt_at')
            ->orWhere('last_sync_attempt_at', '<', now()->subHour()));
    }

    /** @param  Builder<Document>  $query */
    #[Scope]
    protected function sharepointRetryDue(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query
            ->where('sync_attempts', '<=', 5)
            ->orWhere('last_sync_attempt_at', '<=', now()->subWeek()));
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with(['institution.tenant', 'meeting.calendarEvent', 'content']);
    }

    /**
     * @param  Builder<Document>  $query
     * @return Builder<Document>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        // Scout's queued MakeSearchable never re-asks shouldBeSearchable(); the engine skips an empty record,
        // so a document hidden between the save and the job stays out of the index.
        if (! $this->shouldBeSearchable()) {
            return [];
        }

        // Load the tenant relationship if not already loaded
        if (! $this->relationLoaded('institution') || ($this->institution && ! $this->institution->relationLoaded('tenant'))) {
            $this->load('institution.tenant');
        }

        $this->loadMissing(['meeting.calendarEvent', 'content']);
        $calendarEvent = $this->meeting?->calendarEvent;

        $searchableArray = [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'title' => $this->title,
            'summary' => $this->summary,
            'name' => $this->name,
            'language' => $this->language,
            'content_type' => $this->content_type,
            'institution_id' => $this->institution ? $this->institution->id : null,
            'institution_name_lt' => $this->institution ? $this->institution->getTranslation('name', 'lt') : null,
            'institution_name_en' => $this->institution ? $this->institution->getTranslation('name', 'en') : null,
            'tenant_shortname' => $this->institution && $this->institution->tenant ? $this->institution->tenant->shortname : null,
            'anonymous_url' => $this->anonymous_url,
            'share_url' => $this->anonymous_url ? ShortUrlHelper::documentUrl($this->id) : null,
            'link_url' => $this->link_url,
            'calendar_event_id' => $calendarEvent?->is_draft === false ? $calendarEvent->id : null,
            'calendar_event_public_url' => $calendarEvent?->is_draft === false ? $calendarEvent->publicUrl(app()->getLocale()) : null,
            // Public search filters on `is_active`; only published rows are ever indexed.
            'is_active' => $this->isPublished(),
            'has_thumbnail' => filled($this->thumbnail_path),
            'sync_status' => $this->sync_status,
            'checked_at' => $this->checked_at ? $this->checked_at->timestamp : null,
            'is_in_effect' => $this->calculateIsInEffect(),
            'created_at' => $this->created_at->timestamp,
            'updated_at' => $this->updated_at->timestamp,
            // Enhanced faceting fields
            'content_type_category' => $this->getContentTypeCategory(),
            'language_code' => $this->language_code,
            'tenant_hierarchy' => $this->getTenantHierarchy(),
            'date_range_bucket' => $this->getDateRangeBucket(),
        ];

        // Only include document_date if it exists (used for sorting and faceting)
        if ($this->document_date) {
            $searchableArray['document_date'] = strtotime($this->document_date);
            // Add searchable date fields for year-based queries (e.g., "2015", "2024")
            $searchableArray['document_year'] = (string) $this->document_date->year;
            $searchableArray['document_date_formatted'] = $this->document_date->format('Y-m-d');
        }

        return $searchableArray;
    }

    /**
     * Get content type category for better faceting
     */
    protected function getContentTypeCategory(): string
    {
        if (! $this->content_type) {
            return 'Kita';
        }

        if (str_starts_with($this->content_type, 'VU SA P ')) {
            return 'VU SA P';
        }

        if (str_starts_with($this->content_type, 'VU SA ')) {
            return 'VU SA';
        }

        return 'Kita';
    }

    /**
     * The free-text SharePoint language label normalized to a locale code.
     *
     * An accessor rather than a plain method so it can be appended to a payload — both the
     * public event page and the admin documents panel label documents by language.
     *
     * @return Attribute<'lt'|'en'|'unknown', never>
     */
    protected function languageCode(): Attribute
    {
        // SharePoint writes the label ("Lietuvių"), but the column also holds bare codes on
        // rows that came from elsewhere — both have to resolve, or a document silently
        // becomes "unknown" and escapes the public locale filter.
        return Attribute::make(get: fn (): string => match (mb_strtolower((string) $this->language)) {
            'lietuvių', 'lithuanian', 'lt' => 'lt',
            'anglų', 'english', 'en' => 'en',
            default => 'unknown'
        });
    }

    /**
     * Get tenant hierarchy path for nested filtering
     */
    protected function getTenantHierarchy(): array
    {
        if (! $this->institution || ! $this->institution->tenant) {
            return [];
        }

        $tenant = $this->institution->tenant;
        $hierarchy = [$tenant->shortname];

        return $hierarchy;
    }

    /**
     * Get date range bucket for faceted date filtering
     */
    protected function getDateRangeBucket(): string
    {
        if (! $this->document_date) {
            return 'unknown';
        }

        $now = now();
        $docDate = $this->document_date;

        $monthsAgo = $docDate->diffInMonths($now);

        if ($monthsAgo <= 1) {
            return 'recent_1month';
        }
        if ($monthsAgo <= 3) {
            return 'recent_3months';
        }
        if ($monthsAgo <= 6) {
            return 'recent_6months';
        }
        if ($monthsAgo <= 12) {
            return 'recent_1year';
        }
        if ($monthsAgo <= 24) {
            return 'recent_2years';
        }

        return 'older';
    }

    /**
     * Whether this document is a Windows `.url` internet shortcut stored in
     * SharePoint rather than an actual document file.
     */
    public function isUrlShortcut(): bool
    {
        return str_ends_with(strtolower($this->name ?? ''), '.url');
    }

    /**
     * The admin and public search share one collection, so only what the public may see is indexed.
     * Pending and hidden files are listed from the database instead.
     */
    public function shouldBeSearchable(): bool
    {
        return $this->isPublished() && ! empty($this->anonymous_url);
    }

    public function isPublished(): bool
    {
        return $this->status === DocumentStatus::Published && $this->removed_from_sharepoint_at === null;
    }

    /**
     * What the public site may show: published, still in SharePoint, and with a public link.
     *
     * @param  Builder<Document>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', DocumentStatus::Published)
            ->whereNull('removed_from_sharepoint_at')
            ->whereNotNull('anonymous_url')
            ->where('anonymous_url', '!=', '');
    }

    /**
     * Documents whose publication this user may decide: their padaliniai's, their own institutions'
     * (`.own`, for bodies like Revizijos komisija inside a padalinys), or all with `*` scope.
     * A file with no resolvable Padalinys belongs to no institution, so only `*` scope reaches it.
     *
     * @param  Builder<Document>  $query
     */
    #[Scope]
    protected function manageableBy(Builder $query, User $user): void
    {
        $scope = app(ModelAuthorizer::class)->scope($user, 'documents.update.padalinys');

        if ($scope->granted && $scope->isAllScope) {
            return;
        }

        $tenantIds = $scope->granted ? $scope->tenantIds()->all() : [];
        $institutionIds = self::ownInstitutionIds($user, 'documents.update.own');

        if ($tenantIds === [] && $institutionIds === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(fn (Builder $query) => $query
            ->when($tenantIds !== [], fn (Builder $query) => $query->orWhereHas('institution', fn (Builder $institution) => $institution->whereIn('tenant_id', $tenantIds)))
            ->when($institutionIds !== [], fn (Builder $query) => $query->orWhereIn('institution_id', $institutionIds)));
    }

    /**
     * Institutions of the user's duties that grant this `.own` document permission.
     *
     * @return list<string>
     */
    public static function ownInstitutionIds(User $user, string $permission): array
    {
        $scope = app(ModelAuthorizer::class)->scope($user, $permission);

        return $scope->granted ? $scope->duties->pluck('institution_id')->filter()->unique()->values()->all() : [];
    }

    /**
     * Files a meeting may link: its institutions' or any institution of their padaliniai. Deliberately
     * lax: internal bodies (Parlamentas, Taryba) file their paperwork under the central institution.
     *
     * @param  Builder<Document>  $query
     */
    #[Scope]
    protected function linkableTo(Builder $query, Meeting $meeting): void
    {
        $meeting->loadMissing('institutions');
        $institutionIds = $meeting->institutions->pluck('id');
        $tenantIds = $meeting->institutions->pluck('tenant_id')->filter()->unique();

        $query->where(fn (Builder $query) => $query->whereIn('institution_id', $institutionIds)
            ->orWhereHas('institution', fn (Builder $institution) => $institution->whereIn('tenant_id', $tenantIds)));
    }

    /**
     * What the managers' document view lists: everything published, and the rest they may manage.
     *
     * @param  Builder<Document>  $query
     */
    #[Scope]
    protected function browsableBy(Builder $query, User $user): void
    {
        $scope = app(ModelAuthorizer::class)->scope($user, 'documents.update.padalinys');

        // An unrestricted manageableBy adds no condition, and an empty OR group would be dropped.
        if ($scope->granted && $scope->isAllScope) {
            return;
        }

        $query->where(fn (Builder $query) => $query->published()->orWhere(fn (Builder $query) => $query->manageableBy($user)));
    }

    /**
     * @return list<string>
     */
    public function metadataProblems(): array
    {
        return SharepointDocumentFields::problems($this);
    }

    /**
     * Get the engine used to index the model.
     * Documents should use Typesense for public search.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    /**
     * The meeting that produced this document, when it is a nutarimas or protokolas.
     *
     * `withTrashed()`: meetings soft-delete and the FK only nulls on a hard delete.
     *
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class)->withTrashed();
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** @return HasOne<DocumentContent, $this> */
    public function content(): HasOne
    {
        return $this->hasOne(DocumentContent::class);
    }

    /** @return HasMany<KnowledgeItemSource, $this> */
    public function knowledgeItemSources(): HasMany
    {
        return $this->hasMany(KnowledgeItemSource::class);
    }

    public function tenant(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institution(), (new Institution)->tenant());
    }

    /**
     * Calculate if document is currently in effect based on whole Europe/Vilnius calendar days:
     * from the start of effective_date through the end of expiration_date.
     */
    public function calculateIsInEffect(): ?bool
    {
        // If both dates are null, document has no defined validity period
        if ($this->effective_date === null && $this->expiration_date === null) {
            return null; // UI will not show Galioja/Negalioja for these
        }

        $now = Carbon::now('Europe/Vilnius');

        $effectiveCheck = $this->effective_date === null
            || $now->greaterThanOrEqualTo($this->effective_date->copy()->timezone('Europe/Vilnius')->startOfDay());

        $expirationCheck = $this->expiration_date === null
            || $now->lessThanOrEqualTo($this->expiration_date->copy()->timezone('Europe/Vilnius')->endOfDay());

        return $effectiveCheck && $expirationCheck;
    }

    protected function isInEffect(): Attribute
    {
        return Attribute::make(get: fn () => $this->calculateIsInEffect());
    }

    public function refreshFromSharepoint(bool $force = false): ?self
    {
        return app(DocumentSharepointSyncService::class)->sync($this, $force);
    }
}
