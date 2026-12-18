<?php

namespace App\Listeners;

use App\Enums\InstitutionActivityCampaign;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionCheckIn;
use App\Models\Meeting;
use Illuminate\Events\Dispatcher;

class ResolveInstitutionActivityRequests
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen('eloquent.created: '.InstitutionCheckIn::class, function (InstitutionCheckIn $checkIn): void {
            InstitutionActivityRequest::query()->open()
                ->where('campaign_type', InstitutionActivityCampaign::ActivityConfirmation)
                ->where('institution_id', $checkIn->institution_id)
                ->whereDate('period_start', '>=', $checkIn->start_date)
                ->where(fn ($query) => $query->whereDate('period_end', '<=', $checkIn->end_date)
                    ->orWhere(fn ($legacy) => $legacy->whereNull('period_end')->whereRaw('? >= ?', [$checkIn->end_date->toDateString(), today()->toDateString()])))
                ->update(['resolved_at' => now(), 'resolution_source' => 'check_in', 'check_in_id' => $checkIn->id]);
        });
    }

    /**
     * @param  list<string>  $attachedIds
     * @param  list<string>  $affectedIds
     */
    public function meetingChanged(Meeting $meeting, array $attachedIds, array $affectedIds = []): void
    {
        $day = $meeting->start_time->toDateString();
        $today = today()->toDateString();

        if ($affectedIds !== []) {
            $noLongerCovered = InstitutionActivityRequest::query()
                ->where('meeting_id', $meeting->id)
                ->where('resolution_source', 'meeting')
                ->whereNull('answered_at')->where('expires_at', '>', now())
                ->whereIn('institution_id', $affectedIds)
                ->where(fn ($query) => $query->whereNotIn('institution_id', $attachedIds)
                    ->orWhere('period_start', '>', $day)
                    ->orWhereRaw('coalesce(period_end, ?) < ?', [$today, $day]));

            $replacement = Meeting::query()->select('meetings.id')
                ->join('institution_meeting', 'institution_meeting.meeting_id', '=', 'meetings.id')
                ->whereColumn('institution_meeting.institution_id', 'institution_activity_requests.institution_id')
                ->whereRaw('date(meetings.start_time) between institution_activity_requests.period_start and coalesce(institution_activity_requests.period_end, ?)', [$today])
                ->orderBy('start_time')->limit(1);

            $noLongerCovered->update(['meeting_id' => $replacement]);
            InstitutionActivityRequest::query()->whereIn('institution_id', $affectedIds)
                ->where('resolution_source', 'meeting')->whereNull('meeting_id')
                ->whereNull('answered_at')->where('expires_at', '>', now())
                ->update(['resolved_at' => null, 'resolution_source' => null, 'resolved_by_request_id' => null]);
        }

        InstitutionActivityRequest::query()->open()
            ->where('campaign_type', InstitutionActivityCampaign::ActivityConfirmation)
            ->whereIn('institution_id', $attachedIds)
            ->where('period_start', '<=', $day)
            ->whereRaw('coalesce(period_end, ?) >= ?', [$today, $day])
            ->update(['resolved_at' => now(), 'resolution_source' => 'meeting', 'meeting_id' => $meeting->id]);
    }
}
