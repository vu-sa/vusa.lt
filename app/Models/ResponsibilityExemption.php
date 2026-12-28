<?php

namespace App\Models;

use App\Actions\ProjectDutyResponsibilities;
use App\Contracts\LockedByArchive;
use App\Services\ResponsibilityResolver;
use Database\Factories\ResponsibilityExemptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $duty_id
 * @property string $role_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Duty $duty
 * @property-read Role $role
 *
 * @method static ResponsibilityExemptionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResponsibilityExemption newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResponsibilityExemption newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ResponsibilityExemption query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['duty_id', 'role_id'])]
class ResponsibilityExemption extends Model implements LockedByArchive
{
    /** @use HasFactory<ResponsibilityExemptionFactory> */
    use HasFactory;

    use HasUlids;

    #[\Override]
    protected static function booted(): void
    {
        static::created(fn (self $exemption) => $exemption->applyChange(true));
        static::deleted(fn (self $exemption) => $exemption->applyChange(false));
    }

    /** @return BelongsTo<Duty, $this> */
    public function duty(): BelongsTo
    {
        return $this->belongsTo(Duty::class)->withTrashed();
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function archiveParents(): iterable
    {
        return [$this->duty];
    }

    private function applyChange(bool $attached): void
    {
        $entry = ['id' => $this->id, 'label' => $this->duty()->firstOrFail()->getTranslations('name')];

        activity()
            ->performedOn($this->role()->firstOrFail())
            ->causedBy(auth()->user())
            ->event('relation_updated')
            ->withProperties([
                'relation' => 'exemptions',
                'attached' => $attached ? [$entry] : [],
                'detached' => $attached ? [] : [$entry],
            ])
            ->log('relation_updated');

        app(ResponsibilityResolver::class)->flush();
        ProjectDutyResponsibilities::forDuties([$this->duty_id]);
    }
}
