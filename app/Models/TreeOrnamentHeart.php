<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
