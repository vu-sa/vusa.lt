<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AnnounceMeetingInCalendar;
use App\Http\Controllers\AdminController;
use App\Http\Requests\Meetings\DestroyMeetingCalendarEventRequest;
use App\Http\Requests\Meetings\StoreMeetingCalendarEventRequest;
use App\Models\Calendar;
use App\Models\Meeting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Links a meeting to the calendar event that announces it.
 *
 * Publishing that event shows the agenda inline on the event page (see
 * PublicPageController::meetingBehind()) regardless of settings — but does not by itself open
 * the meeting page or search entry, which stay gated on Meeting::isPubliclyVisible().
 */
class MeetingCalendarController extends AdminController
{
    public function store(StoreMeetingCalendarEventRequest $request, Meeting $meeting): RedirectResponse
    {
        $calendarId = $request->validated('calendar_id');

        DB::transaction(function () use ($calendarId, $meeting): void {
            // The request checked both sides without a lock.
            $meeting = Meeting::query()->lockForUpdate()->findOrFail($meeting->id);
            abort_if($meeting->calendarEvent()->exists(), 409, 'This meeting already has a calendar event.');

            if ($calendarId === null) {
                AnnounceMeetingInCalendar::execute($meeting);

                return;
            }

            $event = Calendar::query()->lockForUpdate()->findOrFail($calendarId);
            abort_if($event->meeting_id !== null, 409, 'This event already announces another meeting.');
            $event->meeting_id = $meeting->id;

            // A decision by email only has a 23:59 deadline; the event may hold the real voting hours.
            if (! $meeting->type?->isDateOnly()) {
                $event->date = $meeting->start_time;
                $event->end_date = $meeting->end_time;
            }

            $event->save();
        });

        return back()->with('success', __($calendarId === null ? 'messages.meeting.calendar_event_created' : 'messages.meeting.calendar_event_linked'));
    }

    public function destroy(DestroyMeetingCalendarEventRequest $request, Meeting $meeting): RedirectResponse
    {
        $event = $meeting->calendarEvent;

        if ($event !== null) {
            $event->meeting_id = null;
            $event->save();
        }

        return back()->with('success', __('messages.meeting.calendar_event_unlinked'));
    }
}
