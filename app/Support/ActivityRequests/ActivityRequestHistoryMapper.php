<?php

namespace App\Support\ActivityRequests;

use App\Enums\InstitutionActivityCampaign;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ActivityRequestHistoryMapper
{
    public const array RELATIONS = [
        'recipient:id,name,profile_photo_path,profile_photo_focal_point', 'requestedBy:id,name,profile_photo_path,profile_photo_focal_point', 'checkIns', 'checkIn',
        'meetings:id,start_time,type', 'meetings.institutions:id', 'meetings.tenants',
        'meeting:id,start_time,type', 'meeting.institutions:id', 'meeting.tenants',
        'resolvedByRequest:id,recipient_id', 'resolvedByRequest.recipient:id,name,profile_photo_path,profile_photo_focal_point',
    ];

    /** @param Collection<int, InstitutionActivityRequest> $requests */
    public function preloadMeetingMembership(Collection $requests, User $user): void
    {
        if (! $user->isSuperAdmin()) {
            Meeting::preloadMembershipAtMeetingTime($user, new Collection(
                $requests->flatMap(fn (InstitutionActivityRequest $request) => $this->meetings($request))->all()
            ));
        }
    }

    /** @return Collection<int, Meeting> */
    private function meetings(InstitutionActivityRequest $request): Collection
    {
        return $request->meetings->merge($request->meeting === null ? [] : [$request->meeting])->unique('id');
    }

    public function map(InstitutionActivityRequest $request, User $user): array
    {
        return [
            'id' => $request->id,
            'campaign_type' => $request->campaign_type->value,
            'requester' => $request->requestedBy?->name,
            'automatic' => $request->requested_by_id === null,
            'requester_person' => $this->person($request->requestedBy),
            'recipient_person' => $this->person($request->recipient),
            'recipient' => $request->recipient?->name,
            'period_start' => $request->period_start->toDateString(),
            'period_end' => $request->period_end?->toDateString(),
            'legacy' => $request->period_end === null,
            'note' => $request->note,
            'answer' => $request->answer?->value,
            'created_at' => $request->created_at?->toISOString(),
            'answered_at' => $request->answered_at?->toISOString(),
            'resolved_at' => $request->resolved_at?->toISOString(),
            'expires_at' => $request->expires_at->toISOString(),
            'resolution_source' => $request->resolution_source,
            'resolved_by_person' => $this->person($request->resolvedByRequest?->recipient),
            'resolved_by' => $request->resolvedByRequest?->recipient?->name,
            'status' => match (true) {
                $request->answered_at !== null => 'answered',
                $request->resolved_at !== null => 'resolved',
                $request->expires_at->isPast() => 'expired',
                default => 'pending',
            },
            'meetings' => $this->meetings($request)->map(function (Meeting $meeting) use ($user): array {
                $canView = $user->can('view', $meeting);

                return [
                    'id' => $meeting->id,
                    'date' => $meeting->start_time->toDateString(),
                    'url' => $canView ? route('meetings.show', $meeting) : null,
                    ...($canView ? ['start_time' => $meeting->start_time->toISOString(), 'type' => $meeting->type?->value] : []),
                ];
            })->values()->all(),
            'check_ins' => $request->checkIns->merge($request->checkIn === null ? [] : [$request->checkIn])->unique('id')->map(fn ($checkIn) => [
                'id' => $checkIn->id,
                'start' => $checkIn->start_date->toDateString(),
                'end' => $checkIn->end_date->toDateString(),
            ])->values()->all(),
        ];
    }

    /** @return array{id: string, name: string, profile_photo_path: string|null, profile_photo_focal_point: string|null}|null */
    private function person(?User $user): ?array
    {
        return $user === null ? null : [
            'id' => $user->id,
            'name' => $user->name,
            'profile_photo_path' => $user->profile_photo_path,
            'profile_photo_focal_point' => $user->profile_photo_focal_point,
        ];
    }

    public function forRecipientHistory(InstitutionActivityRequest $request, User $viewer): array
    {
        $institution = $request->institution;

        return [
            ...$this->map($request, $viewer),
            'institution' => [
                'id' => $request->institution_id,
                'name' => $institution?->name,
                'url' => $institution !== null && $viewer->can('view', $institution) ? route('institutions.show', $institution) : null,
            ],
            'answer_url' => $viewer->id === $request->recipient_id && $request->isOpen() && $institution !== null
                ? $request->answerUrl() : null,
            'incomplete_meetings_count' => $request->isOpen() && $request->campaign_type === InstitutionActivityCampaign::MissingMeetings && $institution !== null
                ? $request->incompleteMeetings()->count()
                : null,
        ];
    }
}
