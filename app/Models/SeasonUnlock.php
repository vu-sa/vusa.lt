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
 * A reward tier someone earned for the season: kept once earned, even if an institution turns red
 * later. A padalinys unlock remembers which padalinys earned it.
 *
 * @property string $id
 * @property int $year
 * @property string $user_id
 * @property string $tier
 * @property int|null $tenant_id
 * @property CarbonImmutable $unlocked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Tenant|null $tenant
 * @property-read User $user
 *
 * @method static \Database\Factories\SeasonUnlockFactory factory($count = null, $state = [])
 * @method static Builder<static>|SeasonUnlock newModelQuery()
 * @method static Builder<static>|SeasonUnlock newQuery()
 * @method static Builder<static>|SeasonUnlock query()
 *
 * @mixin \Eloquent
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
