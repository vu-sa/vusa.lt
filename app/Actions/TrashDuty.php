<?php

namespace App\Actions;

use App\Models\Duty;
use App\Models\Institution;
use App\Support\Archive\RecordHistory;
use Illuminate\Support\Facades\DB;

class TrashDuty
{
    /** @return string|null why the duty stays, or null once it is in the trash */
    public function execute(Duty $duty): ?string
    {
        return DB::transaction(function () use ($duty): ?string {
            Institution::withTrashed()->whereKey($duty->institution_id)->lockForUpdate()->first();
            $duty->refreshForUpdate();

            $reason = RecordHistory::deleteBlockedReason($duty);

            if ($reason === null) {
                $duty->delete();
            }

            return $reason;
        }, 3);
    }
}
