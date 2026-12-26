<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $date
 * @property string $list
 * @property string $view
 * @property int $opens
 *
 * @method static \Database\Factories\DailyListMetricFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyListMetric newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyListMetric newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|DailyListMetric query()
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'date',
    'list',
    'view',
    'opens',
])]
#[WithoutTimestamps]
class DailyListMetric extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'opens' => 'integer',
        ];
    }
}
