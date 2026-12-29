<?php

namespace App\Models;

use App\Actions\ResyncTaskAssigneesForCadence;
use App\Models\Traits\LogsModelActivity;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property string $id
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property-read string $label
 *
 * @method static Builder<static> containing(string $date)
 */
#[Appends(['label'])]
#[Unguarded]
class Cadence extends Model
{
    use HasFactory, HasUlids, LogsModelActivity;

    private ?string $sharedLabel = null;

    public ?string $sourceInstitutionId = null;

    public bool $projected = false;

    public bool $fromInstitutionStarts = false;

    public bool $startRecorded = false;

    public ?string $startMeetingId = null;

    /** @var list<string> */
    private array $secretaryUserIds = [];

    /** @var list<string> */
    private array $secretaryInstitutionIds = [];

    #[\Override]
    protected static function booted(): void
    {
        static::saved(function (Cadence $cadence): void {
            if ($cadence->wasRecentlyCreated || $cadence->wasChanged(['start_date', 'end_date'])) {
                ResyncTaskAssigneesForCadence::sharedWindowsChanged();
            }
        });

        static::deleting(function (Cadence $cadence): void {
            $assignments = $cadence->secretaryAssignments()->get(['user_id', 'institution_id']);
            $cadence->secretaryUserIds = $assignments->pluck('user_id')->all();
            $cadence->secretaryInstitutionIds = $assignments->pluck('institution_id')->all();
        });

        static::deleted(fn (Cadence $cadence) => ResyncTaskAssigneesForCadence::sharedWindowsChanged($cadence->secretaryUserIds, $cadence->secretaryInstitutionIds));
    }

    #[\Override]
    protected function casts(): array
    {
        return ['start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d'];
    }

    protected function label(): Attribute
    {
        return Attribute::make(get: fn (): string => $this->sharedLabel
            ?? implode('–', array_unique([$this->start_date->year, $this->end_date->year])));
    }

    public function withResolvedDates(Carbon $startDate, Carbon $end, ?string $source, bool $projected, ?CadenceStart $start, bool $fromStarts): self
    {
        $copy = clone $this;
        $copy->sharedLabel = $this->label;
        $copy->start_date = $startDate;
        $copy->end_date = $end;
        $copy->sourceInstitutionId = $source;
        $copy->projected = $projected;
        $copy->startRecorded = $start !== null;
        $copy->startMeetingId = $start?->meeting_id;
        $copy->fromInstitutionStarts = $fromStarts;

        return $copy;
    }

    #[\Override]
    public function save(array $options = []): bool
    {
        $this->ensureWritable();

        return parent::save($options);
    }

    #[\Override]
    public function saveOrIgnore(array $options = [], array|string|null $uniqueBy = null): bool
    {
        $this->ensureWritable();

        return parent::saveOrIgnore($options, $uniqueBy);
    }

    #[\Override]
    public function delete(): ?bool
    {
        $this->ensureWritable();

        return parent::delete();
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[\Override]
    protected function setKeysForSaveQuery($query): Builder
    {
        $this->ensureWritable();
        parent::setKeysForSaveQuery($query);

        return $query;
    }

    private function ensureWritable(): void
    {
        if ($this->sharedLabel !== null) {
            throw new LogicException('Resolved cadence windows are read-only.');
        }
    }

    /** @return HasMany<InstitutionSecretary, $this> */
    public function secretaryAssignments(): HasMany
    {
        return $this->hasMany(InstitutionSecretary::class);
    }

    /** @param Builder<Cadence> $query */
    public function scopeContaining(Builder $query, string $date): void
    {
        $query->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date);
    }

    public function contains(Carbon $date): bool
    {
        $day = $date->toDateString();

        return $this->start_date->toDateString() <= $day && $day <= $this->end_date->toDateString();
    }
}
