<?php

namespace App\Actions\Institutions;

use App\Models\Institution;
use App\Support\Archive\RecordHistory;
use Illuminate\Support\Facades\DB;

class TrashInstitution
{
    /**
     * Its duties go along: without a live institution they belong to no padalinys.
     *
     * @return string|null why the institution stays, or null once it is in the trash
     */
    public static function execute(Institution $institution): ?string
    {
        return DB::transaction(function () use ($institution): ?string {
            $institution->refreshForUpdate();

            $reason = RecordHistory::deleteBlockedReason($institution);

            if ($reason === null) {
                $institution->duties()->get()->each->delete();
                $institution->delete();
            }

            return $reason;
        }, 3);
    }
}
