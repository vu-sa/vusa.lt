<?php

namespace App\Actions\Cadences;

use App\Models\CadenceStart;
use App\Models\Institution;
use App\Models\Meeting;
use App\Support\Archive\ArchiveLock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordCadenceStart
{
    public static function execute(
        Institution $institution,
        string $cadenceId,
        ?Carbon $date,
        ?Meeting $meeting = null,
        ?CadenceStart $existing = null,
        string $cadenceField = 'cadence_id',
        bool $preserveMeeting = false,
    ): CadenceStart {
        return DB::transaction(function () use ($institution, $cadenceId, $date, $meeting, $existing, $cadenceField, $preserveMeeting): CadenceStart {
            $institution = Institution::query()->lockForUpdate()->findOrFail($institution->id);
            ArchiveLock::authorize($institution);
            $starts = $institution->cadenceStarts()->get();
            $existing = $existing === null ? null : $starts->findOrFail($existing->id);
            if ($starts->contains(fn (CadenceStart $start): bool => $start->cadence_id === $cadenceId && $start->id !== $existing?->id)) {
                throw ValidationException::withMessages([$cadenceField => __('cadences.validation.start_exists')]);
            }

            $meetingId = $preserveMeeting ? $existing?->meeting_id : $meeting?->id;
            if ($preserveMeeting && $meetingId !== null) {
                $date = $existing->date;
            }
            if ($date === null) {
                throw ValidationException::withMessages(['date' => __('validation.required', ['attribute' => __('cadences.fields.start_date')])]);
            }

            $date = $date->copy()->startOfDay();
            $shared = ResolveCadenceWindows::shared();
            abort_unless($shared->contains('id', $cadenceId), 404);

            if (! ResolveCadenceWindows::orderedWithStart($shared, $starts->where('id', '!==', $existing?->id), $institution->id, $cadenceId, $date)) {
                throw ValidationException::withMessages([
                    $cadenceField === 'cadence_id' ? 'date' : $cadenceField => __('cadences.validation.start_order'),
                ]);
            }

            $start = $existing ?? new CadenceStart(['institution_id' => $institution->id]);
            $start->fill(['cadence_id' => $cadenceId, 'date' => $date, 'meeting_id' => $meetingId])->save();

            return $start;
        });
    }
}
