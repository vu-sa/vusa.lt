<?php

namespace App\Models;

use App\Support\AdventCalendar;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A door of the advent calendar someone has opened; what is behind it lives in {@see AdventCalendar}. */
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
