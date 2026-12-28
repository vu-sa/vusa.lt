<?php

use App\Enums\CalendarHeroStyleEnum;
use App\Enums\InstitutionScope;
use App\Enums\MeetingKind;
use App\Enums\MeetingType;
use App\Models\Activity;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Duty;
use App\Models\EventType;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Support\MeetingTitle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->first();
    $this->admin = makeAdminUser($this->tenant);
    $this->eventType = EventType::factory()->create();
    // A VU SA body: only those are announced in the calendar, so anything exercising the
    // announcement path has to be one. An institution with no types resolves to external.
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create());

    $this->meeting = Meeting::factory()->create(['start_time' => now()->addWeek()]);
    $this->meeting->institutions()->attach($this->institution);
});

/** A meeting of a body VU SA only delegates into, which it has no standing to announce. */
function externalMeeting(Tenant $tenant): Meeting
{
    $institution = Institution::factory()->for($tenant)->create();
    $institution->types()->attach(InstitutionType::factory()->withGovernanceScope(InstitutionScope::University)->create());

    $meeting = Meeting::factory()->create(['start_time' => now()->addWeek()]);
    $meeting->institutions()->attach($institution);

    return $meeting;
}

test('an external body\'s meeting cannot be announced', function (): void {
    $meeting = externalMeeting($this->tenant);

    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $meeting))
        ->assertStatus(403);

    expect($meeting->fresh()->calendarEvent)->toBeNull();
});

test('an external body\'s meeting cannot adopt an existing event either', function (): void {
    $meeting = externalMeeting($this->tenant);
    $event = Calendar::factory()->for($this->tenant)->create();

    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $meeting), ['calendar_id' => $event->id])
        ->assertStatus(403);

    expect($event->fresh()->meeting_id)->toBeNull();
});

test('announcing a meeting creates a draft event in the institution tenant', function (): void {
    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $this->meeting))
        ->assertRedirect();

    $event = $this->meeting->fresh()->calendarEvent;

    expect($event)->not->toBeNull()
        ->and($event->is_draft)->toBeTrue()
        ->and($event->tenant_id)->toBe($this->tenant->id)
        // A posėdis has no hero photo; the loud variants only look empty.
        ->and($event->hero_style)->toBe(CalendarHeroStyleEnum::MINIMAL)
        ->and($event->date->toDateTimeString())->toBe($this->meeting->start_time->toDateTimeString());
});

test('announcements keep the institution prefix and use the meeting title wording in both locales', function (MeetingType $type, string $lt, string $en): void {
    $this->institution->update([
        'short_name' => ['lt' => 'VU SA Parlamentas', 'en' => 'VU SR Parliament'],
    ]);
    $this->meeting->update(['type' => $type, 'meeting_kind' => MeetingKind::Assembly]);

    asUser($this->admin)->post(route('meetings.calendarEvent.store', $this->meeting))
        ->assertRedirect()->assertSessionHasNoErrors();

    $event = $this->meeting->fresh()->calendarEvent;
    expect($event->getTranslation('title', 'lt'))->toBe($lt)
        ->and($event->getTranslation('title', 'en'))->toBe($en);
})->with([
    'email' => [MeetingType::Email, 'VU SA Parlamentas sprendimas el. paštu', 'VU SR Parliament decision by email'],
    'in person' => [MeetingType::InPerson, 'VU SA Parlamentas susirinkimas', 'VU SR Parliament assembly'],
]);

test('changing a meeting kind or type updates both announcement title translations', function (): void {
    $this->institution->update(['short_name' => ['lt' => 'VU SA Parlamentas', 'en' => 'VU SR Parliament']]);
    $this->meeting->update(['type' => MeetingType::InPerson]);
    asUser($this->admin)->post(route('meetings.calendarEvent.store', $this->meeting))->assertRedirect();
    $event = $this->meeting->fresh()->calendarEvent;

    $this->meeting->update(['meeting_kind' => MeetingKind::Conference]);

    expect($event->fresh()->getTranslations('title'))->toBe([
        'lt' => 'VU SA Parlamentas konferencija',
        'en' => 'VU SR Parliament conference',
    ]);

    $this->meeting->update(['type' => MeetingType::Email]);

    expect($event->fresh()->getTranslations('title'))->toBe([
        'lt' => 'VU SA Parlamentas sprendimas el. paštu',
        'en' => 'VU SR Parliament decision by email',
    ]);
});

test('the calendar form is told which meeting the event announces', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);
    Document::factory()->for($this->institution)->create(['meeting_id' => $this->meeting->id]);
    Document::factory()->pending()->for($this->institution)->create(['meeting_id' => $this->meeting->id]);

    asUser($this->admin)
        ->get(route('calendar.edit', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('meeting.id', $this->meeting->id)
            ->where('meeting.trashed', false)
            ->where('meeting.documents_count', 1)
            ->has('meeting.institution_name'));
});

test('an ordinary calendar event is told about no meeting', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create();

    asUser($this->admin)
        ->get(route('calendar.edit', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('meeting', null));
});

test('a meeting can only be announced once', function (): void {
    asUser($this->admin)->post(route('meetings.calendarEvent.store', $this->meeting));

    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $this->meeting))
        ->assertStatus(409);

    expect(Calendar::where('meeting_id', $this->meeting->id)->count())->toBe(1);
});

test('an existing event can be adopted as the announcement', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create(['date' => $this->meeting->start_time]);

    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $this->meeting), ['calendar_id' => $event->id])
        ->assertRedirect();

    expect($event->fresh()->meeting_id)->toBe($this->meeting->id);
});

test('an adopted event takes the time of the meeting, except a decision by email', function (MeetingType $type, bool $keepsOwnTime): void {
    $start = now()->addWeek()->setTime(15, 0);
    $this->meeting->update(['type' => $type, 'start_time' => $start, 'end_time' => $start->copy()->addHours(2)]);
    $event = Calendar::factory()->for($this->tenant)->create(['date' => $start->copy()->subDay(), 'end_date' => null]);

    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $this->meeting), ['calendar_id' => $event->id])
        ->assertRedirect();

    $expected = $keepsOwnTime ? $start->copy()->subDay() : $start;
    expect($event->fresh()->date->toDateTimeString())->toBe($expected->toDateTimeString());
})->with([
    'in person' => [MeetingType::InPerson, false],
    'email' => [MeetingType::Email, true],
]);

test('calendar rights in another unit do not allow announcing this one', function (): void {
    $other = Tenant::query()->whereKeyNot($this->tenant->id)->first();
    $user = makeUser($other);
    $user->duties->first()->givePermissionTo('calendars.create.padalinys');
    $member = Duty::factory()->for($this->institution)->create();
    $user->duties()->attach($member, ['start_date' => now()->subMonth()]);
    $user = $user->fresh();

    expect($user->can('update', $this->meeting))->toBeTrue()
        ->and($user->can('create', Calendar::class))->toBeTrue();

    asUser($user)->post(route('meetings.calendarEvent.store', $this->meeting))->assertForbidden();

    expect(Calendar::query()->where('meeting_id', $this->meeting->id)->exists())->toBeFalse();
});

test('a joint meeting is announced under its VU SA body, whichever was added first', function (): void {
    $meeting = externalMeeting(Tenant::query()->whereKeyNot($this->tenant->id)->first());
    $external = $meeting->institutions()->sole();
    $meeting->institutions()->updateExistingPivot($external->id, ['created_at' => now()->subDay()]);
    $meeting->institutions()->attach($this->institution, ['created_at' => now()]);
    expect($meeting->fresh()->institutions->first()->is($external))->toBeTrue();

    asUser($this->admin)->post(route('meetings.calendarEvent.store', $meeting))->assertRedirect();

    expect($meeting->fresh()->calendarEvent->tenant_id)->toBe($this->tenant->id);
});

test('an event already spoken for cannot be adopted', function (): void {
    $otherMeeting = Meeting::factory()->create();
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $otherMeeting->id]);

    asUser($this->admin)
        ->post(route('meetings.calendarEvent.store', $this->meeting), ['calendar_id' => $event->id])
        ->assertSessionHasErrors('calendar_id');

    expect($event->fresh()->meeting_id)->toBe($otherMeeting->id);
});

test('a user without meeting update rights cannot announce', function (): void {
    $user = makeUser($this->tenant);

    asUser($user)
        ->post(route('meetings.calendarEvent.store', $this->meeting))
        ->assertStatus(403);

    expect($this->meeting->fresh()->calendarEvent)->toBeNull();
});

test('unlinking keeps the event itself', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);

    asUser($this->admin)
        ->delete(route('meetings.calendarEvent.destroy', $this->meeting))
        ->assertRedirect();

    expect($event->fresh())->not->toBeNull()
        ->and($event->fresh()->meeting_id)->toBeNull();
});

test('moving the meeting moves its announcement', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);

    $newStart = now()->addWeeks(3)->startOfMinute();
    $this->meeting->update(['start_time' => $newStart]);

    expect($event->fresh()->date->toDateTimeString())->toBe($newStart->toDateTimeString());
});

test('an email decision shifts its event by whole days and keeps the voting hours', function (): void {
    $this->meeting->update(['type' => MeetingType::Email, 'start_time' => '2026-10-24 23:59:59']);
    $event = Calendar::factory()->for($this->tenant)->create([
        'meeting_id' => $this->meeting->id, 'date' => '2026-10-22 09:00:00', 'end_date' => '2026-10-24 17:00:00',
    ]);

    $this->meeting->update(['meeting_kind' => MeetingKind::Conference]);
    expect($event->fresh())
        ->date->toDateTimeString()->toBe('2026-10-22 09:00:00')
        ->end_date->toDateTimeString()->toBe('2026-10-24 17:00:00');

    $this->meeting->update(['start_time' => '2026-10-26 23:59:59']);
    expect($event->fresh())
        ->date->toDateTimeString()->toBe('2026-10-24 09:00:00')
        ->end_date->toDateTimeString()->toBe('2026-10-26 17:00:00');
});

test('moving the meeting flushes the calendar caches the event feeds read', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);

    // The event has to be saved through the model, not `$relation->update()`, or Calendar's
    // `saved` hooks never fire and the iCal feed keeps serving the old date.
    $observed = false;
    Calendar::saved(function () use (&$observed): void {
        $observed = true;
    });

    $this->meeting->update(['start_time' => now()->addWeeks(4)->startOfMinute()]);

    expect($observed)->toBeTrue()
        ->and($event->fresh()->date->toDateTimeString())
        ->toBe($this->meeting->fresh()->start_time->toDateTimeString());
});

test('editing the announcement does not move the meeting', function (): void {
    // The meeting owns the timing; the announcement follows it, never the other way round.
    $event = Calendar::factory()->for($this->tenant)->create([
        'meeting_id' => $this->meeting->id,
        'date' => $this->meeting->start_time,
    ]);

    $originalStart = $this->meeting->start_time->toDateTimeString();

    $event->update(['date' => now()->addMonths(2)->startOfMinute()]);

    expect($this->meeting->fresh()->start_time->toDateTimeString())->toBe($originalStart);
});

test('the calendar form cannot move an event that announces a meeting', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create([
        'meeting_id' => $this->meeting->id,
        'date' => $this->meeting->start_time,
    ]);

    asUser($this->admin)->patch(route('calendar.update', $event), [
        'title' => ['lt' => 'Pakeista', 'en' => 'Changed'],
        'permalink' => ['lt' => 'pakeista', 'en' => 'changed'],
        'date' => now()->addMonths(2)->format('Y-m-d H:i:s'),
        'tenant_id' => $this->tenant->id,
        'event_type_id' => $this->eventType->id,
    ])->assertSessionHasNoErrors();

    // The rest of the payload went through, so the date being ignored is the rule working.
    expect($event->fresh()->getTranslation('title', 'lt'))->toBe('Pakeista')
        ->and($event->fresh()->date->toDateTimeString())
        ->toBe($this->meeting->start_time->toDateTimeString());
});

test('an ordinary event can still be moved from the calendar form', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create();
    $newDate = now()->addMonths(2)->startOfMinute();

    asUser($this->admin)->patch(route('calendar.update', $event), [
        'title' => ['lt' => 'Renginys', 'en' => 'Event'],
        'permalink' => ['lt' => 'renginys', 'en' => 'event'],
        'date' => $newDate->format('Y-m-d H:i:s'),
        'tenant_id' => $this->tenant->id,
        'event_type_id' => $this->eventType->id,
    ])->assertSessionHasNoErrors();

    expect($event->fresh()->date->toDateTimeString())->toBe($newDate->toDateTimeString());
});

test('publishing an event does not, by itself, make a VU SA meeting publicly visible', function (): void {
    // Settings-only — see Meeting::isPubliclyVisible(). Publishing the event still shows the
    // agenda inline on the event page (Public\CalendarController::meetingBehind()), but does not open
    // the meeting page/search entry unless the institution's type is on MeetingSettings.
    expect($this->meeting->fresh()->isPubliclyVisible())->toBeFalse();

    $event = Calendar::factory()->for($this->tenant)->create([
        'meeting_id' => $this->meeting->id,
        'is_draft' => true,
    ]);

    expect($this->meeting->fresh()->isPubliclyVisible())->toBeFalse();

    $event->update(['is_draft' => false]);

    expect($this->meeting->fresh()->isPubliclyVisible())->toBeFalse();
});

test('the admin meeting page renders the linked event and the documents tab', function (): void {
    Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);
    Document::factory()->for($this->institution)->create(['meeting_id' => $this->meeting->id]);

    asUser($this->admin)
        ->get(route('meetings.show', $this->meeting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Representation/ShowMeeting')
            ->where('meeting.has_calendar_event', true)
            ->missing('meeting.calendar_event')
            ->reloadOnly('documents', fn (Assert $page) => $page
                ->has('documents', 1)
            )
            ->where('governanceScope', InstitutionScope::Vusa->value));
});

test('meeting_id cannot be set through the ordinary calendar form', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create();

    asUser($this->admin)->patch(route('calendar.update', $event), [
        'title' => ['lt' => 'Pakeista', 'en' => 'Changed'],
        'permalink' => ['lt' => 'pakeista', 'en' => 'changed'],
        'date' => now()->addDay()->format('Y-m-d H:i:s'),
        'tenant_id' => $this->tenant->id,
        'event_type_id' => $this->eventType->id,
        'meeting_id' => $this->meeting->id,
    ])->assertSessionHasNoErrors();

    // The rest of the payload went through, so the omission is the rule doing its job.
    expect($event->fresh()->getTranslation('title', 'lt'))->toBe('Pakeista')
        ->and($event->fresh()->meeting_id)->toBeNull();
});

describe('linking a meeting while creating an event', function (): void {
    beforeEach(function (): void {
        $this->payload = fn (Meeting $meeting): array => [
            'title' => ['lt' => 'Parlamento posėdis', 'en' => ''],
            'description' => ['lt' => 'Aprašymas', 'en' => ''],
            'date' => '2020-01-01 10:00:00',
            'end_date' => '2020-01-02 10:00:00',
            'tenant_id' => $this->tenant->id,
            'meeting_id' => $meeting->id,
        ];
    });

    test('the event announces the meeting and takes its time', function (): void {
        $this->meeting->update(['end_time' => $this->meeting->start_time->copy()->addHours(2)]);

        asUser($this->admin)->post(route('calendar.store'), ($this->payload)($this->meeting))
            ->assertRedirect()->assertSessionHasNoErrors();

        $event = $this->meeting->fresh()->calendarEvent;

        expect($event)->not->toBeNull()
            ->and($event->date->equalTo($this->meeting->fresh()->start_time))->toBeTrue()
            ->and($event->end_date->equalTo($this->meeting->fresh()->end_time))->toBeTrue();
    });

    test('refuses an external body\'s meeting', function (): void {
        asUser($this->admin)->post(route('calendar.store'), ($this->payload)(externalMeeting($this->tenant)))
            ->assertSessionHasErrors(['meeting_id' => __('meetings.announce.external_not_allowed')]);
    });

    test('refuses a meeting that already has an event', function (): void {
        Calendar::factory()->for($this->tenant)->create(['meeting_id' => $this->meeting->id]);

        asUser($this->admin)->post(route('calendar.store'), ($this->payload)($this->meeting))
            ->assertSessionHasErrors(['meeting_id' => __('meetings.announce.already_announced')]);
    });

    test('refuses a meeting the user may not change', function (): void {
        $user = makeUser($this->tenant);
        $user->givePermissionTo('calendars.create.padalinys');

        asUser($user)->post(route('calendar.store'), ($this->payload)($this->meeting))
            ->assertSessionHasErrors(['meeting_id' => __('meetings.announce.link_unavailable')]);

        expect($this->meeting->fresh()->calendarEvent)->toBeNull();
    });
});

describe('change history', function (): void {
    beforeEach(function (): void {
        $this->history = fn (string $type, Calendar|Meeting $record): array => asUser($this->admin)
            ->getJson(route('api.v1.admin.activityLog.index', ['subjectType' => $type, 'subjectId' => $record->id]))
            ->assertOk()->json('data');
        $this->meetingLabel = fn (): string => MeetingTitle::for($this->meeting, 'lt')." ({$this->institution->name})";
        // The meeting's own history, as [event title, 'attached'|'detached'], oldest first.
        $this->links = fn (): array => Activity::forSubject($this->meeting)->forEvent('relation_updated')->oldest('id')->get()
            ->where('properties.relation', 'calendar_event')
            ->map(fn (Activity $entry): array => $entry->properties['attached'] !== []
                ? [$entry->properties['attached'][0]['label'], 'attached']
                : [$entry->properties['detached'][0]['label'], 'detached'])
            ->values()->all();
    });

    test('an announcement names its meeting, and the meeting names the event', function (): void {
        asUser($this->admin)->post(route('meetings.calendarEvent.store', $this->meeting))->assertRedirect();
        $event = $this->meeting->fresh()->calendarEvent;

        $onEvent = collect(($this->history)('calendar', $event))->firstWhere('event', 'relation_updated');
        $onMeeting = collect(($this->history)('meeting', $this->meeting))->firstWhere('relation_change.relation', 'calendar_event');

        expect($onEvent['relation_change'])->toMatchArray(['label' => 'Posėdis', 'attached' => [['id' => $this->meeting->id, 'label' => ($this->meetingLabel)()]]])
            ->and($onMeeting['relation_change'])->toMatchArray(['label' => 'Renginys kalendoriuje', 'attached' => [['id' => (string) $event->id, 'label' => $event->title]]])
            ->and($onMeeting['causer']['id'])->toBe((string) $this->admin->id);
    });

    test('linking and unlinking an existing event shows in both histories', function (): void {
        $event = Calendar::factory()->for($this->tenant)->create(['title' => ['lt' => 'Renginys', 'en' => 'Event']]);

        asUser($this->admin)->post(route('meetings.calendarEvent.store', $this->meeting), ['calendar_id' => $event->id])->assertRedirect();
        asUser($this->admin)->delete(route('meetings.calendarEvent.destroy', $this->meeting))->assertRedirect();

        $changes = collect(($this->history)('calendar', $event))->pluck('changes')->flatten(1)->where('key', 'meeting_id')->values();

        expect(($this->links)())->toBe([['Renginys', 'attached'], ['Renginys', 'detached']])
            ->and($changes->map(fn (array $change): array => [$change['old_display'], $change['new_display']])->all())
            ->toBe([[($this->meetingLabel)(), null], [null, ($this->meetingLabel)()]]);
    });

    test('deleting, restoring and purging a linked event is recorded once each', function (): void {
        $event = Calendar::factory()->for($this->tenant)->create(['title' => ['lt' => 'Renginys', 'en' => 'Event'], 'meeting_id' => $this->meeting->id]);

        $event->delete();
        $event->restore();
        $event->delete();
        $event->forceDelete();

        expect(array_column(($this->links)(), 1))->toBe(['attached', 'detached', 'attached', 'detached']);
    });

    test('an edited description shows its text in the edited language', function (): void {
        $event = Calendar::factory()->for($this->tenant)->create(['description' => ['lt' => '<p>Tekstas</p>', 'en' => '<p>Old text</p>']]);

        $event->setTranslation('description', 'en', '<p>New text</p>')->save();

        $change = collect(($this->history)('calendar', $event))->pluck('changes')->flatten(1)->sole();
        expect($change)->toMatchArray(['key' => 'description.en', 'label' => 'Aprašymas (EN)', 'type' => 'diff', 'old_display' => 'Old text', 'new_display' => 'New text']);
    });
});
