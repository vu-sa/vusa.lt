<?php

use App\Enums\AgendaItemType;
use App\Enums\InstitutionScope;
use App\Enums\ResponsibilityPurpose;
use App\Models\Calendar;
use App\Models\Document;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Settings\MeetingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();

    $this->vusaType = InstitutionType::factory()->withGovernanceScope(InstitutionScope::Vusa)->create();
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->institution->types()->attach($this->vusaType);

    $this->meeting = Meeting::factory()->create(['start_time' => now()->addDays(3)]);
    $this->meeting->institutions()->attach($this->institution);

    AgendaItem::factory()->for($this->meeting)->create([
        'title' => 'Dėl VU SA veiklos plano',
        'order' => 1,
        'type' => AgendaItemType::Voting->value,
        'start_time' => '18:30',
    ]);
});

function publicMeetingUrl(Meeting $meeting): string
{
    return route('publicMeetings.show', [
        'subdomain' => 'www',
        'lang' => 'lt',
        'meetingsString' => 'posedziai',
        'meeting' => $meeting->id,
    ]);
}

function publishEventFor(Meeting $meeting, Tenant $tenant): Calendar
{
    return Calendar::factory()->for($tenant)->create([
        'meeting_id' => $meeting->id,
        'is_draft' => false,
        'date' => $meeting->start_time,
    ]);
}

function meetingCalendarEventUrl(Calendar $calendar): string
{
    return route('calendar.show', [
        'subdomain' => 'www',
        'lang' => 'lt',
        'year' => $calendar->date->format('Y'),
        'permalink' => $calendar->getTranslation('permalink', 'lt'),
    ]);
}

test('a VU SA meeting is not public on its own', function (): void {
    $this->get(publicMeetingUrl($this->meeting))->assertNotFound();
});

test('a draft announcement does not publish the meeting', function (): void {
    Calendar::factory()->for($this->tenant)->create([
        'meeting_id' => $this->meeting->id,
        'is_draft' => true,
    ]);

    $this->get(publicMeetingUrl($this->meeting))->assertNotFound();
});

test('a published announcement does not, by itself, open the meeting page — settings-only', function (): void {
    publishEventFor($this->meeting, $this->tenant);

    $this->get(publicMeetingUrl($this->meeting))->assertNotFound();
});

test('the meeting stays public through the type list even without an announcement', function (): void {
    app(MeetingSettings::class)->fill([
        'public_meeting_institution_type_ids' => [$this->vusaType->id],
    ])->save();

    $this->get(publicMeetingUrl($this->meeting))->assertOk();
});

test('the public meeting page sends only a name and photo per representative', function (): void {
    app(MeetingSettings::class)->fill([
        'public_meeting_institution_type_ids' => [$this->vusaType->id],
    ])->save();
    $duty = Duty::factory()->for($this->institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $representative = User::factory()->create(['phone' => '+37060000000', 'profile_photo_path' => null]);
    $representative->duties()->attach($duty, [
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => null,
        'additional_email' => 'asmeninis@example.com',
    ]);

    $this->get(publicMeetingUrl($this->meeting))
        ->assertOk()
        ->assertDontSee($representative->email)
        ->assertDontSee('asmeninis@example.com')
        ->assertDontSee('+37060000000')
        ->assertInertia(fn (Assert $page) => $page
            ->has('representatives', 1)
            ->has('representatives.0', fn (Assert $row) => $row
                ->where('id', $representative->id)
                ->where('name', $representative->name)
                ->where('profile_photo_path', null))
            ->has('institution', fn (Assert $institution) => $institution
                ->where('id', $this->institution->id)
                ->whereType('name', 'string')));
});

test('a joint meeting links to previous and next meetings of the institution that makes it public', function (): void {
    app(MeetingSettings::class)->fill([
        'public_meeting_institution_type_ids' => [$this->vusaType->id],
    ])->save();
    $privateBody = Institution::factory()->for($this->tenant)->create();
    $jointMeeting = Meeting::factory()->create(['start_time' => now()->addDays(10)]);
    $jointMeeting->institutions()->attach($privateBody, ['created_at' => now()->subMinute()]);
    $jointMeeting->institutions()->attach($this->institution, ['created_at' => now()]);
    Meeting::factory()->create(['start_time' => now()->addDays(5)])->institutions()->attach($privateBody);

    $this->get(publicMeetingUrl($jointMeeting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('institution.id', $this->institution->id)
            ->where('previousMeeting.id', $this->meeting->id));
});

test('published documents reach the public meeting page, unshared ones do not', function (): void {
    app(MeetingSettings::class)->fill([
        'public_meeting_institution_type_ids' => [$this->vusaType->id],
    ])->save();

    Document::factory()->for($this->institution)->create([
        'meeting_id' => $this->meeting->id,
        'title' => 'VU SA Parlamento protokolas',
        'anonymous_url' => 'https://example.test/protokolas.pdf',
    ]);

    Document::factory()->for($this->institution)->create([
        'meeting_id' => $this->meeting->id,
        'title' => 'Neviešintas priedas',
        'anonymous_url' => null,
    ]);

    $this->get(publicMeetingUrl($this->meeting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('documents', 1)
            ->where('documents.0.title', 'VU SA Parlamento protokolas'));
});

test('the calendar event page carries the meeting agenda regardless of settings, but hides the meeting-page link', function (): void {
    $event = publishEventFor($this->meeting, $this->tenant);

    Document::factory()->for($this->institution)->create([
        'meeting_id' => $this->meeting->id,
        'anonymous_url' => 'https://example.test/nutarimas.pdf',
    ]);

    $this->get(meetingCalendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/CalendarEvent')
            ->has('meeting.agenda_items', 1)
            ->has('meeting.documents', 1)
            ->where('meeting.requires_student_perspective', false)
            // VU SA's own type is not on the settings list, so the meeting page/search entry
            // stay unreachable even though the announcement itself is public.
            ->where('meeting.is_publicly_visible', false));
});

test('the calendar event page links to the meeting page once settings make it reachable', function (): void {
    app(MeetingSettings::class)->fill([
        'public_meeting_institution_type_ids' => [$this->vusaType->id],
    ])->save();

    $event = publishEventFor($this->meeting, $this->tenant);

    $this->get(meetingCalendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('meeting.is_publicly_visible', true));
});

test('the calendar event page sends only the public shape of its meeting', function (): void {
    $event = publishEventFor($this->meeting, $this->tenant);
    $item = $this->meeting->agendaItems()->firstOrFail();
    Vote::factory()->for($item, 'agendaItem')->create(['note' => 'Vidinė sekretoriaus pastaba']);

    $this->get(meetingCalendarEventUrl($event))
        ->assertOk()
        ->assertDontSee('Vidinė sekretoriaus pastaba')
        ->assertDontSee(trim((string) json_encode('Vidinė sekretoriaus pastaba'), '"'), false)
        ->assertInertia(fn (Assert $page) => $page
            ->has('meeting.agenda_items', 1)
            ->where('event.id', $event->id)
            ->has('event.tenant')
            ->missing('event.meeting')
            ->missing('event.meeting_id'));
});

test('an ordinary event carries no meeting', function (): void {
    $event = Calendar::factory()->for($this->tenant)->create(['is_draft' => false]);

    $this->get(meetingCalendarEventUrl($event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('meeting', null));
});

test('the public meeting page sends representatives as name and photo only', function (): void {
    app(MeetingSettings::class)->fill([
        'public_meeting_institution_type_ids' => [$this->vusaType->id],
    ])->save();
    $duty = Duty::factory()->for($this->institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    $representative = User::factory()->create(['email' => 'rep@example.com', 'phone' => '+37060000001']);
    $representative->duties()->attach($duty, ['start_date' => now()->subMonth(), 'end_date' => null]);

    $this->get(publicMeetingUrl($this->meeting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('institution', fn (Assert $institution) => $institution
                ->where('id', (string) $this->institution->id)
                ->where('name', $this->institution->name))
            ->has('representatives', 1, fn (Assert $person) => $person
                ->where('id', (string) $representative->id)
                ->where('name', $representative->name)
                ->whereType('profile_photo_path', 'string|null')));
});
