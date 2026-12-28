<?php

namespace App\Models\Pivots;

use App\Contracts\LockedByArchive;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * A successor carried on the predecessor's work from `effective_on` (its first day). Unlike
 * `InstitutionLink`, it grants no access.
 *
 * @property int $id
 * @property string $predecessor_id
 * @property string $successor_id
 * @property Carbon $effective_on
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Institution|null $predecessor
 * @property-read Institution|null $successor
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionSuccession newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionSuccession newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionSuccession query()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'institution_successions')]
class InstitutionSuccession extends Pivot implements LockedByArchive
{
    #[\Override]
    public $incrementing = true;

    #[\Override]
    protected function casts(): array
    {
        return [
            'effective_on' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<Institution, $this> */
    public function predecessor(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'predecessor_id');
    }

    /** @return BelongsTo<Institution, $this> */
    public function successor(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'successor_id');
    }

    public function archiveParents(): iterable
    {
        return [$this->loadMissing(['predecessor', 'successor'])->predecessor, $this->successor];
    }
}
