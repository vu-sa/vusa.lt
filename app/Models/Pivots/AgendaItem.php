<?php

namespace App\Models\Pivots;

use App\Contracts\Commentable;
use App\Enums\AgendaItemTemplate;
use App\Enums\AgendaItemType;
use App\Models\Activity;
use App\Models\AgendaItemNote;
use App\Models\Comment;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Problem;
use App\Models\PublicMeeting;
use App\Models\Tenant;
use App\Models\Traits\HasComments;
use App\Models\Traits\HasConfirmation;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\User;
use App\Models\Vote;
use App\Services\AgendaItemPresenter;
use App\Services\MeetingCompletionService;
use App\Services\Typesense\MeetingSearchEngine;
use App\Services\Typesense\MeetingSearchLock;
use App\Services\Typesense\SearchText;
use App\Services\VoteStatisticsCalculator;
use Database\Factories\AgendaItemFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Touches;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Support\LogOptions;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property string $meeting_id
 * @property string|null $matter_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property int $order
 * @property bool $brought_by_students
 * @property AgendaItemType|null $type
 * @property string|null $start_time
 * @property string|null $end_time
 * @property array|string|null $title
 * @property array|string|null $description
 * @property array|string|null $student_position
 * @property bool $is_private
 * @property array|string|null $public_title
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Vote> $additionalVotes
 * @property-read Collection<int, Comment> $comments
 * @property-read array $translatable_columns_from
 * @property-read Collection<int, Institution> $institutions
 * @property-read Vote|null $mainVote
 * @property-read Meeting|null $meeting
 * @property AgendaItemTemplate|null $template
 * @property array<string, string|null>|null $template_data
 * @property Carbon|null $confirmed_at
 * @property string|null $confirmed_by
 * @property-read User|null $confirmedBy
 * @property-read AgendaItemNote|null $note
 * @property-read Collection<int, Problem> $problems
 * @property-read Collection<int, Comment> $rootComments
 * @property-read Collection<int, Tenant> $tenants
 * @property-read mixed $translations
 * @property-read Collection<int, Vote> $votes
 * @property-read int|null $institutions_count
 * @property-read int|null $tenants_count
 *
 * @method static \Database\Factories\AgendaItemFactory factory($count = null, $state = [])
 * @method static Builder<static>|AgendaItem newModelQuery()
 * @method static Builder<static>|AgendaItem newQuery()
 * @method static Builder<static>|AgendaItem query()
 * @method static Builder<static>|AgendaItem whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|AgendaItem whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|AgendaItem whereLocale(string $column, string $locale)
 * @method static Builder<static>|AgendaItem whereLocales(string $column, array $locales)
 * @method static Builder<static>|AgendaItem whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|AgendaItem withSearchableRelations()
 *
 * @mixin \Eloquent
 */
#[Hidden(['template_data', 'confirmed_at', 'confirmed_by', 'confirmedBy'])]
#[Table(name: 'agenda_items')]
#[Touches(['meeting'])]
#[Unguarded]
class AgendaItem extends Pivot implements Commentable
{
    use HasComments, HasConfirmation, HasFactory, HasRelationships, HasUlids, LogsModelActivity, Searchable;
    use HasTranslations {
        toArray as private translatedArray;
        setAttribute as private translatedSetAttribute;
    }

    #[\Override]
    public $incrementing = true;

    /** @var list<string> */
    public $translatable = ['title', 'description', 'student_position', 'public_title'];

    public function setAttribute($key, $value): static
    {
        if ($key === 'public_title' && $value === null) {
            $this->setTranslations($key, []);

            return $this;
        }

        return $this->translatedSetAttribute($key, $value);
    }

    /** The change history outlives the item's privacy, so it never records the person or the reasoning. */
    public function getActivitylogOptions(): LogOptions
    {
        $excluded = ['template_data', 'confirmed_at', 'confirmed_by'];
        if ($this->template !== null || $this->getRawOriginal('template') !== null) {
            $excluded[] = 'title';
        }

        return $this->defaultActivitylogOptions()->logExcept($excluded);
    }

    /** Default serialization must be safe even when a new surface forgets its audience. */
    public function toArray(): array
    {
        return $this->is_private ? AgendaItemPresenter::redacted($this) : $this->translatedArray();
    }

    public function toInternalArray(): array
    {
        return $this->translatedArray();
    }

    /** Writes the indexes inside the lock, not via syncPublicSearchIndex(): a queued write could land after the eviction. */
    public function save(array $options = []): bool
    {
        return app(MeetingSearchLock::class)->run((string) $this->meeting_id, function () use ($options): bool {
            $this->normalizeTemplate();
            $this->invalidateChangedConfirmation();
            $visibilityChanged = $this->isDirty('is_private');
            $meeting = ($visibilityChanged || $this->is_private) ? $this->meeting : null;
            $publicMeeting = $meeting ? PublicMeeting::query()->find($meeting->id) : null;

            if ($visibilityChanged && $this->is_private && $this->exists) {
                // Evict before writing: a failed search connection must not leave old public content.
                $this->evictFromSearch($meeting, $publicMeeting);
            }

            $confirmationCleared = $this->isDirty('confirmed_at') && $this->confirmed_at === null;
            $saved = parent::save($options);

            if ($saved && ($visibilityChanged || $this->is_private)) {
                // No meeting means a trashed one, whose items stay out of search (shouldBeSearchable()).
                if ($meeting) {
                    $this->searchableUsing()->update(new Collection([$this]));
                    $meeting->searchableUsing()->update(new Collection([$meeting]));
                }
                if ($publicMeeting?->shouldBeSearchable()) {
                    $publicMeeting->searchableUsing()->update(new Collection([$publicMeeting]));
                }
            }

            if ($saved && $confirmationCleared) {
                $this->refreshAfterQuietReopening();
            }

            return $saved;
        });
    }

    private function normalizeTemplate(): void
    {
        $previous = $this->getOriginal('template');
        $templateChanged = $this->isDirty('template');

        if ($this->template === null) {
            if ($templateChanged && $previous instanceof AgendaItemTemplate) {
                $definition = $previous->definition();
                if ($definition->alwaysPrivate()) {
                    $this->is_private = true;
                }

                $generic = ['lt' => $definition->publicTitle('lt'), 'en' => $definition->publicTitle('en')];
                $this->template_data = null;
                $this->setTranslations('title', []);
                $this->title = $generic;
                $this->public_title = $generic;
            }

            return;
        }

        $definition = $this->template->definition();
        if ($this->type === null || ! in_array($this->type, $definition->types(), true)) {
            $this->type = $definition->defaultType();
        }
        foreach ($definition->fixedValues() as $attribute => $value) {
            $this->setAttribute($attribute, $value);
        }

        $switchingTemplate = $previous !== null && $templateChanged;
        if ($definition->alwaysPrivate()) {
            $this->is_private = true;
            $this->setTranslations('public_title', []);
            $this->public_title = ['lt' => $definition->publicTitle('lt'), 'en' => $definition->publicTitle('en')];
        } elseif ($switchingTemplate && $this->getOriginal('is_private')) {
            $this->is_private = true;
            $this->attributes['public_title'] = $this->getRawOriginal('public_title');
        }

        $data = $this->template_data;
        if ($templateChanged || $this->isDirty('template_data')) {
            $fields = array_column($definition->fields(), null, 'key');
            $stored = $templateChanged ? [] : ($this->getOriginal('template_data') ?? []);
            $retired = array_diff_key($stored, $fields);
            $data = $data === null && $retired === [] ? null : array_intersect_key($data ?? [], $fields) + $retired;
            $this->template_data = $data;
        }

        $title = $definition->title($data ?? []) ?? $definition->publicTitle('lt');
        if ($this->getTranslations('title') !== ['lt' => $title]) {
            $this->setTranslations('title', []);
            $this->title = ['lt' => $title];
        }
    }

    private function evictFromSearch(?Meeting $meeting, ?PublicMeeting $publicMeeting): void
    {
        $this->searchableUsing()->delete(new Collection([$this]));
        if ($meeting) {
            $meeting->searchableUsing()->delete(new Collection([$meeting]));
        }
        if ($publicMeeting) {
            $publicMeeting->searchableUsing()->delete(new Collection([$publicMeeting]));
        }
    }

    /**
     * English agenda items are the exception, not the rule. Falling back to Lithuanian keeps
     * the English page readable instead of blank; `config('app.fallback_locale')` is `en`,
     * which would resolve to nothing here.
     */
    public function getFallbackLocale(): string
    {
        return 'lt';
    }

    protected static function newFactory(): Factory
    {
        return AgendaItemFactory::new();
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'type' => AgendaItemType::class,
            'template' => AgendaItemTemplate::class,
            'template_data' => 'array',
            'confirmed_at' => 'datetime',
            'brought_by_students' => 'boolean',
            'is_private' => 'boolean',
        ];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * Get all votes for this agenda item.
     *
     * @return HasMany<Vote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class, 'agenda_item_id', 'id')->orderBy('order');
    }

    /**
     * Get the main vote for this agenda item.
     */
    public function mainVote(): HasOne
    {
        return $this->hasOne(Vote::class, 'agenda_item_id', 'id')->where('is_main', true);
    }

    /**
     * The votes that decide the item's outcome: the main vote when one is marked, otherwise all
     * of them. Mirrored by getOutcomeVotes() in useAgendaItemStyling.ts.
     *
     * @return Collection<int, Vote>
     */
    public function outcomeVotes(): Collection
    {
        $mainVote = $this->votes->firstWhere('is_main', true);

        return $mainVote instanceof Vote ? new Collection([$mainVote]) : $this->votes;
    }

    /**
     * The one vote whose fields stand for the item, or null when several votes share the outcome.
     */
    public function outcomeVote(): ?Vote
    {
        $outcomeVotes = $this->outcomeVotes();

        return $outcomeVotes->count() === 1 ? $outcomeVotes->first() : null;
    }

    /** A field the outcome votes disagree on has no single value. */
    public function sharedOutcomeValue(string $field): string|bool|null
    {
        $values = $this->outcomeVotes()->pluck($field)->uniqueStrict();

        return $values->count() === 1 ? $values->first() : null;
    }

    /**
     * Get additional (non-main) votes for this agenda item.
     */
    public function additionalVotes(): HasMany
    {
        return $this->hasMany(Vote::class, 'agenda_item_id', 'id')->where('is_main', false)->orderBy('order');
    }

    /**
     * The private collaborative notes document ("Atstovų pastabos") for this item.
     *
     * @return HasOne<AgendaItemNote, $this>
     */
    public function note(): HasOne
    {
        return $this->hasOne(AgendaItemNote::class, 'agenda_item_id', 'id');
    }

    public function problems(): BelongsToMany
    {
        return $this->belongsToMany(Problem::class, 'agenda_item_problem', 'agenda_item_id', 'problem_id')->withTimestamps();
    }

    public function institutions(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->meeting(), (new Meeting)->institutions());
    }

    public function tenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institutions(), (new Institution)->tenant());
    }

    /**
     * Get the index name for the model.
     * Uses 'agenda_items' for admin search (with scoped API keys for tenant filtering).
     */
    public function searchableAs(): string
    {
        return config('scout.prefix').'agenda_items';
    }

    /**
     * A trashed meeting keeps its items so a restore is lossless (`Meeting::booted()`), but
     * they must not stay findable: the record page cannot open without its meeting.
     */
    public function shouldBeSearchable(): bool
    {
        return $this->meeting !== null;
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with([
            'meeting.institutions.tenant',
            'meeting.institutions.types',
            'votes',
        ]);
    }

    /**
     * @param  Builder<AgendaItem>  $query
     * @return Builder<AgendaItem>
     */
    protected function makeAllSearchableUsing(Builder $query)
    {
        return $query->withSearchableRelations();
    }

    /**
     * Get searchable array for Typesense indexing.
     * Includes tenant_ids for scoped API key filtering in admin search.
     */
    public function toSearchableArray(): array
    {
        // Load required relationships
        $this->loadMissing([
            'meeting.institutions.tenant',
            'meeting.institutions.types',
            'votes',
        ]);

        $meeting = $this->getRelation('meeting');

        /** @var Vote|null $mainVote */
        $mainVote = $this->votes->firstWhere('is_main', true);

        // An item without a meeting has no institutions to exempt it, so it keeps the full rule.
        $requiresStudentPerspective = $meeting instanceof Meeting ? $meeting->requiresStudentPerspective() : true;
        $voteStats = $this->calculateVoteStatistics($requiresStudentPerspective);

        $type = $this->getAttribute('type');
        $typeValue = $type instanceof AgendaItemType ? $type->value : null;

        // Build base array that is always returned (prevents false-positive schema
        // mismatches when the model is validated without a loaded meeting)
        $searchableArray = [
            ...SearchText::forModel($this),
            'id' => $this->id,
            'title' => $this->template?->definition()->alwaysPrivate()
                ? $this->template->definition()->publicTitle('lt')
                : $this->getTranslation('title', 'lt'),
            'description' => $this->getTranslation('description', 'lt'),
            'order' => $this->order,
            'is_private' => (bool) $this->is_private,

            // New fields
            'type' => $typeValue,
            'student_position' => $this->getTranslation('student_position', 'lt'),
            'has_student_position' => collect($this->getTranslations('student_position'))->contains(fn ($text): bool => trim((string) $text) !== ''),
            'brought_by_students' => (bool) $this->brought_by_students,

            'student_vote' => $this->sharedOutcomeValue('student_vote'),
            'decision' => $this->sharedOutcomeValue('decision'),
            'student_benefit' => $this->sharedOutcomeValue('student_benefit'),
            'is_consensus' => (bool) $this->sharedOutcomeValue('is_consensus'),

            // Vote counts
            'votes_count' => $this->votes->count(),
            'main_vote_exists' => $mainVote !== null,
            'has_consensus_votes' => $voteStats['has_consensus_votes'],
            'consensus_votes_count' => $voteStats['consensus_votes_count'],

            // Meeting info for context (null-safe for orphaned/empty items)
            'meeting_id' => $this->meeting_id,
            'meeting_title' => $meeting?->title,
            'meeting_start_time' => $meeting?->start_time?->timestamp,
            'meeting_start_time_formatted' => $meeting?->start_time?->format('Y-m-d H:i'),
            'meeting_year' => $meeting?->start_time?->year,
            'meeting_month' => $meeting?->start_time?->month,

            // Completion status indicators (based on all votes)
            'has_student_vote' => $voteStats['has_any_student_vote'],
            'has_decision' => $voteStats['has_any_decision'],
            'has_student_benefit' => $voteStats['has_any_student_benefit'],
            'is_complete' => app(MeetingCompletionService::class)->itemIsComplete($this, $requiresStudentPerspective),

            // Vote alignment (based on all votes) - boolean for Typesense compatibility
            'vote_matches' => $voteStats['vote_matches'] > 0,
            'vote_mismatches' => $voteStats['vote_mismatches'] > 0,
            'vote_alignment_status' => $this->calculateVoteAlignmentStatus($requiresStudentPerspective),

            // Tenant / institution context — always present (empty defaults) so the
            // document satisfies the required schema fields even for agenda items
            // without a meeting; overridden below when the meeting exists.
            'tenant_ids' => [],
            'tenant_shortnames' => [],
            'institution_id' => null,
            'institution_name_lt' => null,
            'institution_name_en' => null,
            'institution_ids' => [],
            'institution_type_ids' => [],

            'created_at' => $this->created_at->timestamp,
            'updated_at' => $this->updated_at->timestamp,
        ];

        // Add meeting-derived tenant/institution data only when the meeting exists
        if ($meeting instanceof Meeting) {
            // Get tenant IDs for filtering with scoped API keys
            $tenantIds = $meeting->institutions
                ->pluck('tenant.id')
                ->filter()
                ->unique()
                ->map(fn ($id) => (int) $id)
                ->values()
                ->toArray();

            // Get tenant shortnames for faceting/display
            $tenantShortnames = $meeting->institutions
                ->pluck('tenant.shortname')
                ->filter()
                ->unique()
                ->values()
                ->toArray();

            // Get institution info
            $institution = $meeting->institutions->first();

            $searchableArray = array_merge($searchableArray, [
                // Tenant filtering (CRITICAL for scoped API keys)
                'tenant_ids' => $tenantIds,
                'tenant_shortnames' => $tenantShortnames,

                // Institution info
                'institution_id' => $institution?->id,
                'institution_name_lt' => $institution?->getTranslation('name', 'lt'),
                'institution_name_en' => $institution?->getTranslation('name', 'en'),

                // All institutions (for .own scope filtering)
                'institution_ids' => $meeting->institutions->pluck('id')->toArray(),
                'inactive_institution_ids' => $meeting->institutions->filter(fn ($institution) => ! $institution->is_active)->pluck('id')->values()->all(),

                // Compared with the public meeting types when a scoped key is made (TypesenseScopedKeyService)
                'institution_type_ids' => $meeting->institutions
                    ->flatMap(fn ($institution) => $institution->types->pluck('id'))
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all(),
            ]);
        }

        $replaced = $this->template?->definition()->replacesStandardFields() ?? [];
        if (in_array('student_position', $replaced, true)) {
            $replaced[] = 'has_student_position';
        }

        return array_diff_key($searchableArray, array_fill_keys($replaced, true));
    }

    /**
     * Calculate vote statistics from all votes for this agenda item.
     * Delegates to VoteStatisticsCalculator.
     */
    protected function calculateVoteStatistics(bool $requiresStudentPerspective = true): array
    {
        $votes = $this->relationLoaded('votes') ? $this->votes : $this->votes()->get();

        return app(VoteStatisticsCalculator::class)->calculate($votes, $requiresStudentPerspective);
    }

    /**
     * Calculate overall vote alignment status for this agenda item.
     * Delegates to VoteStatisticsCalculator.
     *
     * @return string 'match', 'mismatch', 'mixed', 'incomplete', 'neutral'
     */
    protected function calculateVoteAlignmentStatus(bool $requiresStudentPerspective = true): string
    {
        $votes = $this->relationLoaded('votes') ? $this->votes : $this->votes()->get();

        return app(VoteStatisticsCalculator::class)->alignmentStatus($votes, $requiresStudentPerspective);
    }

    /**
     * Get the engine used to index the model
     */
    public function searchableUsing()
    {
        return MeetingSearchEngine::resolve();
    }
}
