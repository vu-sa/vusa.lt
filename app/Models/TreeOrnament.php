<?php

namespace App\Models;

use App\Services\TreeOrnamentPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable $hung_at
 * @property CarbonImmutable|null $greeting_hidden_at
 *
 * @method static Builder<static> query()
 */
#[Fillable(['year', 'user_id', 'kind', 'color', 'second_color', 'finish', 'cord', 'border', 'string_length', 'x', 'y', 'greeting', 'greeting_hidden_at', 'hung_at'])]
class TreeOrnament extends Model
{
    use HasFactory, HasUlids;

    public const int MIN_STRING_LENGTH = 24;

    public const int MAX_STRING_LENGTH = 74;

    #[\Override]
    protected static function booted(): void
    {
        static::deleted(function (TreeOrnament $ornament): void {
            $year = $ornament->year;
            $ornament->getConnection()->afterCommit(fn () => TreeOrnamentPresenter::forgetBadges($year));
        });
    }

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'string_length' => 'integer',
            'x' => 'decimal:5',
            'y' => 'decimal:5',
            'hung_at' => 'immutable_datetime',
            'greeting_hidden_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return HasMany<TreeOrnamentHeart, $this> */
    public function hearts(): HasMany
    {
        return $this->hasMany(TreeOrnamentHeart::class);
    }
}
