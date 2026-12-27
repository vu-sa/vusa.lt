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
