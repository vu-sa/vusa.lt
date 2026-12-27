<?php

namespace App\Observers;

use App\Enums\MeetingKind;
use App\Events\FileableNameUpdated;
use App\Models\Meeting;
use App\Services\Meetings\GanttTimelineBounds;
use App\Services\SeasonRewards;
use App\Support\MeetingTitle;
use App\Tasks\Subscribers\MeetingTaskSubscriber;

class MeetingObserver
{
    public function saving(Meeting $meeting): void
    {
        if ($meeting->exists && $meeting->isDirty('start_time')
            && ! $meeting->isDirty('end_time') && $meeting->end_time !== null) {
            $duration = $meeting->end_time->timestamp - $meeting->getOriginal('start_time')->timestamp;
            $meeting->end_time = $meeting->start_time->copy()->addUTCUnit('second', max(0, $duration));
        }

        if (blank($meeting->title) || ($meeting->exists && $meeting->isDirty(['start_time', 'type', 'meeting_kind']))) {
            $meeting->title = MeetingTitle::build(
                $meeting->start_time,
                $meeting->type,
                'lt',
                $meeting->meeting_kind ?? ($meeting->exists ? $meeting->meetingKind() : MeetingKind::Sitting),
            );
        }
    }

    public function updated(Meeting $meeting): void
    {
        if ($meeting->wasChanged('start_time')) {
            FileableNameUpdated::dispatch($meeting);
        }
    }

    public function saved(Meeting $meeting): void
    {
        $meeting->syncCalendarAndAnchoredCadences();

        if ($meeting->wasChanged('start_time') && $meeting->isDirty('start_time')) {
            app(MeetingTaskSubscriber::class)->handleMeetingRescheduled($meeting);
        }

        $this->forgetTenantSeasonRewards($meeting);

        if ($meeting->wasRecentlyCreated || $meeting->wasChanged('start_time')) {
            GanttTimelineBounds::forget();
        }

        // Agenda keys admit former members by meeting_start_time, private items included.
        if ($meeting->wasChanged('start_time')) {
            $meeting->agendaItems()->withSearchableRelations()->get()->searchable();
        }
    }

    public function deleted(Meeting $meeting): void
    {
        GanttTimelineBounds::forget();

        // A soft delete keeps the items (see `deleting`), so only their index entries go.
        $meeting->agendaItems()->get()->unsearchable();
        $this->forgetTenantSeasonRewards($meeting);
    }

    public function restored(Meeting $meeting): void
    {
        GanttTimelineBounds::forget();
        $meeting->agendaItems()->get()->searchable();
        $this->forgetTenantSeasonRewards($meeting);
    }

    public function deleting(Meeting $meeting): void
    {
        // A soft delete has to stay reversible. Agenda items are not soft-deletable
        // and votes + agenda_item_notes CASCADE off them, so removing them here would
        // destroy the substance of the meeting — restore would return an empty shell.
        if (! $meeting->isForceDeleting()) {
            return;
        }

        // Iterated rather than mass-deleted: `agendaItems()->delete()` fires no model
        // events, so Scout never un-indexes the agenda items and they linger in the
        // search index pointing at rows that no longer exist.
        $meeting->agendaItems->each->delete();

        // institution_meeting.meeting_id restricts deletes and nothing else detaches
        // it, so without this permanent deletion fails for every meeting that has an
        // institution — which is essentially all of them.
        $meeting->institutions()->detach();
    }

    private function forgetTenantSeasonRewards(Meeting $meeting): void
    {
        $meeting->institutions()->pluck('tenant_id')->filter()->unique()->each(
            fn (int $tenantId) => SeasonRewards::forgetTenant($tenantId),
        );
    }
}
