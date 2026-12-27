<?php

namespace App\Http\Controllers;

use App\Actions\ActivityRequests\AnswerInstitutionActivityRequest;
use App\Actions\ActivityRequests\ResolveActivityRequestRecipients;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\MeetingType;
use App\Http\Requests\ShowInstitutionActivityAnswerRequest;
use App\Http\Requests\StoreInstitutionActivityAnswerRequest;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Services\MeetingCompletionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The page behind "Ar vyko posėdis?" email links. Mail scanners open every link, so a GET only
 * asks; the answer is recorded by the POST the recipient confirms.
 */
class InstitutionActivityAnswerController extends Controller
{
    public function show(ShowInstitutionActivityAnswerRequest $request, InstitutionActivityRequest $activityRequest, MeetingCompletionService $completion, ResolveActivityRequestRecipients $recipients): View
    {
        $activityRequest->load(['institution', 'recipient', 'requestedBy', 'meeting', 'checkIn', 'meetings', 'resolvedByRequest.recipient']);
        if ($activityRequest->institution === null || $activityRequest->institution->isArchived() || $activityRequest->recipient === null || $activityRequest->expires_at->isPast()) {
            return view('activity-answers.unavailable');
        }
        app()->setLocale($activityRequest->pageLocale());

        $isMissing = $activityRequest->campaign_type === InstitutionActivityCampaign::MissingMeetings;
        $knownMeetings = $activityRequest->institution->meetings()
            ->when($isMissing, fn ($query) => $query->with(['agendaItems.votes', 'institutions.types']))
            ->whereDate('start_time', '>=', $activityRequest->period_start)
            ->whereDate('start_time', '<=', $activityRequest->periodEnd())
            ->orderBy('start_time')
            ->get();
        $incompleteMeetings = $isMissing
            ? $knownMeetings->reject(fn (Meeting $meeting): bool => $completion->calculate($meeting) === 'complete')->values()
            : collect();
        $completeMeetings = $isMissing
            ? $knownMeetings->filter(fn (Meeting $meeting): bool => $completion->calculate($meeting) === 'complete')->values()
            : collect();

        return view('activity-answers.show', [
            'activityRequest' => $activityRequest,
            'chosen' => InstitutionActivityAnswer::tryFrom((string) $request->validated('answer')),
            'others' => $this->otherOpenRequests($activityRequest),
            'meetingTypes' => MeetingType::cases(),
            'knownMeetings' => $knownMeetings,
            'recentMeetings' => $this->recentMeetings($activityRequest, $recipients),
            'knownCheckIns' => $activityRequest->institution->checkIns()->whereDate('end_date', '>=', $activityRequest->period_start)->whereDate('start_date', '<=', $activityRequest->periodEnd())->orderBy('start_date')->get(),
            'uncovered' => $activityRequest->campaign_type === InstitutionActivityCampaign::ActivityConfirmation && $activityRequest->isOpen() ? $activityRequest->uncoveredPeriods() : [],
            'incompleteMeetings' => $incompleteMeetings,
            'completeMeetings' => $completeMeetings,
            'isAuthenticated' => $request->user() !== null,
            'isAuthenticatedRecipient' => $request->user()?->id === $activityRequest->recipient_id,
            ...$this->untilChoices($activityRequest),
        ]);
    }

    public function store(
        StoreInstitutionActivityAnswerRequest $request,
        InstitutionActivityRequest $activityRequest,
        AnswerInstitutionActivityRequest $answer,
    ): RedirectResponse {
        $chosen = InstitutionActivityAnswer::from($request->validated('answer'));
        if (! ($chosen === InstitutionActivityAnswer::Met ? $activityRequest->acceptsMeetings() : $activityRequest->isOpen())) {
            return redirect()->to($activityRequest->answerUrl());
        }

        $until = $request->validated('until');
        $answer->execute($activityRequest, $chosen, meetings: $request->validated('meetings', []), until: is_string($until) ? Carbon::parse($until) : null);

        return redirect()->to($activityRequest->answerUrl());
    }

    /**
     * The last meetings of the recipient's term: an activity question starts after the latest one, so its own period shows none.
     *
     * @return Collection<int, Meeting>
     */
    private function recentMeetings(InstitutionActivityRequest $activityRequest, ResolveActivityRequestRecipients $recipients): Collection
    {
        $roles = $recipients->forInstitutions(collect([$activityRequest->institution_id]))[$activityRequest->institution_id];
        $tenureStart = ($roles['secretaries'][$activityRequest->recipient_id] ?? $roles['representatives'][$activityRequest->recipient_id] ?? null)['start'] ?? null;

        return $activityRequest->institution->meetings()
            ->whereDate('start_time', '>=', $tenureStart === null ? $activityRequest->period_start : $activityRequest->period_start->min($tenureStart))
            ->whereDate('start_time', '<=', $activityRequest->periodEnd())
            ->orderByDesc('start_time')
            ->limit(5)
            ->get();
    }

    /**
     * Other open questions from the same send, enriched with campaign and completion counts.
     *
     * @return Collection<int, array{request: InstitutionActivityRequest, incompleteCount: int|null}>
     */
    private function otherOpenRequests(InstitutionActivityRequest $activityRequest): Collection
    {
        $others = InstitutionActivityRequest::query()
            ->open()
            ->with('institution')
            ->whereHas('institution', fn (Builder $query) => $query->whereNull('archived_at'))->whereHas('recipient')
            ->where('send_id', $activityRequest->send_id)
            ->where('recipient_id', $activityRequest->recipient_id)
            ->whereKeyNot($activityRequest->id)
            ->get();

        $others->where('campaign_type', InstitutionActivityCampaign::MissingMeetings)
            ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);

        return $others->map(fn (InstitutionActivityRequest $other): array => [
            'request' => $other,
            'incompleteCount' => $other->campaign_type === InstitutionActivityCampaign::MissingMeetings
                ? $other->incompleteMeetings()->count()
                : null,
        ]);
    }

    /**
     * The app's check-in presets for "Ne, nevyko", so one answer can also cover the weeks ahead.
     * Capped at three months and at the day before a planned meeting, as the check-in form is.
     *
     * @return array{untilOptions: list<array{value: string, label: string}>, untilMax: string, untilCanExtend: bool, nextMeetingDate: string|null}
     */
    private function untilChoices(InstitutionActivityRequest $activityRequest): array
    {
        $periodEnd = $activityRequest->periodEnd()->copy()->startOfDay();
        $nextMeeting = $activityRequest->institution->meetings()->whereDate('start_time', '>', $periodEnd)->min('start_time');
        $nextMeetingDate = $nextMeeting !== null ? Carbon::parse($nextMeeting)->toDateString() : null;
        $max = today()->addMonths(3);
        if ($nextMeetingDate !== null) {
            $max = $max->min(Carbon::parse($nextMeetingDate)->startOfDay()->subDay());
        }
        $clampedMax = $max->max($periodEnd);
        $canExtend = $clampedMax->gt($periodEnd);

        return [
            'untilOptions' => $this->buildUntilOptions($periodEnd, $clampedMax, $nextMeetingDate),
            'untilMax' => $clampedMax->toDateString(),
            'untilCanExtend' => $canExtend,
            'nextMeetingDate' => $nextMeetingDate,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function buildUntilOptions(Carbon $periodEnd, Carbon $clampedMax, ?string $nextMeetingDate): array
    {
        $options = [['value' => $periodEnd->toDateString(), 'label' => __('activity_requests.until.until_period_end', ['date' => $periodEnd->toDateString()])]];
        if ($clampedMax->lte($periodEnd)) {
            return $options;
        }

        if ($periodEnd->lt(today()) && $clampedMax->gte(today())) {
            $options[] = ['value' => today()->toDateString(), 'label' => __('activity_requests.until.today', ['date' => today()->toDateString()])];
        }

        $clampedByMeeting = false;
        foreach ([[today()->addDays(14), 'activity_requests.until.two_weeks'], [today()->endOfMonth()->startOfDay(), 'activity_requests.until.month_end']] as [$candidate, $label]) {
            if ($candidate->gt($clampedMax)) {
                $clampedByMeeting = $nextMeetingDate !== null;

                continue;
            }
            if ($candidate->gt($periodEnd) && ! in_array($candidate->toDateString(), array_column($options, 'value'), true)) {
                $options[] = ['value' => $candidate->toDateString(), 'label' => __($label, ['date' => $candidate->toDateString()])];
            }
        }

        if ($clampedByMeeting && ! in_array($clampedMax->toDateString(), array_column($options, 'value'), true)) {
            $options[] = [
                'value' => $clampedMax->toDateString(),
                'label' => __('activity_requests.until.before_planned_meeting', ['date' => $clampedMax->toDateString()]),
            ];
        }

        usort($options, fn (array $a, array $b): int => $a['value'] <=> $b['value']);

        return $options;
    }
}
