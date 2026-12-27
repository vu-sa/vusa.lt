<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Contracts\LockedByArchive;
use App\Services\SeasonRewards;
use App\Support\Archive\ArchiveLock;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Scout\Searchable;

/**
 * @property string $id
 * @property int|null $tenant_id
 * @property string $institution_id
 * @property string $user_id
 * @property \Illuminate\Support\Carbon $start_date
 * @property \Illuminate\Support\Carbon $end_date
 * @property string|null $note
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Institution|null $institution
 * @property-read Tenant|null $tenant
 * @property-read User|null $user
 *
 * @method static \Database\Factories\InstitutionCheckInFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionCheckIn newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionCheckIn newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|InstitutionCheckIn query()
 *
 * @mixin \Eloquent
 */
#[Unguarded]
class InstitutionCheckIn extends Model implements LockedByArchive
{
    use HasFactory, HasUlids, Searchable;

    #[\Override]
    protected static function booted(): void
    {
        $forget = static function (InstitutionCheckIn $checkIn): void {
            SeasonRewards::forgetTenant($checkIn->tenant_id ?? $checkIn->institution()->value('tenant_id'));
        };

        static::saved($forget);
        static::deleted($forget);
    }

    #[\Override]
    protected function casts(): array
    {
        return [
            'start_date' => DateOnly::class,
            'end_date' => DateOnly::class,
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Check if this check-in is currently active (within date range)
     */
    public function isActive(): bool
    {
        $now = Carbon::today();

        return $this->start_date <= $now && $this->end_date >= $now;
    }

    /**
     * Check if this check-in has expired
     */
    public function isExpired(): bool
    {
        return $this->end_date < Carbon::today();
    }

    public function toSearchableArray(): array
    {
        return [
            'institution_id' => $this->institution_id,
            'user_id' => $this->user_id,
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
        ];
    }

    public function archiveParents(): iterable
    {
        return [ArchiveLock::parent($this, 'institution')];
    }
}
