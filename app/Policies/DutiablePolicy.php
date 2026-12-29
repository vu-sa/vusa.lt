<?php

namespace App\Policies;

use App\Enums\CRUDEnum;
use App\Models\Duty;
use App\Models\Pivots\Dutiable;
use App\Models\User;
use App\Support\Archive\ArchiveLock;

class DutiablePolicy extends ModelPolicy
{
    public function updateOwnPhotos(User $actor, Dutiable $term): bool
    {
        return $term->dutiable_type === $actor->getMorphClass()
            && $term->dutiable_id === $actor->id
            && ($term->end_date === null || $term->end_date->gte(today()))
            && ! $term->ended_by_institution_deactivation
            && $term->loadMissing('duty.institution')->duty?->institution !== null
            && ! ArchiveLock::blocks($term);
    }

    public function manageDutiable(User $user, Dutiable $dutiable): bool
    {
        $duty = $dutiable->duty;
        if ($duty === null) {
            return false;
        }

        $policy = app(DutyPolicy::class);
        if ($policy->update($user, $duty)) {
            return true;
        }

        return $dutiable->tenant_id !== null
            && $policy->sharedAssignableTenantIds($user, $duty)->contains($dutiable->tenant_id)
            && $dutiable->user?->current_or_upcoming_tenants()->where('tenants.id', $dutiable->tenant_id)->exists();
    }

    /**
     * Whether the user may decide which padalinys quota a seat on this duty counts toward.
     * Checked against the duty, not a seat, so it also answers before the seat exists.
     */
    public function assignQuota(User $user, Duty $duty): bool
    {
        return $this->commonChecker($user, $duty, CRUDEnum::UPDATE->label(), $this->pluralModelName);
    }
}
