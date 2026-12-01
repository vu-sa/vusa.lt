@php
    use App\Enums\InstitutionActivityAnswer;
    use App\Enums\InstitutionActivityCampaign;

    $institution = $activityRequest->institution;
    $since = $activityRequest->period_start->toDateString();
    $periodEnd = $activityRequest->periodEnd()->toDateString();
    $fullPeriod = $since.' – '.$periodEnd;
    $missing = $activityRequest->campaign_type === InstitutionActivityCampaign::MissingMeetings;
    $isOpen = $activityRequest->isOpen();
    $canAddMeeting = ! $isOpen && $activityRequest->acceptsMeetings();
    $resolvedBy = $activityRequest->answer === null ? $activityRequest->resolvedByRequest?->recipient : null;
    $remaining = collect($uncovered)->map(fn ($gap) => $gap[0]->toDateString().' – '.$gap[1]->toDateString())->join(', ');
    $hasIncomplete = $missing && $incompleteMeetings->isNotEmpty();
    $completeReady = $missing && $isOpen && $incompleteMeetings->isEmpty();
    $notMetBlocked = ! $missing && $isOpen && $knownMeetings->isNotEmpty();
    $inputClass = 'mt-1 block w-full h-11 border border-border bg-background px-3 text-foreground';
    $buttonClass = 'inline-flex min-h-11 items-center justify-center px-4 text-sm font-semibold';

    $recordedMeetings = $activityRequest->meetings->isNotEmpty()
        ? $activityRequest->meetings->sortBy('start_time')->values()
        : collect([$activityRequest->meeting])->filter();
    $postAnswerMeetings = match (true) {
        $activityRequest->answer === InstitutionActivityAnswer::NotMine => collect(),
        $missing => $incompleteMeetings,
        default => $recordedMeetings,
    };

    $describeMeeting = fn ($meeting): array => [
        'date' => $meeting->start_time->toDateString(),
        'detail' => collect([$meeting->type?->isDateOnly() ? null : $meeting->start_time->format('H:i'), $meeting->type?->label(app()->getLocale())])->filter()->join(' · '),
    ];

    $notMetHint = match (true) {
        $remaining === '' && $knownCheckIns->isNotEmpty() => __('activity_requests.not_met_already_covered_hint'),
        $remaining !== '' && $remaining !== $fullPeriod => __('activity_requests.not_met_uncovered_hint', ['institution' => $institution->name, 'periods' => $remaining]),
        default => __('activity_requests.not_met_hint', ['start' => $since, 'end' => $periodEnd, 'institution' => $institution->name]),
    };

    $answeringAsText = match (true) {
        $isAuthenticatedRecipient => __('activity_requests.answering_as_logged_in', ['name' => $activityRequest->recipient->name]),
        $hasIncomplete => __('activity_requests.answering_as_missing_meetings', ['name' => $activityRequest->recipient->name]),
        default => __('activity_requests.answering_as', ['name' => $activityRequest->recipient->name]),
    };
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ 'VU SA · '.__('activity_requests.campaigns.'.$activityRequest->campaign_type->value).' · '.$institution->name }}</title>
        @vite(['resources/css/app.css', 'resources/js/activity-reply.ts'])
    </head>
    <body data-surface="public" class="min-h-screen bg-background text-foreground antialiased">
        <main class="mx-auto max-w-xl px-5 py-10 sm:py-16">
            <p class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Mano VU SA</p>
            <h1 class="mt-2 text-2xl font-bold">{{ __('activity_requests.campaigns.'.$activityRequest->campaign_type->value) }}</h1>
            <p class="mt-2 font-medium">{{ $institution->name }}</p>

            @if (! $isOpen)
                <div class="mt-6 border-l-2 border-brand pl-4">
                    <p class="text-lg">
                        @if ($activityRequest->answer !== null)
                            {{ __('activity_requests.done.'.$activityRequest->answer->value) }}
                        @else
                            {{ __('activity_requests.done.resolved', ['institution' => $institution->name]) }}
                        @endif
                    </p>
                    @if ($resolvedBy !== null)
                        <p class="mt-1 text-sm text-muted-foreground">{{ __('activity_requests.resolved_by', ['name' => $resolvedBy->name, 'date' => $activityRequest->resolved_at->toDateString()]) }}</p>
                    @endif
                    @if ($postAnswerMeetings->count() === 1)
                        <a class="mt-3 inline-flex min-h-11 items-center text-sm font-medium text-brand underline-offset-4 hover:underline" href="{{ route('meetings.show', $postAnswerMeetings->first()) }}">
                            {{ __('activity_requests.add_agenda') }} →
                        </a>
                    @elseif ($postAnswerMeetings->count() > 1)
                        <p class="mt-3 text-sm text-muted-foreground">{{ $missing ? __('activity_requests.add_agendas_hint') : __('activity_requests.recorded_meetings_hint') }}</p>
                        <ul class="mt-2 space-y-2">
                            @foreach ($postAnswerMeetings as $meeting)
                                <li>
                                    <a class="flex min-h-11 items-center justify-between gap-3 border border-border px-3 py-2 text-sm hover:border-brand" href="{{ route('meetings.show', $meeting) }}">
                                        <span>
                                            <span class="font-medium text-foreground">{{ $meeting->start_time->toDateString() }}</span>
                                            @if ($missing)
                                                <span class="text-muted-foreground"> · {{ __('activity_requests.meeting_status.'.$meeting->completion_status) }}</span>
                                            @endif
                                        </span>
                                        <span class="shrink-0 font-medium text-brand">{{ __('activity_requests.complete_in_mano') }} →</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @else
                <p class="mt-3 text-muted-foreground">{{ __('activity_requests.fixed_period', ['start' => $since, 'end' => $periodEnd]) }}</p>
                @if ($remaining !== '' && $remaining !== $fullPeriod)
                    <p class="mt-1 text-sm">{{ __('activity_requests.uncovered', ['periods' => $remaining]) }}</p>
                @endif

                @if ($activityRequest->note !== null && $activityRequest->requestedBy !== null)
                    <blockquote class="mt-4 border-l-2 border-border pl-4">
                        <p class="text-sm text-muted-foreground">{{ __('activity_requests.asked_by', ['name' => $activityRequest->requestedBy->name]) }}</p>
                        <p class="mt-1">{{ $activityRequest->note }}</p>
                    </blockquote>
                @endif

                @if ($missing)
                    <section class="mt-6 border-y border-border py-4" data-slot="incomplete-meetings">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-sm font-bold">{{ __('activity_requests.incomplete_meetings') }}</h2>
                            @if ($hasIncomplete)
                                <a class="inline-flex min-h-9 items-center text-xs font-medium text-muted-foreground underline-offset-4 hover:text-foreground hover:underline" href="{{ $activityRequest->answerUrl() }}">
                                    {{ __('activity_requests.recheck_status') }}
                                </a>
                            @endif
                        </div>

                        @if ($hasIncomplete)
                            <p class="mt-2 text-sm text-muted-foreground">
                                {{ $isAuthenticatedRecipient ? __('activity_requests.edit_records_hint_logged_in') : __('activity_requests.edit_records_hint') }}
                            </p>
                            <ul class="mt-3 space-y-2">
                                @foreach ($incompleteMeetings as $meeting)
                                    <li>
                                        <a class="flex min-h-12 items-center justify-between gap-3 border border-status-attention-border bg-status-attention-surface/40 px-3 py-2 text-sm transition-colors hover:border-brand" href="{{ route('meetings.show', $meeting) }}" target="_blank" rel="noopener">
                                            <span class="min-w-0">
                                                <span class="font-medium text-foreground tabular-nums">{{ $meeting->start_time->toDateString() }}</span>
                                                <span class="block text-xs text-status-attention">{{ $meeting->completion_status === 'no_items' ? __('activity_requests.meeting_status.no_items') : __('activity_requests.meeting_status.incomplete') }}</span>
                                            </span>
                                            <span class="shrink-0 font-medium text-brand">{{ __('activity_requests.complete_in_mano') }} ↗</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="mt-2 border-l-2 border-status-success bg-status-success-surface/40 py-2 pl-3 pr-2">
                                <p class="text-sm font-medium text-foreground">{{ __('activity_requests.records_completed') }}</p>
                            </div>
                        @endif

                        @if ($completeMeetings->isNotEmpty())
                            <div class="mt-4 pt-3 border-t border-border/60">
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ __('activity_requests.completed_meetings') }}</h3>
                                <ul class="mt-1.5 space-y-1 text-sm">
                                    @foreach ($completeMeetings as $meeting)
                                        <li>
                                            <a class="inline-flex min-h-10 items-center gap-2 text-muted-foreground hover:text-brand hover:underline" href="{{ route('meetings.show', $meeting) }}" target="_blank" rel="noopener">
                                                <span class="tabular-nums text-foreground">{{ $meeting->start_time->toDateString() }}</span>
                                                <span class="text-xs text-status-success">· {{ __('activity_requests.meeting_status.complete') }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </section>
                @endif
            @endif

            @if (! ($missing && $isOpen) && ($knownMeetings->isNotEmpty() || $knownCheckIns->isNotEmpty()))
                <section class="mt-6 border-y border-border py-4">
                    <h2 class="text-sm font-bold">{{ __('activity_requests.already_recorded') }}</h2>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($knownMeetings as $meeting)
                            <li>
                                <a class="inline-flex min-h-11 items-center gap-2 text-brand underline-offset-4 hover:underline" href="{{ route('meetings.show', $meeting) }}">
                                    {{ __('activity_requests.history.meeting', ['date' => $meeting->start_time->toDateString()]) }}
                                </a>
                            </li>
                        @endforeach
                        @foreach ($knownCheckIns as $checkIn)
                            <li class="flex min-h-11 items-center">{{ $checkIn->start_date->toDateString() }} – {{ $checkIn->end_date->toDateString() }} · {{ __('activity_requests.no_meetings') }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($isOpen || $canAddMeeting)
                @if (! $isOpen)
                    <h2 class="mt-8 font-bold">{{ __('activity_requests.another_meeting') }}</h2>
                    @if (in_array($activityRequest->resolution_source, ['check_in', 'confirmed_period'], true))
                        <p class="mt-1 text-sm text-muted-foreground">{{ __('activity_requests.met_adjusts_check_in_hint') }}</p>
                    @endif
                @endif

                @php
                    $metChoice = [
                        'value' => 'met',
                        'label' => $missing ? __('activity_requests.add_missing_meeting') : __('notifications.action_register_meeting'),
                        'hint' => '',
                        'submit' => __('activity_requests.record_meeting'),
                        'disabled' => false,
                        'disabledReason' => null,
                        'badge' => null,
                        'secondary' => false,
                    ];
                    $confirmChoice = $missing
                        ? [
                            'value' => 'complete',
                            'label' => __('activity_requests.complete'),
                            'hint' => __('activity_requests.complete_hint'),
                            'submit' => __('activity_requests.complete'),
                            'disabled' => $hasIncomplete,
                            'disabledReason' => $hasIncomplete ? __('activity_requests.complete_locked_hint', ['count' => $incompleteMeetings->count()]) : null,
                            'badge' => $hasIncomplete ? __('activity_requests.complete_locked_badge', ['count' => $incompleteMeetings->count()]) : __('activity_requests.ready_to_confirm'),
                            'secondary' => false,
                        ]
                        : [
                            'value' => 'not_met',
                            'label' => __('notifications.action_report_activity'),
                            'hint' => $notMetHint,
                            'submit' => __('activity_requests.confirm_not_met'),
                            'disabled' => $notMetBlocked,
                            'disabledReason' => $notMetBlocked ? __('activity_requests.conflicting_meeting') : null,
                            'badge' => null,
                            'secondary' => false,
                        ];
                    $notMineChoice = [
                        'value' => 'not_mine',
                        'label' => __('notifications.action_not_mine'),
                        'hint' => __('activity_requests.not_mine_hint'),
                        'submit' => __('activity_requests.confirm_not_mine'),
                        'disabled' => false,
                        'disabledReason' => null,
                        'badge' => null,
                        'secondary' => true,
                    ];

                    $choices = ! $isOpen
                        ? [$metChoice]
                        : ($completeReady
                            ? [$confirmChoice, $metChoice, $notMineChoice]
                            : [$metChoice, $confirmChoice, $notMineChoice]);

                    $defaultChosen = old('answer', $chosen?->value ?? ($completeReady ? 'complete' : null));
                    $optionValues = array_column($untilOptions, 'value');
                    $oldUntilRaw = old('until', $untilOptions[0]['value']);
                    $oldUntil = in_array($oldUntilRaw, $optionValues, true) ? $oldUntilRaw : 'custom';
                    $oldUntilCustom = old('until_custom') ?: ($oldUntil === 'custom' && $oldUntilRaw !== 'custom' ? $oldUntilRaw : '');

                    $replyProps = [
                        'action' => $activityRequest->submitUrl(),
                        'csrf' => csrf_token(),
                        'start' => $since,
                        'end' => $periodEnd,
                        'locale' => app()->getLocale(),
                        'chosen' => $defaultChosen,
                        'choices' => $choices,
                        'refreshUrl' => $hasIncomplete ? $activityRequest->answerUrl() : null,
                        'types' => \App\Enums\MeetingType::toArray(app()->getLocale()),
                        'text' => collect(['met_hint', 'recent_meetings', 'no_recent_meetings', 'same_day_meeting', 'meeting_date', 'meeting_time', 'meeting_type', 'remove_meeting', 'date_hint', 'meeting_time_hint', 'add_meeting', 'recheck_status'])
                            ->mapWithKeys(fn ($key) => [$key => __('activity_requests.'.$key)])->all(),
                        'errors' => collect($errors->messages())->map(fn ($messages) => $messages[0])->all(),
                        'knownMeetings' => $knownMeetings->map($describeMeeting)->values()->all(),
                        'recentMeetings' => $recentMeetings->map($describeMeeting)->values()->all(),
                        'oldMeetings' => old('meetings', []),
                        'until' => [
                            'options' => $untilOptions,
                            'max' => $untilMax,
                            'canExtend' => $untilCanExtend,
                            'nextMeetingDate' => $nextMeetingDate,
                            'plannedMeetingNote' => $nextMeetingDate !== null ? __('activity_requests.until.planned_meeting_note', ['date' => $nextMeetingDate, 'end' => $periodEnd]) : null,
                            'old' => $oldUntil,
                            'oldCustom' => $oldUntilCustom,
                            'text' => collect(['title', 'custom', 'custom_required', 'max_hint'])->mapWithKeys(fn ($key) => [$key => __('activity_requests.until.'.$key)])->all(),
                        ],
                        'translations' => ['Pasirinkti datą' => app()->getLocale() === 'en' ? 'Choose a date' : 'Pasirinkti datą', 'Išvalyti' => app()->getLocale() === 'en' ? 'Clear' : 'Išvalyti'],
                    ];
                @endphp
                <script type="application/json" id="activity-reply-config">@json($replyProps)</script>
                <div id="activity-reply">
                    @if ($errors->any())
                        <ul class="mt-6 border border-destructive/40 p-3 text-sm text-destructive">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @foreach ($choices as $choice)
                        <details class="mt-3 border border-border p-4" @if ($defaultChosen === $choice['value']) open @endif>
                            <summary class="min-h-11 cursor-pointer font-bold focus-visible:outline-2 focus-visible:outline-ring">
                                {{ $choice['label'] }}
                                @if ($choice['badge'] !== null)
                                    <span class="ml-2 text-xs font-normal text-muted-foreground">({{ $choice['badge'] }})</span>
                                @endif
                            </summary>
                            @if ($choice['disabled'])
                                <p class="mt-3 text-sm text-muted-foreground">{{ $choice['disabledReason'] }}</p>
                                @if ($hasIncomplete && $choice['value'] === 'complete')
                                    <a class="mt-3 inline-flex min-h-11 items-center border border-border px-4 text-sm font-medium hover:border-brand" href="{{ $activityRequest->answerUrl() }}">
                                        {{ __('activity_requests.recheck_status') }}
                                    </a>
                                @endif
                            @else
                                <form method="POST" action="{{ $activityRequest->submitUrl() }}" class="mt-3 space-y-3">
                                    @csrf
                                    <input type="hidden" name="answer" value="{{ $choice['value'] }}">
                                    @if ($choice['value'] === 'met')
                                        <p class="text-sm">{{ $recentMeetings->isEmpty() ? __('activity_requests.no_recent_meetings') : __('activity_requests.recent_meetings') }}</p>
                                        <ul class="text-sm">
                                            @foreach ($recentMeetings->map($describeMeeting) as $recent)
                                                <li>{{ $recent['date'] }} · {{ $recent['detail'] }}</li>
                                            @endforeach
                                        </ul>
                                        @foreach (old('meetings', [['date' => '', 'type' => 'in-person', 'time' => '']]) as $index => $row)
                                            <label class="block text-sm">{{ __('activity_requests.meeting_date') }}
                                                <input type="date" name="meetings[{{ $index }}][date]" value="{{ $row['date'] ?? '' }}" min="{{ $since }}" max="{{ $periodEnd }}" required class="{{ $inputClass }}">
                                            </label>
                                            <label class="block text-sm">{{ __('activity_requests.meeting_type') }}
                                                <select name="meetings[{{ $index }}][type]" class="{{ $inputClass }}">
                                                    @foreach ($meetingTypes as $type)
                                                        <option value="{{ $type->value }}" @selected(($row['type'] ?? 'in-person') === $type->value)>{{ $type->label(app()->getLocale()) }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label class="block text-sm">{{ __('activity_requests.meeting_time') }}
                                                <input type="time" step="60" name="meetings[{{ $index }}][time]" value="{{ $row['time'] ?? '' }}" class="{{ $inputClass }}">
                                            </label>
                                        @endforeach
                                        <p class="text-xs text-muted-foreground">{{ __('activity_requests.meeting_time_hint') }}</p>
                                    @else
                                        <p>{{ $choice['hint'] }}</p>
                                        @if ($choice['value'] === 'not_met')
                                            @if ($untilCanExtend)
                                                <fieldset class="space-y-2">
                                                    <legend class="text-sm font-semibold">{{ __('activity_requests.until.title') }}</legend>
                                                    @foreach ($untilOptions as $option)
                                                        <label class="flex min-h-11 items-center gap-3 text-sm">
                                                            <input type="radio" name="until" value="{{ $option['value'] }}" @checked($oldUntil === $option['value'])>
                                                            {{ $option['label'] }}
                                                        </label>
                                                    @endforeach
                                                    <label class="flex min-h-11 items-center gap-3 text-sm">
                                                        <input type="radio" name="until" value="custom" @checked($oldUntil === 'custom')>
                                                        {{ __('activity_requests.until.custom') }}
                                                    </label>
                                                    <input type="date" name="until_custom" value="{{ $oldUntilCustom }}" min="{{ $untilOptions[0]['value'] }}" max="{{ $untilMax }}" aria-label="{{ __('activity_requests.until.custom') }}" class="{{ $inputClass }}">
                                                    <p class="text-xs text-muted-foreground">{{ __('activity_requests.until.max_hint') }}</p>
                                                </fieldset>
                                            @elseif ($nextMeetingDate !== null)
                                                <p class="text-xs text-muted-foreground">{{ __('activity_requests.until.planned_meeting_note', ['date' => $nextMeetingDate, 'end' => $periodEnd]) }}</p>
                                            @endif
                                        @endif
                                    @endif
                                    <button type="submit" class="{{ $buttonClass }} bg-brand-fill text-brand-foreground">{{ $choice['submit'] }}</button>
                                </form>
                            @endif
                        </details>
                    @endforeach
                </div>

                <p class="mt-4 text-xs text-muted-foreground">{{ $answeringAsText }}</p>
            @endif

            @if ($others->isNotEmpty())
                <h2 class="mt-10 text-xs font-bold uppercase tracking-wide text-muted-foreground">{{ __('activity_requests.others_title') }}</h2>
                <ul class="mt-2 divide-y divide-border border-y border-border" data-slot="other-activity-requests">
                    @foreach ($others as $entry)
                        @php
                            $other = $entry['request'];
                        @endphp
                        <li>
                            <a class="flex min-h-12 items-center justify-between gap-3 py-2.5 hover:text-brand" href="{{ $other->answerUrl() }}">
                                <span class="min-w-0">
                                    <span class="block font-medium text-foreground">{{ $other->institution->name }}</span>
                                    <span class="block text-xs text-muted-foreground">
                                        {{ __('activity_requests.campaigns.'.$other->campaign_type->value) }}
                                        · {{ $other->period_start->toDateString() }} – {{ $other->periodEnd()->toDateString() }}
                                        @if ($entry['incompleteCount'] !== null)
                                            · {{ $entry['incompleteCount'] > 0 ? __('activity_requests.complete_locked_badge', ['count' => $entry['incompleteCount']]) : __('activity_requests.ready_to_confirm') }}
                                        @endif
                                    </span>
                                </span>
                                <span aria-hidden="true" class="shrink-0">→</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-muted-foreground">
                @if ($isAuthenticated)
                    <a class="inline-flex min-h-11 items-center underline-offset-4 hover:text-foreground hover:underline" href="{{ route('profile.activityRequests') }}">{{ __('activity_requests.my_requests_link') }}</a>
                @endif
                <a class="inline-flex min-h-11 items-center underline-offset-4 hover:text-foreground hover:underline" href="{{ route('dashboard') }}">{{ __('activity_requests.open_mano') }}</a>
            </div>
        </main>
    </body>
</html>
