<?php

namespace App\Models\Pivots;

use App\Actions\Dutiables\ReconcileExOfficioSeats;
use App\Actions\Responsibilities\AuthorizeDutyAssignment;
use App\Casts\StudyLanguages;
use App\Contracts\LockedByArchive;
use App\Enums\DegreeEnum;
use App\Enums\StudyLanguage;
use App\Events\DutiableChanged;
use App\Models\Activity;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\StudyProgram;
use App\Models\Tenant;
use App\Models\Traits\HasImageSlots;
use App\Models\Traits\HasTranslations;
use App\Models\Traits\LogsModelActivity;
use App\Models\User;
use App\Services\ContactSearchIndexSynchronizer;
use App\Services\Duties\DutyAssignmentService;
use App\Support\Dutiables\DutyAssignmentActor;
use App\Support\MorphMap;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

/**
 * @property string $id
 * @property string|null $via_dutiable_id
 * @property string $duty_id
 * @property int|null $tenant_id
 * @property string $dutiable_id
 * @property string $dutiable_type
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property array|string|null $study_program_note
 * @property string|null $additional_email
 * @property string|null $additional_photo
 * @property string|null $additional_photo_focal_point
 * @property array|string|null $description
 * @property bool $use_original_duty_name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property bool $ended_by_institution_deactivation
 * @property string $assignment_origin
 * @property \Illuminate\Support\Collection|null $languages
 * @property \Illuminate\Support\Collection<int, DegreeEnum>|null $study_degrees
 * @property-read Collection<int, Activity> $activitiesAsSubject
 * @property-read Collection<int, Dutiable> $derivedDutiables
 * @property-read Model|null $dutiable
 * @property-read Duty|null $duty
 * @property-read array $translatable_columns_from
 * @property int|null $photo_media_id
 * @property int|null $curator_lead_photo_media_id
 * @property-read Media|null $photoMedia
 * @property-read Media|null $curatorLeadPhotoMedia
 * @property-write list<string>|null $study_program_ids
 * @property-read Collection<int, StudyProgram> $studyPrograms
 * @property-read Tenant|null $tenant
 * @property-read Collection<int, Tenant> $tenants
 * @property-read mixed $translations
 * @property-read User|null $user
 * @property-read Dutiable|null $viaDutiable
 * @property-read int|null $tenants_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable activeOn(?string $date = null)
 * @method static \Database\Factories\Pivots\DutiableFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable notEnded()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable overlapping(string $start, ?string $end)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable whereJsonContainsLocale(string $column, string $locale, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable whereJsonContainsLocales(string $column, array $locales, ?mixed $value, string $operand = '=')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable whereLocale(string $column, string $locale)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable whereLocales(string $column, array $locales)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Dutiable whereTranslationLike(array|string $columns, string $search, ?array $locales = null)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'dutiables')]
#[Fillable([
    'id',
    'duty_id',
    'dutiable_id',
    'dutiable_type',
    'tenant_id',
    'via_dutiable_id',
    'assignment_origin',
    'start_date',
    'end_date',
    'study_program_ids',
    'study_degrees',
    'study_program_note',
    'languages',
    'additional_email',
    'additional_photo',
    'additional_photo_focal_point',
    'description',
    'use_original_duty_name',
])]
#[Hidden(['ended_by_institution_deactivation', 'photo_media_id', 'curator_lead_photo_media_id', 'photoMedia', 'curatorLeadPhotoMedia'])]
class Dutiable extends MorphPivot implements LockedByArchive
{
    use HasFactory, HasImageSlots, HasRelationships, HasTranslations, HasUlids, LogsModelActivity;

    /** Joining and leaving are logged as relation changes on the duty and the member. */
    protected static array $recordEvents = ['updated'];

    /** An allowlist, so contact details never reach the duty's history. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['duty_id', 'tenant_id', 'start_date', 'end_date'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /** @var list<string>|null */
    private ?array $pendingStudyProgramIds = null;

    #[\Override]
    protected $attributes = ['ended_by_institution_deactivation' => false];

    #[\Override]
    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $duty = Duty::withTrashed()->find($this->duty_id);
            $institution = $duty === null ? null : app(DutyAssignmentService::class)->lockDuty($duty)->get($duty->institution_id);
            $stored = $this->exists ? self::query()->lockForUpdate()->find($this->id) : null;

            $this->authorizeActingUser($duty, $stored);
            $this->keepInstitutionDeactivationEndDate($stored);
            $this->refuseCurrentAssignmentInClosedInstitution($duty, $institution);

            // New rows can lack the attribute before the non-null database default applies.
            if (! $this->exists && $this->getAttribute('assignment_origin') === null) {
                $this->assignment_origin = $this->via_dutiable_id === null ? 'manual' : 'ex_officio';
            }

            return parent::save($options);
        });
    }

    private function authorizeActingUser(?Duty $duty, ?self $stored): void
    {
        $resumes = $stored?->end_date?->lt(today())
            && ($this->end_date === null || $this->end_date->gte(today()));
        if ((! $this->exists || $this->isDirty(['duty_id', 'dutiable_id', 'dutiable_type']) || $resumes)
            && $duty !== null && $this->dutiable_type === MorphMap::alias(User::class)
            && ($actor = DutyAssignmentActor::current()) !== null) {
            AuthorizeDutyAssignment::execute($actor, $duty, (string) $this->dutiable_id);
        }
    }

    private function keepInstitutionDeactivationEndDate(?self $stored): void
    {
        if ($stored?->ended_by_institution_deactivation) {
            if (! $this->isDirty('end_date')) {
                $this->end_date = $stored->end_date;
            }
            $this->ended_by_institution_deactivation = true;
        }
    }

    private function refuseCurrentAssignmentInClosedInstitution(?Duty $duty, ?Institution $institution): void
    {
        if (! $this->exists || $this->isDirty(['start_date', 'end_date', 'duty_id'])) {
            $current = $this->end_date === null || $this->end_date->gte(today());
            if ($current && ($this->ended_by_institution_deactivation || $duty?->archived_at !== null || $institution?->isArchived())) {
                throw ValidationException::withMessages([
                    'end_date' => __('forms.helpers.institution_assignment_closed'),
                ]);
            }
        }
    }

    #[\Override]
    protected $dispatchesEvents = [
        'saved' => DutiableChanged::class,
        'deleted' => DutiableChanged::class,
    ];

    #[\Override]
    protected function casts(): array
    {
        return [
            'study_degrees' => AsEnumCollection::of(DegreeEnum::class),
            'languages' => StudyLanguages::class,
            'photo_media_id' => 'integer',
            'curator_lead_photo_media_id' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'use_original_duty_name' => 'boolean',
            'ended_by_institution_deactivation' => 'boolean',
        ];
    }

    public $translatable = ['description', 'study_program_note'];

    /**
     * `description` is Tiptap `full` preset HTML. It takes precedence over the
     * duty's own description in the public contacts popover
     * (ContactWithPhoto.vue `dutyDescription()`), so it reaches anonymous
     * visitors while any admin who may edit a duty assignment can write it.
     */
    protected function sanitizedHtmlTranslations(): array
    {
        return ['description'];
    }

    /** @return BelongsTo<Media, $this> */
    public function photoMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function curatorLeadPhotoMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'curator_lead_photo_media_id');
    }

    protected function mediaForImageSlot(string $collection): ?Media
    {
        return match ($collection) {
            'photo' => $this->referencedImage('photoMedia', $this->photo_media_id),
            'curator_lead_photo' => $this->referencedImage('curatorLeadPhotoMedia', $this->curator_lead_photo_media_id),
            default => null,
        };
    }

    public function imageCacheColumns(): array
    {
        return ['photo' => ['url' => 'additional_photo', 'focal' => 'additional_photo_focal_point', 'conversion' => 'thumb']];
    }

    /**
     * Not touch(): saving a dutiable fires DutiableChanged, which resets permission caches and
     * re-runs the ex-officio sync for what is only a photo.
     */
    public function afterImageMediaChanged(string $collection): void
    {
        $this->loadMissing(['duty', 'user']);
        if ($this->duty !== null) {
            app(ContactSearchIndexSynchronizer::class)->assignmentChanged($this->duty, $this->user);
        }
    }

    #[\Override]
    protected static function booted(): void
    {
        static::saving(function (Dutiable $row): void {
            if ($row->exists && $row->writePendingStudyPrograms() && $row->usesTimestamps()) {
                $row->updateTimestamps();
            }
        });
        static::created(function (Dutiable $row): void {
            $row->writePendingStudyPrograms();
        });

        static::saved(function (Dutiable $row): void {
            if ($row->via_dutiable_id === null && $row->dutiable_type === MorphMap::alias(User::class)
                && ! $row->ended_by_institution_deactivation && ! ReconcileExOfficioSeats::isPaused()
                && $row->duty()->whereHas('exOfficioTargetDuties')->exists()) {
                ReconcileExOfficioSeats::forSource($row);
            }
        });

        /** Delete derived seats before nullOnDelete clears their source and leaves permission-granting orphans. */
        static::deleting(function (Dutiable $dutiable): void {
            // Derived rows are leaves — they never grant further ex-officio seats.
            if (! is_null($dutiable->via_dutiable_id)) {
                return;
            }

            $seats = $dutiable->derivedDutiables()->get();
            if ($seats->isEmpty()) {
                return;
            }

            app(DutyAssignmentService::class)->auditMemberships(
                Duty::withTrashed()->whereKey($seats->pluck('duty_id')->unique()->all())->get(),
                collect([$dutiable->user])->filter(),
                fn () => $seats->each->delete(),
            );
        });
    }

    /**
     * User-only by decision: the morph is a leftover from the removed Contact model, so do not
     * add a second holder type. Alumni and login-less contacts stay User rows; the planned
     * simplification is a plain `user_id` foreign key.
     *
     * @return MorphTo<Model, $this>
     */
    public function dutiable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Duty, $this>
     */
    public function duty(): BelongsTo
    {
        return $this->belongsTo(Duty::class);
    }

    /** @return BelongsToMany<StudyProgram, $this> */
    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(StudyProgram::class, 'dutiable_study_program', 'dutiable_id', 'study_program_id', 'id', 'id')
            ->withTrashed()->withPivot('position')->orderByPivot('position')->orderBy('study_programs.id');
    }

    /** @return Attribute<never, list<string>|null> */
    protected function studyProgramIds(): Attribute
    {
        return Attribute::make(set: function (?array $ids) {
            $this->pendingStudyProgramIds = $ids ?? [];

            return [];
        });
    }

    /** @param list<string> $ids */
    public function setStudyPrograms(array $ids): bool
    {
        if (! $this->exists) {
            $this->pendingStudyProgramIds = $ids;

            return false;
        }

        $ordered = [];
        foreach (array_values(array_unique($ids)) as $position => $id) {
            $ordered[$id] = ['position' => $position];
        }

        $changes = $this->studyPrograms()->syncOrFail($ordered);
        $this->unsetRelation('studyPrograms');

        return $changes['attached'] !== [] || $changes['detached'] !== [] || $changes['updated'] !== [];
    }

    private function writePendingStudyPrograms(): bool
    {
        if ($this->pendingStudyProgramIds === null) {
            return false;
        }

        $changed = $this->setStudyPrograms($this->pendingStudyProgramIds);
        $this->pendingStudyProgramIds = null;

        return $changed;
    }

    /** @return list<string> */
    public function studyDegreeValues(): array
    {
        return $this->study_degrees?->map(fn (DegreeEnum $degree): string => $degree->value)->all() ?? [];
    }

    /** @return list<string>|null */
    public function assignedLanguages(): ?array
    {
        if ($this->languages !== null) {
            return $this->languages->pluck('value')->all();
        }

        $languages = $this->studyPrograms
            ->reject(fn (StudyProgram $program): bool => $program->trashed())
            ->flatMap(fn (StudyProgram $program) => $program->languages?->all() ?? [])
            ->pipe(fn ($taught) => array_filter(StudyLanguage::mentoring(), fn (StudyLanguage $language): bool => $taught->contains($language)));

        return $languages === [] ? null : array_column($languages, 'value');
    }

    /** @return list<string> */
    public function effectiveLanguages(): array
    {
        return $this->assignedLanguages() ?? [StudyLanguage::Lithuanian->value];
    }

    /**
     * Only a User-typed row may resolve a user: without the guard, any model
     * whose id collides with `dutiable_id` would leak through the relation the
     * moment a second morph type exists on this pivot.
     *
     * Eager loading instantiates the relation on an attribute-less model, where
     * there is no morph type to check — the guard then stays off and eager
     * batches keep matching by key alone, exactly as before.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        $relation = $this->belongsTo(User::class, 'dutiable_id');

        // getAttribute() over ->dutiable_type: eager loading instantiates the relation
        // on an attribute-less model, where the morph type genuinely is null.
        $dutiableType = $this->getAttribute('dutiable_type');

        if ($dutiableType !== null && $dutiableType !== MorphMap::alias(User::class)) {
            $relation->whereRaw('1 = 0');
        }

        return $relation;
    }

    /**
     * The tenant a cross-tenant representative was assigned for.
     * Null = a regular member belonging to the duty's own tenant.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Terms that have not ended, including ones yet to start: seats, quotas and permissions,
     * like User::current_or_upcoming_duties(). Use {@see scopeActiveOn()} for who holds a seat on a date.
     */
    public function scopeNotEnded($query)
    {
        return $query->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', now()->toDateString()));
    }

    /** Matches DutiablePeriods::overlap() returning a positive number of days. */
    #[Scope]
    protected function overlapping($query, string $start, ?string $end)
    {
        if ($end !== null && $end < $start) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere(fn ($q) => $q
                ->whereDate('end_date', '>=', DB::raw('date(start_date)'))->whereDate('end_date', '>=', $start)))
            ->when($end !== null, fn ($q) => $q->whereDate('start_date', '<=', $end));
    }

    /**
     * Rows genuinely in force on the given date. Unlike {@see scopeNotEnded()} this also
     * requires the term to have begun, which is what point-in-time questions
     * (who held this seat in March?) need.
     */
    public function scopeActiveOn($query, ?string $date = null)
    {
        $date ??= now()->toDateString();

        return $query->whereDate('start_date', '<=', $date)
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $date));
    }

    /** @return BelongsTo<Dutiable, $this> */
    public function viaDutiable(): BelongsTo
    {
        return $this->belongsTo(Dutiable::class, 'via_dutiable_id');
    }

    /** @return HasMany<Dutiable, $this> */
    public function derivedDutiables(): HasMany
    {
        return $this->hasMany(Dutiable::class, 'via_dutiable_id');
    }

    public function tenants(): HasManyDeep
    {
        return $this->hasManyDeepFromRelations($this->duty(), (new Duty)->tenants());
    }

    public function archiveParents(): iterable
    {
        return [$this->loadMissing(['duty' => fn ($query) => $query->withTrashed()])->duty];
    }
}
