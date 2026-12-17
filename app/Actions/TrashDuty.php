<?php

namespace App\Actions;

use App\Models\Duty;
use App\Models\Institution;
use App\Models\User;
use App\Support\MorphMap;
use Illuminate\Support\Facades\DB;

class TrashDuty
{
    /**
     * A trashed duty's terms can no longer be ended, and its ex officio seats would keep granting access.
     *
     * @return bool whether the duty was trashed
     */
    public function execute(Duty $duty): bool
    {
        return DB::transaction(function () use ($duty): bool {
            Institution::withTrashed()->whereKey($duty->institution_id)->lockForUpdate()->first();
            $duty->refreshForUpdate();

            // Terms of deleted people are invisible to the admin, so they must not block.
            $hasMembers = $duty->dutiables()->notEnded()
                ->where('dutiable_type', MorphMap::alias(User::class))
                ->whereIn('dutiable_id', User::query()->select('id'))
                ->exists();

            if ($hasMembers) {
                return false;
            }

            $duty->delete();

            return true;
        }, 3);
    }
}
