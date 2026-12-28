<?php

namespace App\Models;

use App\Contracts\ImageMediaOwner;
use App\Contracts\LockedByArchive;
use App\Enums\CalendarHeroStyleEnum;
use App\Models\Traits\HasImageMedia;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use App\Models\Traits\RetiresPublicUrls;
use App\Services\ContentResolution\ContentPartResolver;
use App\Services\IcalendarService;
use App\Services\PublicUrlService;
use App\Services\Typesense\SearchText;
use App\Support\Archive\ArchiveLock;
use App\Support\LocalizedRouteSlugs;
use App\Support\Media\ImageData;
use App\Support\MeetingTitle;
use Carbon\CarbonInterface;
use Datetime;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Laravel\Head\Enums\EventAttendanceMode;
use Laravel\Head\Enums\EventStatus;
use Laravel\Head\Schema\Event;
use Laravel\Head\Schema\Organization;
use Laravel\Head\Schema\Place;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\CalendarLinks\Link;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property array|string|null $title
 * @property array|string|null $permalink
 * @property array|string|null $description
 * @property array|string|null $location
 * @property bool $is_remote
 * @property array|string|null $organizer
 * @property array|string|null $cto_url URL for Call To Action
 * @property string|null $facebook_url
 * @property string|null $main_image_focal_point
 * @property bool $is_draft
 * @property bool $is_all_day
 * @property bool $is_international
 * @property CalendarHeroStyleEnum $hero_style
 * @property Carbon $date
 * @property Carbon|null $end_date
 * @property int|null $event_type_id
 * @property int $tenant_id
 * @property string|null $meeting_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property int|null $registration_form_id
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read EventType|null $eventType
 * @property-read array $translatable_columns_from
 * @property-read array|null $main_image_media
 * @property-read mixed $main_image_url
 * @property-read MediaCollection<int, Media> $media
 * @property-read Meeting|null $meeting
 * @property-read Collection<int, PublicUrl> $publicUrls
 * @property-read Taggable|null $pivot
 * @property-read Collection<int, Tag> $tags
 * @property-read Tenant $tenant
 * @property-read mixed $translations
 *
 * @method static \Database\Factories\CalendarFactory factory($count = null, $state = [])
 * @method static Builder<static>|Calendar forLocale(string $locale)
 * @method static Builder<static>|Calendar newModelQuery()
 * @method static Builder<static>|Calendar newQuery()
 * @method static Builder<static>|Calendar ofEventType(?string $slug)
 * @method static Builder<static>|Calendar onlyTrashed()
 * @method static Builder<static>|Calendar overlapping(CarbonInterface $from, CarbonInterface $to)
 * @method static Builder<static>|Calendar past()
 * @method static Builder<static>|Calendar published()
 * @method static Builder<static>|Calendar query()
 * @method static Builder<static>|Calendar upcoming()
 * @method static Builder<static>|Calendar whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Calendar whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Calendar whereLocale(string $column, string $locale)
 * @method static Builder<static>|Calendar whereLocales(string $column, array $locales)
 * @method static Builder<static>|Calendar whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|Calendar withSearchableRelations()
 * @method static Builder<static>|Calendar withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Calendar withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Appends(['main_image_url', 'main_image_media'])]
#[Guarded(['id', 'created_at', 'updated_at'])]
#[Table(name: 'calendar')]
class Calendar extends Model implements ImageMediaOwner, LockedByArchive
{
    use HasFactory, HasImageMedia, HasTranslations, LogsModelActivity, LogsRelationshipChanges, RetiresPublicUrls, Searchable, SoftDeletes;

    /**
     * Widest date range one calendar query may span — shared by
     * `Api\CalendarController` (the public timeline) and `EventListResolver` (the
     * `event-list` rich-content block's `range` mode), so the cap can't drift between
     * the two query paths that both window on `date`.
     */
    public const MAX_RANGE_DAYS = 455;

    /**
     * Events created from this date on were born with a permalink, so they never had a
     * `kalendorius/{Y}/{m}/{d}/{slug}` address to redirect from.
     */
    public const DATE_URLS_RETIRED_AT = '2026-09-10';

    #[\Override]
    protected function casts(): array
    {
        return [
            // IMPORTANT: just transform date always to datetime, don't keep as number, as problems arise
            'date' => 'datetime:Y-m-d H:i',
            'end_date' => 'datetime:Y-m-d H:i',
            'updated_at' => 'datetime:Y-m-d H:i:s',
            'created_at' => 'datetime:Y-m-d H:i:s',
            'is_draft' => 'boolean',
            'is_all_day' => 'boolean',
            'is_international' => 'boolean',
            'is_remote' => 'boolean',
            'hero_style' => CalendarHeroStyleEnum::class,
        ];
    }

    /**
     * Scope events relevant to the given locale.
     * International events are always included; local-only events are excluded for 'en'.
     */
    public function scopeForLocale($query, string $locale)
    {
        return $locale === 'lt'
            ? $query
            : $query->where('is_international', 1);
    }

    /** Excludes drafts. Shared by every public-facing calendar listing (resolvers, controllers). */
    #[Scope]
    protected function published($query)
    {
        return $query->where('is_draft', false);
    }

    /** Ongoing or future events: COALESCE(end_date, date) >= start of today (Europe/Vilnius). */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $startOfToday = Carbon::now('Europe/Vilnius')->startOfDay()->format('Y-m-d H:i:s');

        $query->whereRaw('COALESCE(end_date, date) >= ?', [$startOfToday]);
    }

    /** Events with any part inside the range, so one already running when it opens counts. */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->where('date', '<=', $to)
            ->whereRaw('COALESCE(end_date, date) >= ?', [$from->format('Y-m-d H:i:s')]);
    }

    /** Events that finished before today (Europe/Vilnius): COALESCE(end_date, date) < start of today. */
    #[Scope]
    protected function past(Builder $query): void
    {
        $startOfToday = Carbon::now('Europe/Vilnius')->startOfDay()->format('Y-m-d H:i:s');

        $query->whereRaw('COALESCE(end_date, date) < ?', [$startOfToday]);
    }

    /**
     * Restricts to one event type, by slug. A no-op when `$slug` is null/empty — callers
     * don't need to guard the call themselves. The event type is a grouping key, not a
     * publication gate — a trashed event type (e.g. a retired campaign) must still work
     * as a filter for the events that already carry it.
     */
    #[Scope]
    protected function ofEventType($query, ?string $slug)
    {
        if ($slug === null || $slug === '') {
            return $query;
        }

        return $query->whereHas('eventType', function ($q) use ($slug): void {
            $q->withTrashed()->where('slug', $slug);
        });
    }

    public $translatable = [
        'title',
        'permalink',
        'description',
        'location',
        'organizer',
        'cto_url',
    ];

    /**
     * `description` is Tiptap `full` preset HTML (CalendarForm.vue), rendered with
     * `v-html` on the public event page (Pages/Public/CalendarEvent.vue).
     */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    /**
     * Get the main image URL from the Spatie Media `main_image` collection, falling back to
     * the first gallery image when no dedicated main image has been uploaded.
     */
    protected function mainImageUrl(): Attribute
    {
        return Attribute::make(get: function () {
            $mainImageMedia = $this->getFirstMedia('main_image');
            if ($mainImageMedia) {
                return $mainImageMedia->getUrl();
            }

            $firstMedia = $this->getFirstMedia('images');

            return $firstMedia?->getUrl();
        });
    }

    /**
     * The main image, or the first gallery image when there is none, as ImageData.
     */
    protected function mainImageMedia(): Attribute
    {
        return Attribute::make(get: function (): ?array {
            $media = $this->getFirstMedia('main_image') ?? $this->getFirstMedia('images');

            return $media !== null ? ImageData::fromMedia($media) : null;
        });
    }

    /**
     * The focal point lives on the main image. Events whose main image predates that still have
     * it in the column.
     *
     * Transitional(calendar-focal-point): drop the column once no event has a value only there.
     */
    protected function mainImageFocalPoint(): Attribute
    {
        return Attribute::make(get: function (?string $value): ?string {
            $media = $this->getFirstMedia('main_image');

            if ($media === null || ! $media->hasCustomProperty('focal_point')) {
                return $value;
            }

            $property = $media->getCustomProperty('focal_point');

            return is_string($property) && $property !== '' ? $property : null;
        });
    }

    #[\Override]
    protected static function booted()
    {
        static::saved(function (self $calendar): void {
            Cache::tags(['calendar'])->flush();
            Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
            // Also clear the specific iCal cache keys used by IcalendarService
            IcalendarService::clearCache();
            $calendar->syncMeetingDocumentsSearchIndex();

            if (! $calendar->wasChanged(['permalink', 'date'])) {
                return;
            }

            // A throwaway instance carrying the pre-save attributes, so publicUrl() can compute
            // the URL this event used to have. getRawOriginal(), not getOriginal(): permalink is
            // translatable, so Spatie merges an 'array' cast onto it — getOriginal() would apply
            // that cast and hand back a decoded array, which setRawAttributes() (expecting the
            // same raw/undecoded shape $attributes normally holds) can't round-trip. On a fresh
            // create the raw original is empty (Eloquent syncs original before fill() in the
            // constructor), so this resolves to null and no legacy row is written — exactly
            // right, there is no "old" URL to preserve yet.
            $original = (new self)->setRawAttributes($calendar->getRawOriginal(), true);

            foreach (['lt', 'en'] as $locale) {
                $oldUrl = $original->publicUrl($locale);
                $newUrl = $calendar->publicUrl($locale);

                if ($oldUrl === null || $oldUrl === $newUrl) {
                    continue;
                }

                app(PublicUrlService::class)->recordLegacyUrl($calendar, $locale, $oldUrl);
            }
        });

        static::deleted(function ($calendar): void {
            Cache::tags(['calendar'])->flush();
            Cache::tags([ContentPartResolver::CACHE_TAG])->flush();
            // Also clear the specific iCal cache keys used by IcalendarService
            IcalendarService::clearCache();
            $calendar->syncMeetingDocumentsSearchIndex();

            // Purging an event from the trash is not a second unlinking.
            if (! ($calendar->isForceDeleting() && $calendar->trashed())) {
                $calendar->logOnMeeting($calendar->meeting_id, 'detached');
            }
        });

        static::created(function (self $calendar): void {
            if ($calendar->meeting_id !== null) {
                $calendar->logOnMeeting($calendar->meeting_id, 'attached');
                $calendar->logLinkedMeeting();
            }
        });

        static::updated(function (self $calendar): void {
            if ($calendar->wasChanged('meeting_id')) {
                $calendar->logOnMeeting($calendar->getOriginal('meeting_id'), 'detached');
                $calendar->logOnMeeting($calendar->meeting_id, 'attached');
            }
        });

        static::deleting(function (self $calendar): void {
            if ($calendar->isForceDeleting()) {
                // taggable_id/taggable_type is polymorphic, so no DB-level FK can cascade
                // this side — detach explicitly or the pivot row orphans.
                $calendar->tags()->detach();
            }
        });

        static::restored(function (self $calendar): void {
            $calendar->syncMeetingDocumentsSearchIndex();
            $calendar->logOnMeeting($calendar->meeting_id, 'attached');
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->sanitizedHtmlTranslations());
    }

    /** The link lives on the event's row, so the meeting's history needs its own entry. */
    private function logOnMeeting(?string $meetingId, string $change): void
    {
        $meeting = $meetingId === null ? null : Meeting::withTrashed()->find($meetingId);

        if ($meeting !== null) {
            self::logRelation($meeting, 'calendar_event', $change, (string) $this->id, $this->getTranslation('title', 'lt'));
        }
    }

    /** A "created" entry lists no fields, so it would not mention the meeting. */
    private function logLinkedMeeting(): void
    {
        $meeting = $this->meeting()->first();

        if ($meeting !== null) {
            self::logRelation($this, 'meeting', 'attached', $meeting->id, MeetingTitle::withInstitutions($meeting, 'lt'));
        }
    }

    private static function logRelation(self|Meeting $subject, string $relation, string $change, string $id, string $label): void
    {
        activity()
            ->performedOn($subject)
            ->event('relation_updated')
            ->withProperties([
                'relation' => $relation,
                'attached' => [],
                'detached' => [],
                $change => [['id' => $id, 'label' => $label]],
            ])
            ->log('relation_updated');
    }

    private function syncMeetingDocumentsSearchIndex(): void
    {
        $meetingIds = array_filter([
            $this->meeting_id,
            $this->wasChanged('meeting_id') ? $this->getOriginal('meeting_id') : null,
        ]);

        if ($meetingIds === []) {
            return;
        }

        Document::query()
            ->whereIn('meeting_id', $meetingIds)
            ->published()
            ->get()
            ->each
            ->searchable();
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * The meeting this event announces, if it is a posėdis rather than a plain event.
     *
     * `withTrashed()`: meetings soft-delete, and the FK only nulls on a hard delete.
     *
     * @return BelongsTo<Meeting, $this>
     */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class)->withTrashed();
    }

    public function eventType(): BelongsTo
    {
        return $this->belongsTo(EventType::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->using(Taggable::class);
    }

    /** @return MorphMany<PublicUrl, $this> */
    public function publicUrls(): MorphMany
    {
        return $this->morphMany(PublicUrl::class, 'urlable')->latest();
    }

    /**
     * The event's current canonical URL, built directly from its permalink + year — no
     * public_urls lookup needed, since both already live on the row. Null when the event has
     * no permalink for this locale (should only happen transiently, before its first save).
     *
     * useFallbackLocale: false — an event with no English permalink of its own has no English
     * page, full stop; falling back to the Lithuanian one would be wrong here.
     */
    public function publicUrl(string $locale): ?string
    {
        $permalink = $this->getTranslation('permalink', $locale, false);

        if (blank($permalink)) {
            return null;
        }

        return LocalizedRouteSlugs::route('calendar.show', [
            'year' => $this->date->format('Y'),
            'permalink' => $permalink,
        ], $locale);
    }

    public function registerMediaCollections(): void
    {
        $this->registerImageCollection('main_image');
        $this->registerImageCollection('images', single: false);
    }

    public function afterImageMediaChanged(string $collection): void
    {
        $this->touch();
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with(['tenant', 'eventType', 'tags', 'media']);
    }

    /**
     * @param  Builder<Calendar>  $query
     * @return Builder<Calendar>
     */
    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        if (! $this->shouldBeSearchable()) {
            return [];
        }

        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'title' => $this->getTranslation('title', app()->getLocale()) ?: $this->getTranslation('title', 'lt') ?: $this->getTranslation('title', 'en'),
            'title_lt' => $this->getTranslation('title', 'lt'),
            'title_en' => $this->getTranslation('title', 'en'),
            'description' => strip_tags((string) ($this->getTranslation('description', app()->getLocale()) ?: $this->getTranslation('description', 'lt') ?: $this->getTranslation('description', 'en'))),
            'date' => $this->date->timestamp,
            'end_date' => $this->end_date ? $this->end_date->timestamp : null,
            // Always set, so "past" can leave out ongoing events; Typesense cannot filter on a missing end.
            'ends_at' => ($this->end_date ?? $this->date)->timestamp,
            'year' => (int) $this->date->format('Y'),
            'lang' => $this->lang ?? app()->getLocale(),
            'tenant_id' => $this->tenant_id,
            'tenant_ids' => [$this->tenant_id],
            'tenant_name' => $this->tenant->fullname,
            'tenant_shortname' => $this->tenant->shortname,
            'event_type_id' => $this->event_type_id ? (int) $this->event_type_id : null,
            // Lithuanian whatever the indexing locale, so public filters can match it (Public\CalendarController).
            'event_type_name' => $this->eventType?->getTranslation('name', 'lt'),
            'tag_names' => $this->tags->map(fn ($tag) => $tag->getTranslation('name', app()->getLocale()) ?? $tag->name)->filter()->values()->all(),
            'location' => $this->getTranslation('location', app()->getLocale()) ?: $this->location,
            'is_all_day' => (bool) $this->is_all_day,
            'is_remote' => (bool) $this->is_remote,
            'is_international' => (bool) $this->is_international,
            'main_image_url' => $this->main_image_url,
            ...ImageData::searchFields($this->main_image_media, 'main_image'),
            'facebook_url' => $this->facebook_url,
            'cto_url' => $this->getTranslation('cto_url', app()->getLocale()) ?: $this->cto_url,
            'public_url' => $this->publicUrl(app()->getLocale()) ?? $this->publicUrl('lt') ?? $this->publicUrl('en'),
            'created_at' => $this->created_at->timestamp,
        ];
    }

    /**
     * Determine if the model should be searchable.
     */
    public function shouldBeSearchable(): bool
    {
        // Only index published (non-draft) calendar events
        return ! $this->trashed() && ! $this->is_draft;
    }

    /**
     * Get the engine used to index the model.
     * Calendar should use Typesense for public search.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    /** The last calendar day the event covers. */
    public function lastDay(): Carbon
    {
        return ($this->end_date?->greaterThan($this->date) ? $this->end_date : $this->date)->copy()->startOfDay();
    }

    // TODO: add all pages to dev seed
    public function googleLink(): ?string
    {
        if ($this->is_all_day) {
            $firstDay = $this->date->copy()->startOfDay();

            return $this->describedGoogleLink(Link::createAllDay($this->title, $firstDay, (int) round($firstDay->diffInDays($this->lastDay())) + 1));
        }

        // check if event date is after end date, if so, return null
        // TODO: check in frontend
        if ($this->end_date && $this->date > $this->end_date) {
            return null;
        }

        return $this->describedGoogleLink(Link::create(
            $this->title,
            Datetime::createFromFormat('Y-m-d H:i:s', $this->date),
            $this->end_date
                ? Datetime::createFromFormat('Y-m-d H:i:s', $this->end_date)
                : Carbon::parse($this->date)->addHour()->toDateTime()
        ));
    }

    private function describedGoogleLink(Link $link): string
    {
        return $link
            ->description(strip_tags($this->description))
            ->address($this->location ?? '')
            ->google();
    }

    /**
     * Generate Event structured data (JSON-LD) for this calendar event.
     */
    public function toEventSchema(): Event
    {
        $locale = app()->getLocale();
        $title = $this->getTranslation('title', $locale) ?: $this->title;

        $schema = (new Event)
            ->set('name', $title ?: null)
            ->set('startDate', $this->is_all_day ? $this->date->toDateString() : $this->date)
            ->eventStatus(EventStatus::Scheduled)
            ->organizer(
                (new Organization)
                    ->name($this->tenant->shortname ?: 'VU SA')
                    ->url(route('home', ['subdomain' => $this->tenant->subdomain(), 'lang' => $locale]))
            )
            ->set('url', $this->publicUrl($locale) ?: null)
            ->set('endDate', $this->is_all_day && $this->end_date ? $this->lastDay()->toDateString() : $this->end_date);

        $description = $this->getTranslation('description', $locale) ?: $this->description;
        $schema->set('description', strip_tags((string) $description) ?: null);

        $this->applyEventLocation($schema, $locale);

        $imageUrl = $this->getFirstMediaUrl('images') ?: $this->getFirstMediaUrl('main_image');
        $schema->set('image', $imageUrl ?: null);

        return $schema;
    }

    private function applyEventLocation(Event $schema, string $locale): void
    {
        $location = $this->getTranslation('location', $locale) ?: $this->location;

        if ($location) {
            $schema->location(
                (new Place)
                    ->name($location)
                    ->address($location)
            );
        }

        // Older rows without a location retain the online fallback.
        $schema->eventAttendanceMode(
            $this->is_remote || ! $location
                ? EventAttendanceMode::Online
                : EventAttendanceMode::Offline
        );
    }

    public function archiveParents(): iterable
    {
        return $this->meeting_id === null ? [] : [ArchiveLock::parent($this, 'meeting')];
    }
}
