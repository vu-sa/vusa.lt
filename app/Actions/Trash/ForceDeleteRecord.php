<?php

namespace App\Actions\Trash;

use App\Contracts\GuardsForceDelete;
use App\Models\SurveyTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ForceDeleteRecord
{
    /**
     * Permanently delete a trashed record. The caller authorizes it and checks that it is trashed.
     *
     * @return string|null why it was refused, or null once it is gone
     */
    public static function execute(Model $record): ?string
    {
        if ($record instanceof GuardsForceDelete && ($reason = $record->forceDeleteBlockedReason()) !== null) {
            return $reason;
        }

        try {
            DB::transaction(function () use ($record): void {
                // After the blocker check, so a refused delete never strips a user of their duties and
                // tenants. Row by row: a raw pivot delete skips DutiableChanged and the ex-officio cascade.
                if ($record instanceof User) {
                    $record->dutiables()->get()->each->delete();
                }

                // Published template versions guard against single-row deletion; clear them before removing an unused trashed template.
                if ($record instanceof SurveyTemplate) {
                    $record->versions()->delete();
                }

                $record->forceDelete();
            });
        } catch (QueryException $exception) {
            report($exception);

            return __('trash.blocked.has_related_records');
        }

        return null;
    }
}
