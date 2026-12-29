<?php

namespace App\Models;

use App\Actions\ResyncTaskAssigneesForCadence;
use App\Contracts\LockedByArchive;
use App\Models\Traits\LogsModelActivity;
use App\Support\Archive\ArchiveLock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * @property string $id
 * @property string $cadence_id
 * @property string $institution_id
 * @property Carbon $date
 * @property string|null $meeting_id
 */
#[Fillable(['cadence_id', 'institution_id', 'date', 'meeting_id'])]
class CadenceStart extends Model implements LockedByArchive
{
    use HasUlids, LogsModelActivity;

    #[\Override]
    protected static function booted(): void
    {
        static::saved(function (CadenceStart $start): void {
            if ($start->wasRecentlyCreated || $start->wasChanged(['date', 'cadence_id', 'institution_id', 'meeting_id'])) {
                ResyncTaskAssigneesForCadence::sourcesChanged([$start->institution_id, $start->getOriginal('institution_id')]);
            }
        });

        static::deleted(fn (CadenceStart $start) => ResyncTaskAssigneesForCadence::sourcesChanged([$start->institution_id]));
    }

    #[\Override]
    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return $this->defaultActivitylogOptions()->logExcept(['meeting_id']);
    }

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /** @return BelongsTo<Cadence, $this> */
    public function cadence(): BelongsTo
    {
        return $this->belongsTo(Cadence::class);
    }

    /** @return BelongsTo<Meeting, $this> */
    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function archiveParents(): iterable
    {
        return [ArchiveLock::parent($this, 'institution')];
    }
}
