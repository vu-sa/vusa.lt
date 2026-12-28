<?php

namespace App\Models;

use App\Contracts\Archivable;
use App\Contracts\GuardsForceDelete;
use App\Enums\InstitutionScope;
use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\RefreshMeetingTitles;
use App\Models\Pivots\InstitutionInstitutionType;
use App\Models\Traits\GuardsForceDeleteWhenReferenced;
use App\Models\Traits\HasArchive;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\HasTypeHierarchy;
use App\Models\Traits\LogsModelActivity;
use App\Services\InstitutionRelationService;
use App\Services\InstitutionScopeResolver;
use App\Services\RepStatisticsCache;
use App\Settings\DutyTypeSettings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property array|string|null $title
 * @property array|string|null $short_name
 * @property array|string|null $description
 * @property string|null $slug
 * @property array<array-key, mixed>|null $extra_attributes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property Carbon|null $archived_at
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, InstitutionType> $descendants
 * @property-read string|null $force_delete_blocked_reason
 * @property-read bool $is_archived
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, InstitutionTypeLink> $incomingLinks
 * @property-read InstitutionInstitutionType|null $pivot
 * @property-read Collection<int, Institution> $institutions
 * @property-read Collection<int, InstitutionTypeLink> $outgoingLinks
 * @property-read InstitutionType|null $parent
 * @property-read Collection<int, InstitutionType> $recursiveDescendants
 * @property-read InstitutionType|null $recursiveParent
 * @property-read mixed $translations
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType archived()
 * @method static \Database\Factories\InstitutionTypeFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType notArchived()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionType withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Fillable(['title', 'short_name', 'description', 'slug', 'parent_id', 'extra_attributes'])]
class InstitutionType extends Model implements Archivable, GuardsForceDelete
{
    use GuardsForceDeleteWhenReferenced, HasArchive, HasFactory, HasTranslations, HasTypeHierarchy, LogsModelActivity, SoftDeletes;

    protected $translatable = ['title', 'short_name', 'description'];

    protected function casts(): array
    {
        return ['extra_attributes' => 'array'];
    }

    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    protected static function booted(): void
    {
        $flush = function (): void {
            app(InstitutionScopeResolver::class)->flush();
            Cache::forget(HandleInertiaRequests::INSTITUTION_TYPES_CACHE_KEY);
        };

        static::saved($flush);
        static::saved(function (self $type): void {
            if ($type->wasChanged('extra_attributes') && ($type->getOriginal('extra_attributes')['meeting_kind'] ?? null) !== ($type->extra_attributes['meeting_kind'] ?? null)) {
                RefreshMeetingTitles::dispatch($type->institutions()->pluck('institutions.id')->all());
            }

            $scopeChanged = $type->wasChanged('parent_id')
                || ($type->wasChanged('extra_attributes') && ($type->getOriginal('extra_attributes')['governance_scope'] ?? null) !== ($type->extra_attributes['governance_scope'] ?? null));

            if ($type->wasChanged(['title', 'short_name'])) {
                RepStatisticsCache::invalidate();
            }

            if ($scopeChanged) {
                self::refreshScopedInstitutions($type);
            }
        });
        static::deleted($flush);
        static::restored($flush);
        // Losing or regaining a type can move its institutions in or out of the counted scopes.
        static::deleted(fn (self $type) => self::refreshScopedInstitutions($type));
        static::restored(fn (self $type) => self::refreshScopedInstitutions($type));
        static::forceDeleted($flush);

        $refreshMeetingTitles = function (self $type): void {
            if ($type->extra_attributes['meeting_kind'] ?? null) {
                RefreshMeetingTitles::dispatch($type->institutions()->pluck('institutions.id')->all());
            }
        };

        static::deleted($refreshMeetingTitles);
        static::restored($refreshMeetingTitles);

        static::deleted(fn () => InstitutionRelationService::flush());
        static::restored(fn () => InstitutionRelationService::flush());
    }

    /** @return BelongsToMany<Institution, $this, InstitutionInstitutionType> */
    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class)->using(InstitutionInstitutionType::class);
    }

    public function ownGovernanceScope(): ?InstitutionScope
    {
        $value = $this->extra_attributes['governance_scope'] ?? null;

        return is_string($value) ? InstitutionScope::tryFrom($value) : null;
    }

    public function governanceScope(): ?InstitutionScope
    {
        return app(InstitutionScopeResolver::class)->forType($this->id);
    }

    /** @return HasMany<InstitutionTypeLink, $this> */
    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(InstitutionTypeLink::class, 'source_type_id');
    }

    /** @return HasMany<InstitutionTypeLink, $this> */
    public function incomingLinks(): HasMany
    {
        return $this->hasMany(InstitutionTypeLink::class, 'target_type_id');
    }

    /**
     * Why the type must stay: the public Valdyba tab finds boards by it.
     */
    public function deleteBlockedReason(): ?string
    {
        return app(DutyTypeSettings::class)->board_institution_type_id === (int) $this->id
            ? (string) __('settings.purposes.duty_types.delete_blocked', ['parts' => __('settings.purposes.board.label')])
            : null;
    }

    public function archiveBlockedReason(): ?string
    {
        return app(DutyTypeSettings::class)->board_institution_type_id === (int) $this->id
            ? (string) __('archive.system_purpose', ['parts' => __('settings.purposes.board.label')])
            : null;
    }

    public function forceDeleteBlockedReason(): ?string
    {
        return $this->deleteBlockedReason() ?? $this->forceDeleteReasonFor([
            'trash.blockers.type_assignments' => $this->institutions()->withTrashed()->count(),
            'entities.institutionType.model' => $this->descendants()->withTrashed()->count(),
        ]);
    }

    /**
     * Statistics and indexed activity status depend on the resolved scope of these types' institutions.
     */
    private static function refreshScopedInstitutions(self $type): void
    {
        RepStatisticsCache::invalidate();
        $typeIds = $type->getDescendantsAndSelf(withTrashed: true)->pluck('id')->all();
        // Read through the pivot, so a type trashed a moment ago still finds its institutions.
        $institutionIds = InstitutionInstitutionType::query()->whereIn('institution_type_id', $typeIds)->pluck('institution_id')->unique()->all();

        dispatch(function () use ($institutionIds): void {
            Institution::query()
                ->whereKey($institutionIds)
                ->withSearchableRelations()
                ->chunkById(100, fn ($institutions) => $institutions->searchable());
        })->afterResponse();
    }
}
