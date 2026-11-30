<?php

namespace App\Models;

use App\Services\TreeOrnamentPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $year
 * @property string $user_id
 * @property string $kind
 * @property string|null $color
 * @property string|null $second_color
 * @property string $finish
 * @property string $cord
 * @property string $border
 * @property int $string_length
 * @property numeric $x
 * @property numeric $y
 * @property string|null $greeting
 * @property CarbonImmutable|null $greeting_hidden_at
 * @property CarbonImmutable $hung_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, TreeOrnamentHeart> $hearts
 * @property-read User $user
 *
 * @method static \Database\Factories\TreeOrnamentFactory factory($count = null, $state = [])
 * @method static Builder<static>|TreeOrnament newModelQuery()
 * @method static Builder<static>|TreeOrnament newQuery()
 * @method static Builder<static>|TreeOrnament query()
 *
 * @mixin \Eloquent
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
