<?php

namespace App\Models;

use App\Models\Pivots\InstitutionInstitutionType;
use App\Models\Pivots\InstitutionMeeting;
use App\Models\Pivots\InstitutionSuccession;
use App\Services\PublicInstitutionSearchIndexBuilder;
use App\Services\Typesense\SearchText;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * PublicInstitution - Extends Institution for public display and search indexing
 *
 * Only active institutions are indexed and searchable in the public contacts search.
 *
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
 * @property-read Collection<int, Cadence> $cadences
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
 * @method static Builder<static>|PublicInstitution archived()
 * @method static Builder<static>|PublicInstitution hasActiveDuties()
 * @method static Builder<static>|PublicInstitution newModelQuery()
 * @method static Builder<static>|PublicInstitution newQuery()
 * @method static Builder<static>|PublicInstitution notArchived()
 * @method static Builder<static>|PublicInstitution onlyTrashed()
 * @method static Builder<static>|PublicInstitution pkpAlias(string $alias)
 * @method static Builder<static>|PublicInstitution publiclyVisible()
 * @method static Builder<static>|PublicInstitution query()
 * @method static Builder<static>|PublicInstitution whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|PublicInstitution whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|PublicInstitution whereLocale(string $column, string $locale)
 * @method static Builder<static>|PublicInstitution whereLocales(string $column, array $locales)
 * @method static Builder<static>|PublicInstitution whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|PublicInstitution withSearchableRelations()
 * @method static Builder<static>|PublicInstitution withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|PublicInstitution withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'institutions')]
class PublicInstitution extends Institution
{
    use Searchable;

    /**
     * Share the parent Institution's morph alias — see App\Models\PublicNews::getMorphClass().
     */
    #[\Override]
    public function getMorphClass(): string
    {
        return MorphMap::alias(MorphMap::ALIASED_TO_PARENT[static::class]);
    }

    /**
     * Override types relationship to use correct morph name
     * Laravel would default to 'public_institution' based on model name
     */
    #[\Override]
    public function types(): BelongsToMany
    {
        return $this->belongsToMany(InstitutionType::class, 'institution_institution_type', 'institution_id', 'institution_type_id')->using(InstitutionInstitutionType::class);
    }

    /**
     * Override duties relationship to use correct foreign key
     * Laravel would default to 'public_institution_id' based on model name
     */
    #[\Override]
    public function duties(): HasMany
    {
        return $this->hasMany(Duty::class, 'institution_id', 'id');
    }

    /**
     * Override meetings relationship to use correct pivot table
     * Laravel would default to 'institution_public_institution' based on model name
     */
    #[\Override]
    public function meetings(): BelongsToMany
    {
        return $this->belongsToMany(Meeting::class, 'institution_meeting', 'institution_id', 'meeting_id')
            ->using(InstitutionMeeting::class);
    }

    /**
     * Determine if institution should be indexed for public search
     */
    #[\Override]
    public function shouldBeSearchable(): bool
    {
        return $this->isPubliclyVisible();
    }

    #[\Override]
    public function scopeWithSearchableRelations(Builder $query): void
    {
        $query->with([
            'tenant',
            'types',
            'media',
            'duties' => fn ($duties) => $duties->whereNull('duties.archived_at')->orderBy('order')->with([
                'current_users' => fn ($users) => $users->select([
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.profile_photo_path',
                    'users.profile_photo_focal_point',
                ]),
            ]),
        ]);
    }

    #[\Override]
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->publiclyVisible()->withSearchableRelations();
    }

    /**
     * Get searchable array for Typesense indexing.
     * Delegates to PublicInstitutionSearchIndexBuilder.
     */
    #[\Override]
    public function toSearchableArray(): array
    {
        if (! $this->shouldBeSearchable()) {
            return [];
        }

        return [...app(PublicInstitutionSearchIndexBuilder::class)->build($this), ...SearchText::forModel($this)];
    }

    /**
     * Get the index name for the model
     */
    #[\Override]
    public function searchableAs(): string
    {
        return config('scout.prefix').'public_institutions';
    }

    /**
     * Get the engine used to index the model
     */
    #[\Override]
    public function searchableUsing()
    {
        return app(EngineManager::class)->engine('typesense');
    }
}
