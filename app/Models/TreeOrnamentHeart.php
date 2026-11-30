<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $tree_ornament_id
 * @property string $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TreeOrnament $treeOrnament
 * @property-read User $user
 *
 * @method static \Database\Factories\TreeOrnamentHeartFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TreeOrnamentHeart newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TreeOrnamentHeart newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TreeOrnamentHeart query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['tree_ornament_id', 'user_id'])]
class TreeOrnamentHeart extends Model
{
    use HasFactory, HasUlids;

    /** @return BelongsTo<TreeOrnament, $this> */
    public function treeOrnament(): BelongsTo
    {
        return $this->belongsTo(TreeOrnament::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
