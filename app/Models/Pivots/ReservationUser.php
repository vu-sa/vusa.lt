<?php

namespace App\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property string $reservation_id
 * @property string $user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationUser newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationUser newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ReservationUser query()
 *
 * @mixin \Eloquent
 */
final class ReservationUser extends Pivot {}
