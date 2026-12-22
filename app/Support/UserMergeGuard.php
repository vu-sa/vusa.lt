<?php

namespace App\Support;

use App\Actions\Responsibilities\AuthorizeDutyAssignment;
use App\Models\Duty;
use App\Models\User;
use App\Services\UserSimilarityFinder;

/**
 * Which user records may be merged at all, whoever asks.
 *
 * Only super admins can rename people, so a matching name is the evidence that two
 * records are one person; super admins vouch for the match themselves.
 */
class UserMergeGuard
{
    /** The translated reason this pair cannot be merged, or null when it can. */
    public static function blockedReason(User $actor, User $kept, User $source): ?string
    {
        if ($actor->isSuperAdmin()) {
            return null;
        }

        if (! UserSimilarityFinder::namesMatch((string) $kept->name, (string) $source->name)) {
            return __('users.merge.name_mismatch', ['name' => $source->name]);
        }

        return null;
    }

    /** Everything that stops the merge itself: {@see blockedReason()} plus access it would hand over. */
    public static function refusalReason(User $actor, User $kept, User $source): ?string
    {
        $reason = self::blockedReason($actor, $kept, $source);

        // Moving a direct role along would grant access nobody reviewed.
        if ($reason === null && ($source->roles()->exists() || $source->permissions()->exists())) {
            return __('users.merge.direct_roles', ['name' => $source->name]);
        }

        if ($reason === null && self::hasUnassignableTerms($actor, $kept, $source)) {
            return __('users.merge.unassignable_duties', ['name' => $source->name]);
        }

        return $reason;
    }

    private static function hasUnassignableTerms(User $actor, User $kept, User $source): bool
    {
        if ($actor->isSuperAdmin()) {
            return false;
        }

        $dutyIds = $source->dutiables()->whereNull('via_dutiable_id')->notEnded()->select('duty_id');

        return Duty::withTrashed()->whereIn('id', $dutyIds)->get()
            ->contains(fn (Duty $duty): bool => ! AuthorizeDutyAssignment::allows($actor, $duty, $kept->id));
    }
}
