<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $year
 * @property string $user_id
 * @property int $day
 * @property CarbonImmutable $opened_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 *
 * @method static \Database\Factories\AdventDoorFactory factory($count = null, $state = [])
 * @method static Builder<static>|AdventDoor newModelQuery()
 * @method static Builder<static>|AdventDoor newQuery()
 * @method static Builder<static>|AdventDoor query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['year', 'user_id', 'day', 'opened_at'])]
class AdventDoor extends Model
{
    use HasFactory, HasUlids;

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'day' => 'integer',
            'opened_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
