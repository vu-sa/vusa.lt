<?php

namespace App\Notifications;

use App\Actions\ActivityRequests\ResolveActivityRequestEligibility;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\NotificationType;
use App\Models\InstitutionActivityRequest;
use App\Models\User;
use App\Notifications\Contracts\SendsMailOnStaging;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/**
 * "Ar vyko posėdis?" for one recipient: every institution from one send, each answerable from
 * the email without signing in (U21). Links open a confirmation page; nothing is recorded on GET.
 */
class InstitutionActivityNotification extends BaseNotification implements SendsMailOnStaging
{
    /**
     * @param  Collection<int, InstitutionActivityRequest>  $requests
     */
    public function __construct(private Collection $requests)
    {
        $locale = $requests->first()?->locale;
        $this->locale($locale ?? app()->getLocale());
    }

    public function type(): NotificationType
    {
        return NotificationType::InstitutionActivity;
    }

    public function title(object $notifiable): string
    {
        return __($this->campaign()?->labelKey() ?? 'activity_requests.campaigns.mixed');
    }

    public function body(object $notifiable): string
    {
        $request = $this->first();
        $note = $request->note !== null && $request->requestedBy !== null
            ? ' '.__('notifications.activity_request_note', ['name' => $request->requestedBy->name, 'note' => $request->note]) : '';

        return $this->campaignBody().$note;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        $this->requests = InstitutionActivityRequest::query()->open()->whereKey($this->requests->modelKeys())
            ->whereHas('institution')->whereHas('recipient')->with(['institution.meetings', 'institution.checkIns', 'institution.types', 'recipient', 'requestedBy', 'task'])->get();
        $this->requests->where('campaign_type', InstitutionActivityCampaign::MissingMeetings)
            ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);
        $eligibility = app(ResolveActivityRequestEligibility::class);
        $this->requests = $this->requests->filter($eligibility->shouldDeliver(...));

        return $this->requests->isNotEmpty() && ($channel !== 'mail' || (! $notifiable->isGloballyMuted() && $notifiable->emailDeliveryFor($this->type())->value === 'immediate'));
    }

    /**
     * Whoever pressed send; task-triggered sends have nobody, so staging never mails them.
     */
    public function stagingMailRecipient(): ?User
    {
        return $this->first()->requestedBy;
    }

    public function url(): string
    {
        return $this->first()->answerUrl();
    }

    public function modelClass(): ?string
    {
        return 'Institution';
    }

    public function object(): ?array
    {
        if (! $this->isSingle()) {
            return null;
        }

        $institution = $this->first()->institution;

        return [
            'modelClass' => 'Institution',
            'name' => $institution->name,
            'url' => route('institutions.show', $institution),
            'id' => $institution->id,
        ];
    }

    #[\Override]
    public function context(object $notifiable): array
    {
        $request = $this->first();
        $days = $request->task?->metadata['effective_days_since_activity'] ?? null;

        return $this->contextRows([
            'institution' => $this->isSingle() ? $request->institution->name : null,
            'since' => $this->isSingle() ? $request->period_start->toDateString().' – '.$request->periodEnd()->toDateString() : null,
            'days_since_activity' => $this->isSingle() && is_numeric($days) ? __('notifications.context.days_value', ['count' => (int) $days]) : null,
            'asked_by' => $request->note === null ? $request->requestedBy?->name : null,
        ]);
    }

    /**
     * One institution answers right here; several open a page that lists them all.
     */
    #[\Override]
    public function primaryAction(): ?array
    {
        if ($this->campaign() === InstitutionActivityCampaign::MissingMeetings) {
            if ($this->isSingle() && $this->first()->incompleteMeetings()->isEmpty()) {
                return ['label' => __('activity_requests.complete'), 'url' => $this->first()->answerUrl(InstitutionActivityAnswer::Complete)];
            }

            return ['label' => __('activity_requests.edit_records'), 'url' => $this->url()];
        }
        if (! $this->isSingle()) {
            return ['label' => __('notifications.action_answer'), 'url' => $this->url()];
        }

        return [
            'label' => __('notifications.action_register_meeting'),
            'url' => $this->first()->answerUrl(InstitutionActivityAnswer::Met),
        ];
    }

    #[\Override]
    public function secondaryAction(): ?array
    {
        if (! $this->isSingle()) {
            return null;
        }

        $first = $this->first();
        if ($first->campaign_type === InstitutionActivityCampaign::MissingMeetings) {
            return $first->incompleteMeetings()->isEmpty()
                ? ['label' => __('activity_requests.add_missing_meeting'), 'url' => $first->answerUrl(InstitutionActivityAnswer::Met)]
                : null;
        }

        return [
            'label' => __('notifications.action_report_activity'),
            'url' => $first->answerUrl(InstitutionActivityAnswer::NotMet),
        ];
    }

    #[\Override]
    public function toMail(object $notifiable): MailMessage|Mailable
    {
        $staging = config('app.env') === 'staging';
        $requester = $this->first()->requestedBy;
        $note = $requester !== null ? $this->first()->note : null;

        return (new MailMessage)
            ->mailer($staging ? 'smtp' : null)
            ->subject(($staging ? '[Staging] ' : '').Str::limit($this->mailSubject($notifiable), 59, '…'))
            ->markdown('emails.institution-activity', [
                'title' => $this->title($notifiable),
                'recipientName' => $notifiable->name ?? null,
                'body' => $this->campaignBody(),
                'context' => $this->contextRows(['asked_by' => $note === null ? $requester?->name : null]),
                'note' => $note,
                'noteFrom' => $note !== null ? __('activity_requests.email.note_from', ['name' => $requester->name]) : null,
                'questions' => $this->questions(),
                'isSingle' => $this->isSingle(),
                'category' => __($this->category()->labelKey()),
                'settingsUrl' => route('profile.notifications'),
            ]);
    }

    public function toDigestItem(object $notifiable): array
    {
        return [...parent::toDigestItem($notifiable), 'context' => $this->contextRows(['asked_by' => $this->first()->note === null ? $this->first()->requestedBy?->name : null]), 'activity_request_ids' => $this->requests->modelKeys(), 'activity_questions' => $this->questions()];
    }

    /**
     * Names the institution when there is one, and who asked when a person pressed send.
     */
    private function mailSubject(object $notifiable): string
    {
        $campaign = $this->campaign();
        $subject = match (true) {
            $this->isSingle() && $campaign !== null => __("activity_requests.email.subject.{$campaign->value}", ['institution' => $this->first()->institution->maybe_short_name]),
            $campaign === InstitutionActivityCampaign::ActivityConfirmation => __('notifications.activity_request_multi_title'),
            default => $this->title($notifiable),
        };
        $firstName = Str::before(trim($this->first()->requestedBy?->name ?? ''), ' ');

        if ($firstName === '') {
            return $subject;
        }

        $verb = $campaign === InstitutionActivityCampaign::ActivityConfirmation ? 'asks' : 'requests';

        return __("activity_requests.email.subject.{$verb}", ['name' => $firstName, 'subject' => $subject]);
    }

    private function questions(): array
    {
        $this->requests->where('campaign_type', InstitutionActivityCampaign::MissingMeetings)
            ->loadMissing(['institution.meetings.agendaItems.votes', 'institution.meetings.institutions.types']);
        $mixed = $this->campaign() === null;

        return $this->requests->map(function (InstitutionActivityRequest $request) use ($mixed): array {
            $missing = $request->campaign_type === InstitutionActivityCampaign::MissingMeetings;
            $meetings = $missing ? $request->incompleteMeetings()->map(fn ($meeting) => [
                'date' => $meeting->start_time->toDateString(), 'url' => route('meetings.show', $meeting),
                'label' => $meeting->completion_status === 'no_items' ? __('activity_requests.meeting_status.no_items') : __('activity_requests.meeting_status.incomplete'),
            ])->values()->all() : [];
            $canConfirmComplete = $missing && $meetings === [];

            return [
                'institution' => $request->institution->name,
                'campaign' => $request->campaign_type->value,
                'campaignLabel' => $mixed ? __($request->campaign_type->labelKey()) : null,
                'since' => $request->period_start->toDateString(), 'until' => $request->periodEnd()->toDateString(),
                'primaryLabel' => $missing
                    ? ($canConfirmComplete ? __('activity_requests.complete') : __('activity_requests.open_request'))
                    : __('notifications.action_register_meeting'),
                'secondaryLabel' => $missing
                    ? ($canConfirmComplete ? __('activity_requests.add_missing_meeting') : null)
                    : __('notifications.action_report_activity'),
                'met' => $missing
                    ? $request->answerUrl($canConfirmComplete ? InstitutionActivityAnswer::Complete : null)
                    : $request->answerUrl(InstitutionActivityAnswer::Met),
                'notMet' => $missing
                    ? ($canConfirmComplete ? $request->answerUrl(InstitutionActivityAnswer::Met) : null)
                    : $request->answerUrl(InstitutionActivityAnswer::NotMet),
                'notMine' => $request->answerUrl(InstitutionActivityAnswer::NotMine),
                'meetings' => $meetings,
            ];
        })->all();
    }

    /** Null when an automatic send mixes questions about activity and missing records. */
    private function campaign(): ?InstitutionActivityCampaign
    {
        $campaigns = $this->requests->pluck('campaign_type')->unique(fn (InstitutionActivityCampaign $campaign) => $campaign->value);

        return $campaigns->count() === 1 ? $campaigns->first() : null;
    }

    private function campaignBody(): string
    {
        return __($this->campaign()?->bodyKey() ?? 'activity_requests.email.mixed');
    }

    private function isSingle(): bool
    {
        return $this->requests->count() === 1;
    }

    private function first(): InstitutionActivityRequest
    {
        /** @var InstitutionActivityRequest */
        return $this->requests->first();
    }
}
