<?php

namespace App\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property string $institution_id
 * @property string $meeting_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionMeeting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionMeeting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionMeeting query()
 *
 * @mixin \Eloquent
 */
final class InstitutionMeeting extends Pivot {}
