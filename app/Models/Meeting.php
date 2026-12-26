<?php

namespace App\Models;

use App\Actions\AnnounceMeetingInCalendar;
use App\Actions\Cadences\SyncCadenceDatesFromAnchors;
use App\Actions\GetInstitutionMembers;
use App\Contracts\Commentable;
use App\Contracts\SharepointFileableContract;
use App\Enums\AgendaItemTemplate;
use App\Enums\MeetingKind;
use App\Enums\MeetingType;
use App\Events\FileableNameUpdated;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Pivots\InstitutionMeeting;
use App\Models\Traits\HasComments;
use App\Models\Traits\HasPublicSearchMirror;
use App\Models\Traits\HasSharepointFiles;
use App\Models\Traits\HasTasks;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\Traits\LogsRelationshipChanges;
use App\Services\AgendaItemPresenter;
use App\Services\MeetingCompletionService;
use App\Services\MeetingRepresentativeResolver;
use App\Services\Meetings\GanttTimelineBounds;
use App\Services\SeasonRewards;
use App\Services\Typesense\MeetingSearchEngine;
use App\Services\Typesense\SearchText;
use App\Services\VoteStatisticsCalculator;
use App\Support\MeetingTitle;
use App\Tasks\Subscribers\MeetingTaskSubscriber;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Scout\Searchable;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property string $title
 * @property MeetingType|null $type
 * @property MeetingKind|null $meeting_kind
 * @property Carbon $start_time
 * @property Carbon|null $end_time
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property array|string|null $description
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, AgendaItem> $agendaItems
 * @property-read Collection<int, FileableFile> $availableFiles
 * @property-read Calendar|null $calendarEvent
 * @property-read Collection<int, Comment> $comments
 * @property-read mixed $completion_status
 * @property-read Collection<int, Document> $documents
 * @property-read Collection<int, FileableFile> $fileableFiles
 * @property-read bool $has_protocol
 * @property-read bool $has_report
 * @property-read array $outcome_summary
 * @property-read bool $requires_student_perspective
 * @property-read array $translatable_columns_from
 * @property-read mixed $has_calendar_event
 * @property-read Collection<int, Institution> $institutions
 * @property-read mixed $is_joint
 * @property-read mixed $is_public
 * @property-read Collection<int, Comment> $rootComments
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Tenant> $tenants
 * @property-read mixed $translations
 * @property-read mixed $type_label
 * @property-read mixed $type_slug
 * @property-read Collection<int, User> $users
 * @property-read int|null $users_count
 * @property-read int|null $tenants_count
 *
 * @method static \Database\Factories\MeetingFactory factory($count = null, $state = [])
 * @method static Builder<static>|Meeting newModelQuery()
 * @method static Builder<static>|Meeting newQuery()
 * @method static Builder<static>|Meeting onlyTrashed()
 * @method static Builder<static>|Meeting query()
 * @method static Builder<static>|Meeting whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Meeting whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static Builder<static>|Meeting whereLocale(string $column, string $locale)
 * @method static Builder<static>|Meeting whereLocales(string $column, array $locales)
 * @method static Builder<static>|Meeting whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 * @method static Builder<static>|Meeting withSearchableRelations()
 * @method static Builder<static>|Meeting withTrashed(bool $withTrashed = true)
 * @method static Builder<static>|Meeting withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class Meeting extends Model implements Commentable, SharepointFileableContract
{
    use HasComments, HasFactory, HasPublicSearchMirror, HasRelationships, HasSharepointFiles, HasTasks, HasTranslations, HasUlids, LogsModelActivity, LogsRelationshipChanges, Searchable, SoftDeletes;

    /** @var array<string, bool> */
    private array $hadMemberMemo = [];

    /**
     * `title` stays a plain column: it is generated ({@see MeetingTitle}), never authored, so it
     * is stored in Lithuanian and localized at read time.
     *
     * @var list<string>
     */
    public $translatable = ['description'];

    /**
     * English meeting blurbs are the exception, not the rule — see AgendaItem::getFallbackLocale().
     */
    public function getFallbackLocale(): string
    {
        return 'lt';
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            // The column has always been a datetime; leaving it uncast made `end_time` a
            // string while `start_time` was a Carbon, which broke every caller that treated
            // the pair alike (AnnounceMeetingInCalendar, syncCalendarEventTiming).
            'end_time' => 'datetime',
            'type' => MeetingType::class,
            'meeting_kind' => MeetingKind::class,
        ];
    }

    /** Not auto-appended because it needs the institutions relation. */
    protected function isJoint(): Attribute
    {
        return Attribute::make(get: function () {
            if (! $this->relationLoaded('institutions')) {
                $this->load('institutions');
            }

            return $this->institutions->count() > 1;
        });
    }

    /**
     * Check if meeting is publicly visible based on institution types.
     * Uses Institution::has_public_meetings which checks MeetingSettings.
     */
    protected function isPublic(): Attribute
    {
        return Attribute::make(get: fn () => $this->isPubliclyVisible());
    }

    /**
     * The single answer to "may the public see this meeting" — the meeting page, institution
     * meeting lists and the public search index all gate on this. Settings-only, deliberately:
     * a published calendar announcement still shows the agenda inline on the event page (see
     * PublicPageController::meetingBehind()), but does not by itself open the meeting page or
     * search entry — those stay behind MeetingSettings::public_meeting_institution_type_ids.
     */
    public function isPubliclyVisible(): bool
    {
        if (! $this->relationLoaded('institutions')) {
            $this->load('institutions.types');
        }

        foreach ($this->institutions as $institution) {
            if ($institution->has_public_meetings) {
                return true;
            }
        }

        return false;
    }

    /**
     * Where, if anywhere, the public sees this meeting. The meeting page wins over a published
     * calendar event because it shows more; a draft event exposes nothing yet.
     *
     * @return array{mode: 'public_page'|'calendar_event'|'calendar_draft'|'internal', url: string|null}
     */
    public function publicVisibility(string $locale): array
    {
        $tenant = $this->isPubliclyVisible() ? $this->institutions->first()?->tenant : null;

        if ($tenant !== null) {
            return ['mode' => 'public_page', 'url' => route('publicMeetings.show', [
                'subdomain' => $tenant->subdomain(),
                'lang' => $locale,
                'meeting' => $this,
            ])];
        }

        $event = $this->calendarEvent;

        if ($event === null) {
            return ['mode' => 'internal', 'url' => null];
        }

        return $event->is_draft
            ? ['mode' => 'calendar_draft', 'url' => null]
            : ['mode' => 'calendar_event', 'url' => $event->publicUrl($locale)];
    }

    /**
     * @return array<string, mixed>
     */
    public function voteStatistics(): array
    {
        $this->loadMissing('agendaItems.votes');

        $allVotes = $this->agendaItems->flatMap(fn ($item) => $item->votes);

        return app(VoteStatisticsCalculator::class)->calculate($allVotes, $this->requiresStudentPerspective());
    }

    /**
     * Whether this meeting records how the students voted and whether the outcome favoured them.
     *
     * False only for VU SA's own bodies — there the representatives *are* the organisation, so
     * `student_vote` and `student_benefit` have no separate answer and demanding them left every
     * such meeting permanently "incomplete".
     */
    public function requiresStudentPerspective(): bool
    {
        $this->loadMissing('institutions.types');

        return app(MeetingCompletionService::class)
            ->institutionsRequireStudentPerspective($this->institutions);
    }

    /**
     * The older names search documents carry these counts under; `vote_alignment_status` sits beside them.
     *
     * @return array{vote_matches: int, vote_mismatches: int, incomplete_vote_data: int}
     */
    protected function searchableVoteCounts(): array
    {
        $summary = $this->outcomeSummary();

        return [
            'vote_matches' => $summary['outcome_aligned'],
            'vote_mismatches' => $summary['outcome_misaligned'],
            'incomplete_vote_data' => $summary['outcome_unknown'],
        ];
    }

    /**
     * How the meeting went for an audience, and the one definition of it: search documents, the
     * Gantt, public pages and admin lists all read this. Without a viewer it holds only what is safe
     * to index. A hidden private item also withholds the completion status, which would reveal its state.
     *
     * @return array<string, int|string|null>
     */
    public function outcomeSummary(?User $viewer = null): array
    {
        $this->loadMissing('agendaItems.votes');

        $visibleItems = $this->agendaItems->filter(
            fn (AgendaItem $item) => ! $item->is_private || AgendaItemPresenter::canRead($item, $viewer),
        );

        return [
            ...app(VoteStatisticsCalculator::class)->outcomeSummary($visibleItems, $this->requiresStudentPerspective()),
            'completion_status' => $visibleItems->count() === $this->agendaItems->count() ? $this->completion_status : null,
        ];
    }

    /** For serialised public meetings, which never carry a viewer. */
    public function getOutcomeSummaryAttribute(): array
    {
        return $this->outcomeSummary();
    }

    /**
     * Get the engine used to index the model
     */
    public function searchableUsing()
    {
        return MeetingSearchEngine::resolve();
    }

    #[Scope]
    protected function withSearchableRelations(Builder $query): void
    {
        $query->with([
            'institutions.types',
            'institutions.tenant',
            'agendaItems.votes',
            'institutions.duties.users',
        ]);
    }

    /**
     * @template TModel of Meeting
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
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
        $this->loadMissing([
            'institutions.types',
            'institutions.tenant',
            'agendaItems.votes',
            'institutions.duties.users',
        ]);

        $tenantIds = $this->institutions
            ->pluck('tenant.id')
            ->filter()
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->toArray();

        $tenantShortnames = $this->institutions
            ->pluck('tenant.shortname')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $voteStats = app(VoteStatisticsCalculator::class)->calculate(
            $this->agendaItems->reject(fn ($item) => $item->is_private)->flatMap(fn ($item) => $item->votes),
            $this->requiresStudentPerspective(),
        );

        return [
            ...SearchText::forModel($this),
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->getTranslation('description', 'lt'),
            'start_time' => $this->start_time->timestamp,
            'start_time_formatted' => $this->start_time->format('Y-m-d H:i'),
            'year' => $this->start_time->year,
            'month' => $this->start_time->month,

            'tenant_ids' => $tenantIds,
            'tenant_shortnames' => $tenantShortnames,

            'institution_id' => $this->institutions->first()?->id,
            'institution_name_lt' => $this->institutions->first()?->getTranslation('name', 'lt'),
            'institution_name_en' => $this->institutions->first()?->getTranslation('name', 'en'),

            'institution_ids' => $this->institutions->pluck('id')->toArray(),
            'inactive_institution_ids' => $this->institutions->filter(fn (Institution $institution) => ! $institution->is_active)->pluck('id')->values()->all(),
            'institution_names' => $this->institutions->map(fn ($i) => $i->getTranslation('name', 'lt'))->toArray(),

            'institution_type_id' => $this->institutions->first()?->types->first()?->id,
            'institution_type_title' => $this->institutions->first()?->types->first()?->title,

            'agenda_items_count' => $this->agendaItems->count(),

            'votes_count' => $voteStats['total_votes'],

            'type' => $this->type?->value,
            'type_slug' => $this->type_slug,
            'type_label_lt' => $this->type?->label('lt'),
            'type_label_en' => $this->type?->label('en'),

            ...$this->outcomeSummary(),
            ...$this->searchableVoteCounts(),

            'governance_scope' => $this->institutions->first()?->governance_scope->value,

            // A fact, not the settings-dependent `is_public`: the scoped key compares these with the
            // public types at key time, so a settings change needs no reindex.
            'institution_type_ids' => $this->institutions
                ->flatMap(fn (Institution $institution) => $institution->types->pluck('id'))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all(),
            'is_recent' => $this->start_time->isAfter(now()->subMonths(6)),

            // Members on the meeting date only: `users` spans every term, so later holders would match old meetings.
            'user_names' => $this->membersOnMeetingDate()->pluck('name')->filter()->unique()->values()->all(),

            'created_at' => $this->created_at->timestamp,
            'updated_at' => $this->updated_at->timestamp,
        ];
    }

    /** @return HasMany<AgendaItem, $this> */
    public function agendaItems(): HasMany
    {
        return $this->hasMany(AgendaItem::class)->chaperone();
    }

    public function meetingKind(): MeetingKind
    {
        return $this->meeting_kind ?? $this->institutions->first()?->resolvedMeetingKind() ?? MeetingKind::Sitting;
    }

    /** @return list<AgendaItemTemplate> */
    public function agendaTemplates(): array
    {
        $this->loadMissing('institutions.types');

        return Institution::agendaTemplatesForTypes(
            $this->institutions->flatMap(fn (Institution $institution) => $institution->types),
        );
    }

    /** Preserves updated_at and fires no events; callers reindex when the title changes. */
    public function refreshTitle(): bool
    {
        $title = MeetingTitle::build($this->start_time, $this->type, 'lt', $this->meetingKind());

        if ($title === $this->title) {
            return false;
        }

        static::query()->withTrashed()->whereKey($this->getKey())
            ->update(['title' => $title, 'updated_at' => DB::raw('updated_at')]);
        $this->setAttribute('title', $title)->syncOriginalAttribute('title');

        return true;
    }

    /**
     * In attachment order: the first institution hosts the meeting's SharePoint folder and leads
     * every listing, so a joint institution added later must never displace it.
     */
    public function institutions(): BelongsToMany
    {
        return $this->belongsToMany(Institution::class)
            ->using(InstitutionMeeting::class)
            ->orderByPivot('created_at')
            ->orderBy('institutions.id');
    }

    /**
     * The public announcement of this meeting, when someone has made one.
     *
     * @return HasOne<Calendar, $this>
     */
    public function calendarEvent(): HasOne
    {
        return $this->hasOne(Calendar::class, 'meeting_id');
    }

    /**
     * Nutarimai, protokolai and other SharePoint documents produced by this meeting.
     *
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'meeting_id');
    }

    /** Every term ever held, including ended terms. Use GetInstitutionMembers::forMeeting() for holders on the meeting date. */
    public function users(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institutions(), (new Institution)->users());
    }

    /**
     * Whether the user held a duty in one of the meeting's institutions on the meeting's date —
     * a participant. Not `users()`: that spans every term, so a former member would reach every
     * later meeting too.
     */
    public function hadMemberAtTheTime(User $user): bool
    {
        $date = $this->start_time->toDateString();

        return $this->hadMemberMemo[$user->getKey().':'.$date] ??= self::dutiesHeldOn($user, $date)
            ->whereIn('duties.institution_id', $this->institutions()->select('institutions.id'))
            ->exists();
    }

    /**
     * GetInstitutionMembers::forMeeting() over the eager-loaded duty holders, so a bulk reindex stays one query per relation.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function membersOnMeetingDate(): \Illuminate\Support\Collection
    {
        $date = $this->start_time->toDateString();

        return $this->institutions
            ->flatMap(fn (Institution $institution) => $institution->duties)
            ->flatMap(fn (Duty $duty) => $duty->users)
            ->filter(function (User $user) use ($date): bool {
                /** @var Dutiable $term */
                $term = $user->pivot;

                return $term->start_date->toDateString() <= $date
                    && ($term->end_date === null || $term->end_date->toDateString() >= $date);
            })
            ->unique('id')
            ->values();
    }

    /** @param  Collection<int, self>  $meetings */
    public static function preloadMembershipAtMeetingTime(User $user, Collection $meetings): void
    {
        if ($meetings->isEmpty()) {
            return;
        }

        $memberMeetingIds = self::query()
            ->whereKey($meetings->modelKeys())
            ->whereHas('institutions', fn (Builder $institutions) => $institutions->whereIn(
                'institutions.id',
                self::dutiesHeldOn($user, DB::raw('date(meetings.start_time)'))->select('duties.institution_id'),
            ))
            ->pluck('meetings.id')
            ->flip();

        foreach ($meetings as $meeting) {
            $meeting->hadMemberMemo[$user->getKey().':'.$meeting->start_time->toDateString()] = $memberMeetingIds->has($meeting->id);
        }
    }

    /** @return MorphToMany<Duty, User, Dutiable, 'pivot'> */
    private static function dutiesHeldOn(User $user, string|Expression $date): MorphToMany
    {
        return $user->duties()
            ->whereDate('dutiables.start_date', '<=', $date)
            ->where(fn ($query) => $query->whereNull('dutiables.end_date')->orWhereDate('dutiables.end_date', '>=', $date));
    }

    /**
     * Get student representatives who were active at the time of this meeting.
     * Delegates to MeetingRepresentativeResolver.
     *
     * @return Collection<int, User>
     */
    public function getRepresentativesActiveAt(): Collection
    {
        return app(MeetingRepresentativeResolver::class)->resolve($this);
    }

    public function tenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->institutions(), (new Institution)->tenant());
    }

    /**
     * Get the localized type label.
     */
    protected function typeLabel(): Attribute
    {
        return Attribute::make(get: fn () => $this->type?->label(app()->getLocale()));
    }

    /**
     * Get the type value (used for icon mapping etc).
     */
    protected function typeSlug(): Attribute
    {
        return Attribute::make(get: fn () => $this->type?->value);
    }

    /**
     * Whether this meeting may be announced in the public calendar.
     *
     * Only VU SA's own bodies are: an external body's meeting is not VU SA's to publish.
     * A joint meeting qualifies on its VU SA side, which is also the side the announcement
     * is titled after ({@see AnnounceMeetingInCalendar}).
     */
    public function isAnnounceableInCalendar(): bool
    {
        return $this->announcingInstitution() !== null;
    }

    /** The VU SA body a joint meeting is announced under; its unit owns the event. */
    public function announcingInstitution(): ?Institution
    {
        $this->loadMissing('institutions.types');

        return $this->institutions->first(
            fn (Institution $institution): bool => $institution->governance_scope->isInternal()
        );
    }

    /**
     * Check if all agenda items have votes with completion fields filled.
     *
     * @return Attribute<'complete'|'incomplete'|'no_items', never>
     */
    protected function completionStatus(): Attribute
    {
        return Attribute::make(get: fn () => app(MeetingCompletionService::class)->calculate($this));
    }

    /**
     * Whether this meeting records the student-perspective vote fields — surfaced so public
     * listings can scope agenda item statuses the same way the meeting pages do.
     */
    public function getRequiresStudentPerspectiveAttribute(): bool
    {
        return $this->requiresStudentPerspective();
    }

    #[\Override]
    protected static function booted()
    {
        static::saving(function (Meeting $meeting): void {
            if ($meeting->exists && $meeting->isDirty('start_time')
                && ! $meeting->isDirty('end_time') && $meeting->end_time !== null) {
                $duration = $meeting->end_time->timestamp - $meeting->getOriginal('start_time')->timestamp;
                $meeting->end_time = $meeting->start_time->copy()->addUTCUnit('second', max(0, $duration));
            }

            if (blank($meeting->title) || ($meeting->exists && $meeting->isDirty(['start_time', 'type', 'meeting_kind']))) {
                $meeting->title = MeetingTitle::build(
                    $meeting->start_time,
                    $meeting->type,
                    'lt',
                    $meeting->meeting_kind ?? ($meeting->exists ? $meeting->meetingKind() : MeetingKind::Sitting),
                );
            }
        });

        static::updated(function (Meeting $meeting): void {
            if ($meeting->wasChanged('start_time')) {
                FileableNameUpdated::dispatch($meeting);
            }
        });

        static::saved(function (Meeting $meeting): void {
            $meeting->syncCalendarEventTiming();
            $meeting->syncAnchoredCadences();

            if ($meeting->wasChanged('start_time') && $meeting->isDirty('start_time')) {
                app(MeetingTaskSubscriber::class)->handleMeetingRescheduled($meeting);
            }

            $meeting->institutions()->pluck('tenant_id')->filter()->unique()->each(
                fn (int $tenantId) => SeasonRewards::forgetTenant($tenantId),
            );

            if ($meeting->wasRecentlyCreated || $meeting->wasChanged('start_time')) {
                GanttTimelineBounds::forget();
            }

            // Agenda keys admit former members by meeting_start_time, private items included.
            if ($meeting->wasChanged('start_time')) {
                $meeting->agendaItems()->withSearchableRelations()->get()->searchable();
            }
        });

        static::deleted(function (Meeting $meeting): void {
            GanttTimelineBounds::forget();

            // A soft delete keeps the items (see `deleting`), so only their index entries go.
            $meeting->agendaItems()->get()->unsearchable();
            $meeting->institutions()->pluck('tenant_id')->filter()->unique()->each(
                fn (int $tenantId) => SeasonRewards::forgetTenant($tenantId),
            );
        });

        static::restored(function (Meeting $meeting): void {
            GanttTimelineBounds::forget();
            $meeting->agendaItems()->get()->searchable();
            $meeting->institutions()->pluck('tenant_id')->filter()->unique()->each(
                fn (int $tenantId) => SeasonRewards::forgetTenant($tenantId),
            );
        });

        static::deleting(function (Meeting $meeting): void {
            // A soft delete has to stay reversible. Agenda items are not soft-deletable
            // and votes + agenda_item_notes CASCADE off them, so removing them here would
            // destroy the substance of the meeting — restore would return an empty shell.
            if (! $meeting->isForceDeleting()) {
                return;
            }

            // Iterated rather than mass-deleted: `agendaItems()->delete()` fires no model
            // events, so Scout never un-indexes the agenda items and they linger in the
            // search index pointing at rows that no longer exist.
            $meeting->agendaItems->each->delete();

            // institution_meeting.meeting_id restricts deletes and nothing else detaches
            // it, so without this permanent deletion fails for every meeting that has an
            // institution — which is essentially all of them.
            $meeting->institutions()->detach();
        });
    }

    /**
     * A meeting created by mistake moments ago is deleted outright instead of filling the trash.
     * Anything someone has put into it — agenda, files, documents, comments, a calendar entry — keeps it restorable.
     */
    public function isDiscardable(): bool
    {
        return $this->created_at->isAfter(now()->subDay()) === true
            && ! $this->agendaItems()->exists()
            && ! $this->fileableFiles()->exists()
            && ! $this->documents()->exists()
            && ! $this->comments()->exists()
            && ! $this->calendarEvent()->exists();
    }

    protected static function publicSearchMirror(): string
    {
        return PublicMeeting::class;
    }

    /**
     * Whether the meeting is announced in the public calendar at all.
     *
     * Appended rather than computed in the DTO because the dashboard's user section
     * serialises the relation straight through — see AtstovavimasDashboardController::atstovavimas().
     */
    protected function hasCalendarEvent(): Attribute
    {
        return Attribute::make(get: fn () => $this->calendarEvent !== null);
    }

    /**
     * A term anchored to this sitting moves with it. Same direction of truth as the calendar
     * announcement: the meeting owns the date, the thing pointing at it follows.
     */
    private function syncAnchoredCadences(): void
    {
        if (! $this->wasChanged('start_time')) {
            return;
        }

        SyncCadenceDatesFromAnchors::forMeeting($this);
    }

    /** The announcement follows the meeting’s timing and title wording. */
    private function syncCalendarEventTiming(): void
    {
        if (! $this->wasChanged(['start_time', 'end_time', 'type', 'meeting_kind'])) {
            return;
        }

        $event = $this->calendarEvent()->first();

        if ($event === null) {
            return;
        }

        if ($this->wasChanged(['type', 'meeting_kind'])) {
            foreach (['lt', 'en'] as $locale) {
                $event->setTranslation('title', $locale, AnnounceMeetingInCalendar::title($this, $this->announcingInstitution() ?? $this->institutions->first(), $locale));
            }
        }

        $event->date = $this->start_time;
        $event->end_date = $this->end_time;
        // Model events refresh calendar caches and the public search index.
        $event->save();
    }
}
