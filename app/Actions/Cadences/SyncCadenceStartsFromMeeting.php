<?php

namespace App\Actions\Cadences;

use App\Models\CadenceStart;
use App\Models\Institution;
use App\Models\Meeting;
use Illuminate\Support\Facades\DB;

final class SyncCadenceStartsFromMeeting
{
    public static function execute(Meeting $meeting): void
    {
        $sourceIds = CadenceStart::query()->where('meeting_id', $meeting->id)->distinct()->pluck('institution_id');
        if ($sourceIds->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($meeting, $sourceIds): void {
            $institutions = Institution::withTrashed()->whereKey($sourceIds->all())
                ->with('cadenceStarts')->orderBy('id')->lockForUpdate()->get();
            $shared = ResolveCadenceWindows::shared();
            $date = $meeting->start_time->copy()->startOfDay();

            foreach ($institutions as $institution) {
                if ($institution->trashed() || $institution->isArchived()) {
                    continue;
                }

                $changed = $institution->cadenceStarts->where('meeting_id', $meeting->id)
                    ->reject(fn (CadenceStart $start): bool => $start->date->isSameDay($date));
                if ($changed->isEmpty()) {
                    continue;
                }

                $proposed = $institution->cadenceStarts->map(function (CadenceStart $start) use ($changed, $date): CadenceStart {
                    if ($changed->contains($start)) {
                        $start = clone $start;
                        $start->date = $date;
                    }

                    return $start;
                });

                if (ResolveCadenceWindows::startsAreOrdered($shared, $proposed, $institution->id)) {
                    foreach ($changed as $start) {
                        $start->update(['date' => $date]);
                    }
                }
            }
        });
    }
}
