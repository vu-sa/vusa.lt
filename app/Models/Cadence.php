<?php

namespace App\Models;

use App\Actions\Cadences\CarrySecretariesIntoOverride;
use App\Actions\Cadences\SyncCadenceDatesFromAnchors;
use App\Actions\ForgetUserAccess;
use App\Actions\ResyncTaskAssigneesForCadence;
use App\Contracts\LockedByArchive;
use App\Models\Traits\LogsModelActivity;
use App\Services\Meetings\GanttTimelineBounds;
use App\Support\Archive\ArchiveLock;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A term boundary. `institution_id` NULL is the global ladder every institution
 * inherits; a row with an institution overrides it for that body only (VU SA
 * Parlamentas starts in May, everyone else on 1 July).
 *
 * @property string $id
 * @property string|null $institution_id
 * @property string|null $start_meeting_id
 * @property string|null $end_meeting_id
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Activity> $activitiesAsSubject
 * @property-read Meeting|null $endMeeting
 * @property-read Institution|null $institution
 * @property-read mixed $label
 * @property-read \Illuminate\Database\Eloquent\Collection<int, InstitutionSecretary> $secretaryAssignments
 * @property-read Meeting|null $startMeeting
 *
 * @method static Builder<static>|Cadence containing(string $date)
 * @method static \Database\Factories\CadenceFactory factory($count = null, $state = [])
 * @method static Builder<static>|Cadence forInstitution(?string $institutionId)
 * @method static Builder<static>|Cadence globalLadder()
 * @method static Builder<static>|Cadence newModelQuery()
 * @method static Builder<static>|Cadence newQuery()
 * @method static Builder<static>|Cadence query()
 *
 * @mixin \Eloquent
 */
#[Appends(['label'])]
#[Unguarded]
class Cadence extends Model implements LockedByArchive
{
    use HasFactory, HasUlids, LogsModelActivity;

    /** An anchor names a meeting the reader of this history may not see; the dates it sets are logged. */
    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()->logExcept(['start_meeting_id', 'end_meeting_id']);
    }

    /**
     * The institutions this term can re-staff, read while it still stands.
     *
     * `institution_secretaries.cadence_id` cascades in the database, so by `deleted`
     * the roster is gone and there is nothing left to ask.
     *
     * @var Collection<int, Institution>|null
     */
    public ?Collection $affectedInstitutions = null;

    /** @var list<string> */
    private array $secretaryUserIds = [];

    /**
     * Moving or dropping a term moves meetings in and out of it, and with them the tasks
     * its secretaries carry — task assignment is stored, not derived, so nothing else
     * re-staffs them. On the model rather than in CadenceController because dates also move
     * from the meeting side, through {@see SyncCadenceDatesFromAnchors}.
     */
    #[\Override]
    protected static function booted(): void
    {
        // An institution's first override retires the shared ladder for it, so every staffed
        // term of that institution can change hands, not only the new one's window.
        static::created(function (Cadence $cadence): void {
            GanttTimelineBounds::forget();

            if ($cadence->institution === null) {
                return;
            }

            CarrySecretariesIntoOverride::execute($cadence);
            ResyncTaskAssigneesForCadence::forInstitution($cadence->institution);
        });

        static::updated(function (Cadence $cadence): void {
            if (! $cadence->wasChanged(['start_date', 'end_date'])) {
                return;
            }

            GanttTimelineBounds::forget();
            ForgetUserAccess::execute($cadence->secretaryAssignments()->pluck('user_id'));

            $previousStart = Carbon::parse($cadence->getOriginal('start_date'));
            $previousEnd = Carbon::parse($cadence->getOriginal('end_date'));

            ResyncTaskAssigneesForCadence::forTerm(
                $cadence,
                ResyncTaskAssigneesForCadence::institutionsAffectedBy($cadence),
                $previousStart->min($cadence->start_date),
                $previousEnd->max($cadence->end_date),
            );
        });

        static::deleting(function (Cadence $cadence): void {
            // The database removes the secretary rows with the cadence.
            $cadence->secretaryUserIds = $cadence->secretaryAssignments()->pluck('user_id')->all();
            $cadence->affectedInstitutions = ResyncTaskAssigneesForCadence::institutionsAffectedBy($cadence);
        });

        static::deleted(function (Cadence $cadence): void {
            GanttTimelineBounds::forget();
            ForgetUserAccess::execute($cadence->secretaryUserIds);
            ResyncTaskAssigneesForCadence::forTerm(
                $cadence,
                $cadence->affectedInstitutions ?? collect(),
                $cadence->start_date,
                $cadence->end_date,
            );

            // Dropping the last override hands the institution back to the shared ladder.
            $institution = $cadence->institution;

            if ($institution !== null && ! $institution->cadences()->exists()) {
                ResyncTaskAssigneesForCadence::forInstitution($institution);
            }
        });
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
        ];
    }

    /**
     * Derived, never stored: a term is identified by the years it spans, and a
     * hand-typed name only ever drifted from the dates beside it.
     */
    protected function label(): Attribute
    {
        return Attribute::make(get: fn () => implode('–', array_unique([$this->start_date->year, $this->end_date->year])));
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return HasMany<InstitutionSecretary, $this>
     */
    public function secretaryAssignments(): HasMany
    {
        return $this->hasMany(InstitutionSecretary::class);
    }

    /**
     * The sitting a term opens at, when it has one. `withTrashed()` so a soft-deleted meeting
     * still names the boundary it set rather than leaving the row looking hand-typed.
     *
     * @return BelongsTo<Meeting, $this>
     */
    public function startMeeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class, 'start_meeting_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Meeting, $this>
     */
    public function endMeeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class, 'end_meeting_id')->withTrashed();
    }

    /**
     * @param  Builder<Cadence>  $query
     */
    public function scopeGlobalLadder(Builder $query): void
    {
        $query->whereNull('institution_id');
    }

    /**
     * @param  Builder<Cadence>  $query
     */
    public function scopeForInstitution(Builder $query, ?string $institutionId): void
    {
        $institutionId === null
            ? $query->whereNull('institution_id')
            : $query->where('institution_id', $institutionId);
    }

    /**
     * @param  Builder<Cadence>  $query
     */
    public function scopeContaining(Builder $query, string $date): void
    {
        $query->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date);
    }

    /** Older cadences end on the day of the meeting that opens the next one; sharing that day is not an overlap. */
    public function overlaps(Cadence $other): bool
    {
        [$earlier, $later] = $this->start_date->lte($other->start_date) ? [$this, $other] : [$other, $this];
        $meetAtOneMeeting = $earlier->end_date->isSameDay($later->start_date)
            && $later->start_meeting_id !== null
            && $later->start_meeting_id === $earlier->end_meeting_id;

        return $later->start_date->lte($earlier->end_date) && ! $meetAtOneMeeting;
    }

    public function contains(Carbon $date): bool
    {
        $day = $date->toDateString();

        return $this->start_date->toDateString() <= $day && $day <= $this->end_date->toDateString();
    }

    public function archiveParents(): iterable
    {
        return $this->institution_id === null ? [] : [ArchiveLock::parent($this, 'institution')];
    }
}
