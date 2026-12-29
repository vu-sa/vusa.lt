<?php

namespace App\Actions\Cadences;

use App\Models\Institution;
use App\Models\Meeting;
use Illuminate\Support\Facades\Gate;

final class SetMeetingCadenceStart
{
    /** Call within the meeting write transaction. */
    public static function execute(Meeting $meeting, Institution $institution, ?string $cadenceId): void
    {
        $institution = Institution::query()->lockForUpdate()->findOrFail($institution->id);
        $existing = $institution->cadenceStarts()->where('meeting_id', $meeting->id)->first();

        if ($cadenceId !== null || $existing !== null) {
            Gate::authorize('update', $institution);
        }

        if ($existing?->cadence_id === $cadenceId) {
            return;
        }

        if ($cadenceId === null) {
            $existing?->update(['meeting_id' => null]);

            return;
        }

        RecordCadenceStart::execute($institution, $cadenceId, $meeting->start_time, $meeting, $existing, 'starts_cadence_id');
    }
}
