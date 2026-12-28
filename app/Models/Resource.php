<?php

namespace App\Models;

use App\Actions\GetResourceManagers;
use App\Collections\ReservationCollection;
use App\Contracts\GuardsForceDelete;
use App\Contracts\ImageMediaOwner;
use App\Contracts\KeepsHistory;
use App\Models\Pivots\ReservationResource;
use App\Models\Traits\GuardsForceDeleteWhenReferenced;
use App\Models\Traits\HasArchive;
use App\Models\Traits\HasImageMedia;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Services\ResourceCapacityCalculator;
use App\Services\Typesense\SearchText;
use App\ValueObjects\TimeRange;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property string $id
 * @property string|null $identifier
 * @property array|string $name
 * @property array|string|null $description
 * @property int|null $resource_category_id
 * @property string|null $location
 * @property int $capacity
 * @property int $tenant_id
 * @property bool $is_reservable
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $archived_at
 * @property-read ReservationResource|null $pivot
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Reservation> $active_reservations
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Activity> $activitiesAsSubject
 * @property-read ResourceCategory|null $category
 * @property-read string|null $force_delete_blocked_reason
 * @property-read bool $is_archived
 * @property-read array $translatable_columns_from
 * @property-read MediaCollection<int, Media> $media
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Reservation> $reservations
 * @property-read Tenant $tenant
 * @property-read mixed $translations
 *
 * @method static Builder<static>|Resource archived()
 * @method static \Database\Factories\ResourceFactory factory($count = null, $state = [])
 * @method static Builder<static>|Resource newModelQuery()
 * @method static Builder<static>|Resource newQuery()
 * @method static Builder<static>|Resource notArchived()
 * @method static Builder<static>|Resource onlyTrashed()
 * @method static Builder<static>|Resource query()
 * @method static Builder<static>|Resource reservable()
 * @method static Builder<static>|Resource whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Resource whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Resource whereLocale(string $column, string $locale)
 * @method static Builder<static>|Resource whereLocales(string $column, array $locales)
 * @method static Builder<static>|Resource whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|Resource withSearchableRelations()
 * @method static Builder<static>|Resource withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Resource withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'name', 'description', 'identifier', 'location', 'capacity', 'is_reservable',
    'tenant_id', 'resource_category_id', 'media',
])]
class Resource extends Model implements GuardsForceDelete, ImageMediaOwner, KeepsHistory
{
    use GuardsForceDeleteWhenReferenced, HasArchive, HasFactory, HasImageMedia, HasTranslations, HasUlids, LogsModelActivity, Searchable, SoftDeletes;

    #[\Override]
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'capacity' => 'integer',
            'is_reservable' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public $translatable = ['name', 'description'];

    public function getActivitylogOptions(): LogOptions
    {
        // Raw values keep both languages, so an English-only edit is logged too.
        return $this->defaultActivitylogOptions()->useAttributeRawValues($this->translatable)
            // Fillable for uploads, but a relation rather than a column.
            ->logExcept(['media']);
    }

    /**
     * Get the name of the index associated with the model.
     */
    public function searchableAs(): string
    {
        return config('scout.prefix').'resources';
    }

    /**
     * Get the engine used to index the model.
     */
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }

    public function registerMediaCollections(): void
    {
        $this->registerImageCollection('images', single: false);
    }

    public function afterImageMediaChanged(string $collection): void
    {
        DB::afterCommit(function (): void {
            $this->unsetRelation('media');
            $this->searchable();
        });
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with(['tenant', 'category', 'media']);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['tenant', 'category', 'media']);

        return [
            ...SearchText::forModel($this),
            'id' => (string) $this->id,
            'name_lt' => $this->getTranslation('name', 'lt') ?? '',
            'name_en' => $this->getTranslation('name', 'en'),
            'description_lt' => $this->getTranslation('description', 'lt'),
            'description_en' => $this->getTranslation('description', 'en'),
            'location' => $this->location,
            'capacity' => $this->capacity,
            'is_reservable' => $this->is_reservable,
            'is_archived' => $this->isArchived(),
            'tenant_id' => $this->tenant_id,
            'tenant_ids' => $this->tenant_id ? [$this->tenant_id] : [],
            'tenant_shortname' => $this->tenant->shortname,
            'category_id' => $this->resource_category_id,
            'category_name_lt' => $this->category?->getTranslation('name', 'lt'),
            'category_name_en' => $this->category?->getTranslation('name', 'en'),
            'category_name' => $this->category?->getTranslation('name', 'lt'),
            'image_url' => $this->imageGallery('images')[0]['thumb'] ?? '',
            'created_at' => $this->created_at->timestamp,
            'updated_at' => $this->updated_at->timestamp,
        ];
    }

    /**
     * Scope to filter only reservable resources
     */
    public function scopeReservable($query)
    {
        return $query->where('is_reservable', true)->whereNull('archived_at');
    }

    /**
     * Get all reservations for this resource
     *
     * @return BelongsToMany<Reservation, $this, ReservationResource, 'pivot'>
     */
    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class)
            ->using(ReservationResource::class)
            ->withPivot(['id', 'state', 'start_time', 'end_time', 'quantity']);
    }

    /**
     * Get all reservations as a typed collection
     */
    public function getReservationsCollection(): ReservationCollection
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, Reservation> $reservations */
        $reservations = $this->reservations()->get();

        return new ReservationCollection($reservations->all());
    }

    /**
     * Get active reservations (created, reserved, or lent)
     *
     * @return BelongsToMany<Reservation, $this, ReservationResource, 'pivot'>
     */
    public function active_reservations(): BelongsToMany
    {
        return $this->reservations()->wherePivotIn('state', ReservationResource::CAPACITY_STATES);
    }

    public function managers(): Collection
    {
        return GetResourceManagers::execute($this);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ResourceCategory::class, 'resource_category_id');
    }

    /**
     * Calculate available capacity at a specific time
     *
     * @param  Carbon|string  $datetime  The time to check capacity at
     * @param  string  $symbol_start  Comparison operator for start time ('<', '<=')
     * @param  string  $symbol_end  Comparison operator for end time ('>', '>=')
     * @param  array<int, string>  $exceptReservations  Reservation IDs to exclude from calculation
     * @param  array<int, string>  $exceptResources  Resource IDs to exclude from calculation
     * @return int Available capacity at the specified time
     */
    public function leftCapacityAtTime(
        Carbon|string $datetime,
        string $symbol_start = '<',
        string $symbol_end = '>=',
        array $exceptReservations = [],
        array $exceptResources = [],
        bool $ignoreTimeEndedActive = false
    ): int {
        $calculator = new ResourceCapacityCalculator($this);
        $time = $datetime instanceof Carbon ? $datetime : Carbon::parse($datetime);

        return $calculator->calculateLeftCapacityAtTime(
            $time,
            $symbol_start,
            $symbol_end,
            $exceptReservations,
            $exceptResources,
            $ignoreTimeEndedActive
        );
    }

    /**
     * Calculate capacity before and after a specific time
     *
     * @param  Carbon|string  $datetime  The time to check capacity at
     * @param  array<int, string>  $exceptReservations  Reservation IDs to exclude from calculation
     * @param  array<int, string>  $exceptResources  Resource IDs to exclude from calculation
     * @return array{before: int, after: int} Capacity before and after the specified time
     */
    public function leftCapacityAtTimeArray(
        Carbon|string $datetime,
        array $exceptReservations = [],
        array $exceptResources = [],
        bool $ignoreTimeEndedActive = false
    ): array {
        $calculator = new ResourceCapacityCalculator($this);
        $time = $datetime instanceof Carbon ? $datetime : Carbon::parse($datetime);

        return $calculator->calculateCapacityAtTimeArray($time, $exceptReservations, $exceptResources, $ignoreTimeEndedActive);
    }

    /**
     * Get capacity timeline for a date/time range
     *
     * Returns an array of capacity data points at significant times (reservation starts/ends, range boundaries)
     * Each point contains capacity before/after that time, plus reservation data if applicable.
     *
     * Example usage:
     * $resource = Resource::find("01h2y03by254dm8f3p9nkpfxn9");
     * $capacity = $resource->getCapacityAtDateTimeRange("2023-05-01 00:00:00", "2023-07-10 23:59:59");
     *
     * @param  Carbon|string|int  $from  Start time (Carbon, string, or timestamp in ms)
     * @param  Carbon|string|int  $to  End time (Carbon, string, or timestamp in ms)
     * @param  array<int, string>  $exceptReservations  Reservation IDs to exclude from calculation
     * @param  array<int, string>  $exceptResources  Resource IDs to exclude from calculation
     * @param  bool  $ignoreTimeEndedActive  Ignore active reservations whose end_time has passed
     * @return array<int, array{before: int, after: int, reservation?: array<string, mixed>, start?: bool, end?: bool}>
     *                                                                                                                  Capacity timeline keyed by timestamp (ms), sorted chronologically
     */
    public function getCapacityAtDateTimeRange(
        Carbon|string|int $from,
        Carbon|string|int $to,
        array $exceptReservations = [],
        array $exceptResources = [],
        bool $ignoreTimeEndedActive = false,
        ?int $excludedReservationResourceId = null
    ): array {
        $timeRange = new TimeRange($from, $to);
        $calculator = new ResourceCapacityCalculator($this);

        return $calculator->getCapacityTimeline($timeRange, $exceptReservations, $exceptResources, $ignoreTimeEndedActive, $excludedReservationResourceId);
    }

    /**
     * Find active reservations whose end_time has passed and which overlap the given range.
     *
     * @param  Carbon|string|int  $from  Start time (Carbon, string, or timestamp in ms)
     * @param  Carbon|string|int  $to  End time (Carbon, string, or timestamp in ms)
     * @param  array<int, string>  $exceptReservations  Reservation IDs to exclude
     * @param  array<int, string>  $exceptResources  Resource IDs to exclude
     * @return \Illuminate\Database\Eloquent\Collection<int, Reservation>
     */
    public function findTimeEndedActiveReservations(
        Carbon|string|int $from,
        Carbon|string|int $to,
        array $exceptReservations = [],
        array $exceptResources = []
    ): Collection {
        $timeRange = new TimeRange($from, $to);
        $calculator = new ResourceCapacityCalculator($this);

        return $calculator->findTimeEndedActiveReservations($timeRange, $exceptReservations, $exceptResources);
    }

    /**
     * Find the lowest available capacity within a capacity timeline
     *
     * @param  array<array-key, array{before: int, after: int}>  $capacityTimeline  Timeline from getCapacityAtDateTimeRange()
     * @return int The minimum available capacity across all time points
     */
    public function lowestCapacityAtDateTimeRange(array $capacityTimeline): int
    {
        $calculator = new ResourceCapacityCalculator($this);

        return $calculator->findLowestCapacity($capacityTimeline);
    }

    /** @return array<string, int> */
    public function historyCounts(): array
    {
        return ['entities.reservation.model' => $this->reservations()->count()];
    }

    /**
     * `reservation_resource.resource_id` restricts deletes — the reservation history
     * has to survive the resource being retired.
     */
    public function forceDeleteBlockedReason(): ?string
    {
        return $this->forceDeleteReasonFor([
            'entities.reservation.model' => $this->countedRelation('reservations'),
        ]);
    }
}
