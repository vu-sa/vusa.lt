<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable $opened_at
 *
 * @method static Builder<static> query()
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
