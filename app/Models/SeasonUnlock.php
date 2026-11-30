<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reward tier someone earned for the season: kept once earned, even if an institution turns red
 * later. A padalinys unlock remembers which padalinys earned it.
 *
 * @method static Builder<static> query()
 */
#[Fillable(['year', 'user_id', 'tier', 'tenant_id', 'unlocked_at'])]
class SeasonUnlock extends Model
{
    use HasFactory, HasUlids;

    public const string PERSONAL = 'personal';

    public const string PADALINYS = 'padalinys';

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'unlocked_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
