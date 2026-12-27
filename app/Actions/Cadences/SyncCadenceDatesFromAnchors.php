<?php

namespace App\Actions\Cadences;

use App\Models\Cadence;
use App\Models\Meeting;
use Illuminate\Support\Carbon;

/**
 * Pulls an anchored term's boundaries back onto the meetings that set them.
 *
 * `start_date` / `end_date` stay the stored, authoritative values — everything that reads a
 * cadence reads those, and nothing else has to learn about anchors. The anchor is a source,
 * not a second answer, which is the same arrangement {@see Meeting::syncCalendarEventTiming}
 * uses for the announcement it owns.
 */
class SyncCadenceDatesFromAnchors
{
    /**
     * @return bool whether either boundary moved
     */
    public static function execute(Cadence $cadence): bool
    {
        $start = self::dateOf($cadence->startMeeting);
        $end = $cadence->endMeeting === null ? null : self::endDateFrom($cadence->endMeeting);

        // A meeting moved past the term's other boundary would leave a term no date falls in.
        if (($start ?? $cadence->start_date)->gte($end ?? $cadence->end_date)) {
            return false;
        }

        if ($start !== null) {
            $cadence->start_date = $start;
        }

        if ($end !== null) {
            $cadence->end_date = $end;
        }

        return $cadence->isDirty(['start_date', 'end_date']);
    }

    /**
     * Every cadence anchored to this meeting, brought back in line with its new date.
     *
     * Saved through the model rather than a query-builder update so a cadence's own events
     * still fire — the same reason the calendar announcement is saved that way. An institution
     * whose cadences would then overlap keeps all its dates.
     */
    public static function forMeeting(Meeting $meeting): void
    {
        $moved = Cadence::query()
            ->where('start_meeting_id', $meeting->id)
            ->orWhere('end_meeting_id', $meeting->id)
            ->with(['startMeeting:id,start_time', 'endMeeting:id,start_time'])
            ->get()
            ->filter(fn (Cadence $cadence): bool => self::execute($cadence));

        foreach ($moved->groupBy('institution_id') as $cadences) {
            $all = Cadence::query()->forInstitution($cadences->first()->institution_id)->whereKeyNot($cadences->modelKeys())->get()->concat($cadences);
            $overlap = $cadences->contains(fn (Cadence $cadence): bool => $all
                ->contains(fn (Cadence $other): bool => ! $other->is($cadence) && $cadence->overlaps($other)));

            if (! $overlap) {
                $cadences->each->save();
            }
        }
    }

    /** A term ends the day before the meeting that closes it, because the next term opens on that day. */
    public static function endDateFrom(Meeting $meeting): ?Carbon
    {
        return self::dateOf($meeting)?->subDay();
    }

    private static function dateOf(?Meeting $meeting): ?Carbon
    {
        return $meeting?->start_time?->startOfDay();
    }
}
