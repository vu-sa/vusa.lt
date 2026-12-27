<?php

namespace App\Actions\ActivityRequests;

use App\Actions\GetInstitutionManagers;
use App\Actions\RecordMeeting;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\MeetingType;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Models\User;
use App\Notifications\InstitutionActivityNotMineNotification;
use App\Services\CheckInService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class AnswerInstitutionActivityRequest
{
    public function __construct(private readonly CheckInService $checkIns, private readonly RecordMeeting $recordMeeting) {}

    /**
     * @param  list<array{date: string, type: string, time?: string|null}>  $meetings
     * @param  Carbon|null  $until  "Not met" may also promise no meetings up to this later date.
     */
    public function execute(InstitutionActivityRequest $request, InstitutionActivityAnswer $answer, array $meetings = [], ?Carbon $until = null): void
    {
        DB::transaction(function () use ($request, $answer, $meetings, $until): void {
            $institution = Institution::query()->lockForUpdate()->find($request->institution_id);
            $request = InstitutionActivityRequest::query()->lockForUpdate()->find($request->id);
            $accepts = $answer === InstitutionActivityAnswer::Met ? $request?->acceptsMeetings() : $request?->isOpen();
            if ($institution === null || $institution->isArchived() || $request === null || ! $accepts || $request->recipient === null) {
                return;
            }
            $request->setRelation('institution', $institution);
            $known = $institution->meetings()->whereDate('start_time', '>=', $request->period_start)->whereDate('start_time', '<=', $request->periodEnd())->orderByDesc('start_time')->get();

            $this->ensureAnswerFits($request, $answer, $known);

            // Mark this reply answered before recording activity that can resolve open requests.
            $request->answer = $answer;
            $request->answered_at = now();
            $request->resolved_at = null;
            $request->resolution_source = null;
            $request->resolved_by_request_id = null;
            $request->save();

            match ($answer) {
                InstitutionActivityAnswer::Met => $this->recordMeetings($request, $institution, $meetings),
                InstitutionActivityAnswer::NotMet, InstitutionActivityAnswer::Complete => $this->confirmPeriod($request, $institution, $answer, $until),
                InstitutionActivityAnswer::NotMine => null,
            };

            $request->save();

            if ($answer === InstitutionActivityAnswer::NotMine) {
                $this->notifyCoordinators($request, $institution);
            }
        });
    }

    /** @param EloquentCollection<int, Meeting> $known */
    private function ensureAnswerFits(InstitutionActivityRequest $request, InstitutionActivityAnswer $answer, EloquentCollection $known): void
    {
        if (($answer === InstitutionActivityAnswer::Complete && $request->campaign_type !== InstitutionActivityCampaign::MissingMeetings)
            || ($answer === InstitutionActivityAnswer::NotMet && $request->campaign_type !== InstitutionActivityCampaign::ActivityConfirmation)) {
            throw ValidationException::withMessages(['answer' => __('activity_requests.invalid_answer')]);
        }
        if ($answer === InstitutionActivityAnswer::NotMet && $known->isNotEmpty()) {
            throw ValidationException::withMessages(['answer' => __('activity_requests.conflicting_meeting')]);
        }
        if ($answer === InstitutionActivityAnswer::Complete && $request->incompleteMeetings()->isNotEmpty()) {
            throw ValidationException::withMessages(['answer' => __('activity_requests.incomplete_remaining')]);
        }
    }

    /** @param list<array{date: string, type: string, time?: string|null}> $meetings */
    private function recordMeetings(InstitutionActivityRequest $request, Institution $institution, array $meetings): void
    {
        if ($meetings === []) {
            throw ValidationException::withMessages(['meetings' => __('activity_requests.meetings_required')]);
        }
        $start = $request->period_start->toDateString();
        $end = $request->periodEnd()->toDateString();
        $recorded = [];

        foreach ($meetings as $row) {
            $type = MeetingType::from($row['type']);
            $at = Carbon::parse($row['date'].' '.($type->isDateOnly() ? '23:59' : $row['time']));
            if ($at->toDateString() < $start || $at->toDateString() > $end) {
                throw ValidationException::withMessages(['meetings' => __('activity_requests.outside_period')]);
            }
            $meeting = $institution->meetings()->where('start_time', $at)->where('type', $type)->first();
            if ($meeting === null) {
                $meeting = $this->recordMeeting->execute($institution, $at, $type, $request->recipient);
                $recorded[] = $meeting->id;
            }
            $request->meetings()->syncWithoutDetaching([$meeting->id]);
            $request->meeting_id ??= $meeting->id;
        }

        // The meeting listener closes colleagues' questions; name who answered so they see it.
        InstitutionActivityRequest::query()->whereKeyNot($request->id)->where('resolution_source', 'meeting')
            ->whereIn('meeting_id', $recorded)->whereNull('resolved_by_request_id')
            ->update(['resolved_by_request_id' => $request->id]);
    }

    /**
     * "Not met" / "records complete": check in the stretches nobody covered yet and close colleagues'
     * questions about the same period.
     */
    private function confirmPeriod(InstitutionActivityRequest $request, Institution $institution, InstitutionActivityAnswer $answer, ?Carbon $until): void
    {
        $end = $request->periodEnd();
        $gaps = $answer === InstitutionActivityAnswer::Complete
            ? $request->uncoveredAfterLastMeeting()
            : $request->uncoveredPeriods(end: $until?->max($end));
        foreach ($gaps as [$from, $to]) {
            $this->recordGap($request, $from, $to);
        }

        InstitutionActivityRequest::query()->open()->where('institution_id', $institution->id)
            ->where('campaign_type', $request->campaign_type)->whereKeyNot($request->id)
            ->whereDate('period_start', '>=', $request->period_start)
            ->where(fn ($query) => $query->whereDate('period_end', '<=', $end)->when($end->gte(today()), fn ($reachesToday) => $reachesToday->orWhereNull('period_end')))
            ->update(['resolved_at' => now(), 'resolution_source' => 'confirmed_period', 'resolved_by_request_id' => $request->id]);
    }

    private function notifyCoordinators(InstitutionActivityRequest $request, Institution $institution): void
    {
        $coordinators = $request->requestedBy !== null ? collect([$request->requestedBy]) : GetInstitutionManagers::execute($institution);
        $coordinators = $coordinators->reject(fn (User $user): bool => $user->is($request->recipient));
        Notification::send($coordinators, new InstitutionActivityNotMineNotification($request)->afterCommit());
    }

    private function recordGap(InstitutionActivityRequest $request, Carbon $start, Carbon $end): void
    {
        $checkIn = $this->checkIns->create($request->recipient, $request->institution, $start, $end, __('activity_requests.check_in_note'));
        $request->checkIns()->attach($checkIn->id);
        $request->check_in_id ??= $checkIn->id;
    }
}
