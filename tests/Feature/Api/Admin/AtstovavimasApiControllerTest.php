<?php

use App\Actions\ForgetUserAccess;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\InstitutionActivityStatus;
use App\Enums\ResponsibilityPurpose;
use App\Models\Cadence;
use App\Models\Calendar;
use App\Models\Duty;
use App\Models\FileableFile;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\InstitutionCheckIn;
use App\Models\InstitutionLink;
use App\Models\InstitutionSecretary;
use App\Models\InstitutionStatusSnapshot;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Pivots\Dutiable;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Vote;
use App\Services\AtstovavimasDashboardService;
use App\Services\InstitutionActivityStatusService;
use App\Services\InstitutionStatusSnapshotService;
use App\Settings\MeetingSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = makeAdminUser(Tenant::query()->first());
    $this->tenant = Tenant::factory()->create(['type' => 'padalinys']);
    $this->institution = Institution::factory()->for($this->tenant)->create([
        'name' => ['lt' => 'Tiesioginė institucija', 'en' => 'Direct institution'],
    ]);
});

describe('representative meetings window', function (): void {
    test('a plain representative gets windowed meetings for their own and outgoing related institutions', function (): void {
        $this->travelTo('2026-11-21 12:00:00');
        $rep = makeUser(Tenant::query()->first());
        $own = $rep->current_duties()->first()->institution;
        InstitutionLink::factory()->create([
            'source_institution_id' => $own->id,
            'target_institution_id' => $this->institution->id,
        ]);
        $meeting = Meeting::factory()->hasAttached($own)->create(['start_time' => '2026-11-01 00:00:00']);
        $relatedMeeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => '2026-11-30 23:59:59']);
        Meeting::factory()->hasAttached($own)->create(['start_time' => '2025-11-20 09:00:00']);
        FileableFile::factory()->for($meeting, 'fileable')->report()->create();
        FileableFile::factory()->for($meeting, 'fileable')->protocol()->create();
        Calendar::factory()->for($own->tenant)->create(['meeting_id' => $meeting->id, 'is_draft' => true]);
        $items = AgendaItem::factory()->for($meeting)->voting()->count(5)->sequentialOrder()->create();
        foreach ($items as $item) {
            Vote::factory()->for($item, 'agendaItem')->consensus()->create();
        }

        $response = asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings', [
            'institution_ids' => [strtoupper($own->id), $this->institution->id],
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertOk()->assertJsonCount(2, 'data');

        $meetings = collect($response->json('data'))->keyBy('id');
        expect($meetings[$meeting->id])
            ->not->toHaveKey('agenda_items')
            ->toMatchArray([
                'institution_id' => $own->id,
                'completion_status' => 'complete',
                'has_report' => true,
                'has_protocol' => true,
                'has_calendar_event' => true,
                'calendar_event_is_draft' => true,
                'agenda_items_count' => 5,
            ])
            ->and($meetings[$relatedMeeting->id]['institution_id'])->toBe($this->institution->id);

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
            'meeting' => $meeting->id,
            'institution_id' => strtoupper($own->id),
        ]))->assertOk()
            ->assertJsonPath('data.agenda_items_count', 5)
            ->assertJsonCount(4, 'data.agenda_items')
            ->assertJsonPath('data.agenda_items.0.votes', [
                ['student_vote' => 'positive', 'decision' => 'positive', 'is_consensus' => true],
            ]);
    });

    test('a plain representative receives 403 for a selection that includes an unrelated public institution', function (): void {
        $rep = makeUser($this->tenant);
        $own = $rep->current_duties()->first()->institution;
        $unrelated = Institution::factory()->for($own->tenant)->create();
        $type = InstitutionType::factory()->create();
        $unrelated->types()->attach($type);
        $settings = app(MeetingSettings::class);
        $settings->public_meeting_institution_type_ids = [$type->id];
        $settings->save();

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings', [
            'institution_ids' => [$own->id, $unrelated->id],
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertForbidden();
    });

    test('a secretary-only nomination gives 403 for meetings of an outgoing linked institution', function (): void {
        $secretary = User::factory()->create();
        $source = Institution::factory()->for($this->tenant)->create();
        $cadence = Cadence::factory()->current()->for($source)->create();
        InstitutionSecretary::create([
            'institution_id' => $source->id,
            'cadence_id' => $cadence->id,
            'user_id' => $secretary->id,
        ]);
        InstitutionLink::factory()->create([
            'source_institution_id' => $source->id,
            'target_institution_id' => $this->institution->id,
        ]);
        Meeting::factory()->hasAttached($this->institution)->create(['start_time' => '2026-11-20 09:00:00']);

        asUser($secretary)->getJson(route('api.v1.admin.atstovavimas.meetings', [
            'institution_ids' => [$this->institution->id],
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertForbidden();
    });

    test('an incoming-only link to a non-public institution gives meeting anchors and file flags without an agenda', function (): void {
        $rep = makeUser($this->tenant);
        $own = $rep->current_duties()->first()->institution;
        InstitutionLink::factory()->create([
            'source_institution_id' => $this->institution->id,
            'target_institution_id' => $own->id,
        ]);
        $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => '2026-11-20 09:00:00']);
        AgendaItem::factory()->for($meeting)->create();
        FileableFile::factory()->for($meeting, 'fileable')->report()->create();

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings', [
            'institution_ids' => [$this->institution->id],
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertOk()
            ->assertJsonPath('data.0.id', $meeting->id)
            ->assertJsonPath('data.0.authorized', false)
            ->assertJsonPath('data.0.has_report', true)
            ->assertJsonPath('data.0.completion_status', null)
            ->assertJsonMissingPath('data.0.agenda_items')
            ->assertJsonPath('data.0.agenda_items_count', 0);

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
            'meeting' => $meeting->id,
            'institution_id' => $this->institution->id,
        ]))->assertOk()->assertJsonPath('data', ['agenda_items' => [], 'agenda_items_count' => 0]);
    });

    test('an incoming-only link to a public institution gives a plain rep the agenda with private items redacted', function (): void {
        $rep = makeUser($this->tenant);
        $own = $rep->current_duties()->first()->institution;
        InstitutionLink::factory()->create([
            'source_institution_id' => $this->institution->id,
            'target_institution_id' => $own->id,
            'mutual' => false,
        ]);
        $type = InstitutionType::factory()->create();
        $this->institution->types()->attach($type);
        $settings = app(MeetingSettings::class);
        $settings->public_meeting_institution_type_ids = [$type->id];
        $settings->save();
        $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => '2026-11-20 09:00:00']);
        FileableFile::factory()->for($meeting, 'fileable')->report()->create();
        Calendar::factory()->for($this->tenant)->create(['meeting_id' => $meeting->id, 'is_draft' => true]);
        $publicItem = AgendaItem::factory()->for($meeting)->voting()->create(['order' => 1]);
        Vote::factory()->for($publicItem, 'agendaItem')->positive()->create();
        $privateItem = AgendaItem::factory()->for($meeting)->voting()->create([
            'order' => 2,
            'is_private' => true,
            'title' => ['lt' => 'Slaptas klausimas', 'en' => 'Private item'],
            'public_title' => 'Uždaras klausimas',
        ]);
        Vote::factory()->for($privateItem, 'agendaItem')->negative()->create();

        $meeting = $meeting->fresh();
        expect($rep->can('viewSummary', $meeting))->toBeTrue()
            ->and($rep->can('view', $meeting))->toBeFalse();

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings', [
            'institution_ids' => [$this->institution->id],
            'from' => '2026-11-01',
            'to' => '2026-11-30',
        ]))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $meeting->id)
            ->assertJsonMissingPath('data.0.authorized')
            ->assertJsonPath('data.0.agenda_items_count', 2)
            ->assertJsonPath('data.0.completion_status', null)
            ->assertJsonPath('data.0.vote_alignment_status', null)
            ->assertJsonPath('data.0.has_report', false)
            ->assertJsonPath('data.0.has_calendar_event', false);

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
            'meeting' => $meeting->id,
            'institution_id' => $this->institution->id,
        ]))->assertOk()
            ->assertJsonPath('data.agenda_items_count', 2)
            ->assertJsonCount(2, 'data.agenda_items')
            ->assertJsonPath('data.agenda_items.0.id', $publicItem->id)
            ->assertJsonPath('data.agenda_items.0.votes', [
                ['student_vote' => 'positive', 'decision' => 'positive', 'is_consensus' => false],
            ])
            ->assertJsonPath('data.agenda_items.1.id', $privateItem->id)
            ->assertJsonPath('data.agenda_items.1.title', 'Uždaras klausimas')
            ->assertJsonPath('data.agenda_items.1.is_redacted', true)
            ->assertJsonMissingPath('data.agenda_items.1.votes');
    });

    test('the meetings window requires authentication', function (): void {
        $this->getJson(route('api.v1.admin.atstovavimas.meetings'))->assertUnauthorized();
    });

    test('the meetings window rejects a range over 24 months', function (): void {
        $rep = makeUser($this->tenant);
        $own = $rep->current_duties()->first()->institution;

        asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings', [
            'institution_ids' => [$own->id],
            'from' => '2023-01-01',
            'to' => '2026-01-01',
        ]))->assertUnprocessable()->assertJsonValidationErrors('to');
    });
});

test('the agenda endpoint denies institutions outside the selected Gantt scope', function (bool $useTenantScope): void {
    $rep = makeUser($this->tenant);
    $meeting = Meeting::factory()->hasAttached($this->institution)->create();
    $params = ['meeting' => $meeting->id, 'institution_id' => $this->institution->id];
    if ($useTenantScope) {
        $params['tenant_ids'] = [$this->tenant->id];
    }

    asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', $params))->assertForbidden();
})->with(['representative dashboard' => [false], 'tenant Gantt' => [true]]);

test('the agenda endpoint returns 404 when the meeting is not attached to the requested institution', function (): void {
    $rep = makeUser($this->tenant);
    $own = $rep->current_duties()->first()->institution;
    $meeting = Meeting::factory()->hasAttached($this->institution)->create();

    asUser($rep)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
        'meeting' => $meeting->id,
        'institution_id' => $own->id,
    ]))->assertNotFound();
});

test('the agenda endpoint returns 422 for an associative tenant selection with dotted keys', function (): void {
    $rep = makeUser($this->tenant);
    $institution = $rep->current_duties()->first()->institution;
    $meeting = Meeting::factory()->hasAttached($institution)->create();
    $url = route('api.v1.admin.atstovavimas.meetings.agenda', [
        'meeting' => $meeting->id,
        'institution_id' => $institution->id,
    ]);

    asUser($rep)->getJson($url.'&tenant_ids[a]='.$this->tenant->id.'&tenant_ids[a.b]=x')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('tenant_ids');
});

test('a secretary-only nomination does not grant tenant Gantt access to an outgoing linked institution', function (): void {
    $secretary = User::factory()->create();
    $source = $this->institution;
    $target = Institution::factory()->for($this->tenant)->create();
    $cadence = Cadence::factory()->current()->for($source)->create();
    InstitutionSecretary::create([
        'institution_id' => $source->id,
        'cadence_id' => $cadence->id,
        'user_id' => $secretary->id,
    ]);
    InstitutionLink::factory()->create(['source_institution_id' => $source->id, 'target_institution_id' => $target->id]);
    $ownMeeting = Meeting::factory()->hasAttached($source)->create(['start_time' => now()->subDay()]);
    $linkedMeeting = Meeting::factory()->hasAttached($target)->create(['start_time' => now()->subDay()]);
    $tenantIds = [$this->tenant->id];

    asUser($secretary)->getJson(route('api.v1.admin.visak.gantt', ['tenant_ids' => $tenantIds]))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $source->id);
    asUser($secretary)->getJson(route('api.v1.admin.visak.meetings', [
        'tenant_ids' => $tenantIds,
        'from' => now()->subWeek()->toDateString(),
        'until' => now()->toDateString(),
    ]))->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ownMeeting->id)
        ->assertJsonPath('data.0.completion_status', 'no_items');
    asUser($secretary)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
        'meeting' => $linkedMeeting->id,
        'institution_id' => $target->id,
        'tenant_ids' => $tenantIds,
    ]))->assertForbidden();
});

test('timeline requires an authenticated user', function (): void {
    $this->getJson(route('api.v1.admin.visak.timeline', [
        'tenant_ids' => [$this->tenant->id],
    ]))->assertUnauthorized();
});

test('timeline rejects tenants outside the visible scope', function (): void {
    $user = makeUser(Tenant::factory()->create(['type' => 'padalinys']));

    asUser($user)
        ->getJson(route('api.v1.admin.visak.timeline', [
            'tenant_ids' => [$this->tenant->id],
        ]))
        ->assertForbidden();
});

test('recently ended check-ins have their own summary bucket and indexed status', function (): void {
    $this->travelTo('2026-11-20 12:00:00');
    $this->institution->update(['meeting_periodicity_days' => 30]);
    InstitutionCheckIn::factory()->for($this->institution)->create(['start_date' => '2026-09-01', 'end_date' => '2026-11-17']);

    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline', ['tenant_ids' => [$this->tenant->id]]))
        ->assertOk()
        ->assertJsonPath('data.institutions.0.activity_status.status', 'recent_check_in')
        ->assertJsonPath('data.institution_summary.recent_check_in', 1)
        ->assertJsonPath('data.institution_summary.needs_attention', 0)
        ->assertJsonPath('data.institution_summary.current', 0)
        ->assertJsonPath('data.institution_summary.all', 1);

    expect($this->institution->fresh()->toSearchableArray()['activity_status'])->toBe('recent_check_in');
});

test('timeline returns direct institutions with summaries but no meetings or relations', function (): void {
    $relatedTenant = Tenant::factory()->create(['type' => 'padalinys']);
    $relatedInstitution = Institution::factory()->for($relatedTenant)->create([
        'name' => ['lt' => 'Susijusi institucija', 'en' => 'Related institution'],
    ]);

    InstitutionLink::factory()->create(['source_institution_id' => $this->institution->id, 'target_institution_id' => $relatedInstitution->id]);

    Duty::factory()->for($this->institution)->create()->users()->attach($this->admin, ['start_date' => now()->subYear()]);
    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(10)]);
    $meeting->institutions()->attach($this->institution->id);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline', [
            'tenant_ids' => [$this->tenant->id],
        ]))
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.institution_summary.all', 1)
        ->assertJsonPath('data.institutions.0.id', $this->institution->id);

    $data = $response->json('data');

    // Tenant timelines are direct-only: relationships are not resolved
    expect($data)->not->toHaveKey('related_institutions');

    // Meetings are served by the windowed meetings endpoint, not the timeline
    $institution = $data['institutions'][0];
    expect($institution)->not->toHaveKeys(['meetings', 'duties'])
        ->toHaveKeys(['activity_status', 'check_ins', 'tenant']);

    // Summaries remain fully populated
    expect($data['institution_summary'])->toHaveKeys(['all', 'needs_attention', 'overdue', 'approaching', 'no_activity', 'current']);
    expect($data['representative_activity']['stats'])->toHaveKeys(['total', 'activeToday', 'activeLast7Days', 'activeLast30Days', 'neverLoggedIn']);
});

test('status history requires an authenticated user', function (): void {
    $this->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        'from' => today()->toDateString(),
        'to' => today()->toDateString(),
    ]))->assertUnauthorized();
});

test('status history rejects tenants outside the visible scope', function (): void {
    $user = makeUser(Tenant::factory()->create(['type' => 'padalinys']));
    $user->givePermissionTo('institutions.read.padalinys');

    asUser($user)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id],
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertForbidden();
});

test('global readers can filter status history and the institutions list by direct institution types', function (): void {
    $selected = InstitutionType::factory()->create();
    $alsoSelected = InstitutionType::factory()->create();
    $this->institution->types()->attach([$selected->id, $alsoSelected->id]);
    $other = Institution::factory()->for($this->tenant)->create();
    $other->types()->attach(InstitutionType::factory()->create());

    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        'institution_type_ids' => [$selected->id, $alsoSelected->id],
        'from' => today()->subDays(6)->toDateString(),
        'to' => today()->toDateString(),
    ]))->assertOk()
        ->assertJsonCount(7, 'data.points')
        ->assertJsonPath('data.points.0.reconstructed', true)
        ->assertJsonPath('data.points.6.all', 1);

    asUser($this->admin)->get(route('institutions.index', [
        'attention' => 1,
        'attention_tenants' => (string) $this->tenant->id,
        'attention_types' => $selected->id.','.$alsoSelected->id,
    ]))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('attentionInstitutionIds', [$this->institution->id]));
});

test('unit-scoped readers can list institutions needing attention only within their approved units', function (): void {
    $reader = makeUser($this->tenant);
    $reader->givePermissionTo('institutions.read.padalinys');
    $type = InstitutionType::factory()->create();
    $this->institution->types()->attach($type);
    $allowed = ['attention' => 1, 'attention_tenants' => (string) $this->tenant->id];

    $dashboardRows = asUser($reader)->getJson(route('api.v1.admin.visak.timeline', [
        'tenant_ids' => [$this->tenant->id],
    ]))->assertOk()->json('data.institutions');
    $expectedIds = collect($dashboardRows)->where('in_summary', true)->where('activity_status.requires_action', true)->pluck('id')->sort()->values()->all();
    expect($expectedIds)->toContain($this->institution->id);

    asUser($reader)->get(route('institutions.index', $allowed))->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('attentionInstitutionIds', fn ($ids) => collect($ids)->sort()->values()->all() === $expectedIds));
    asUser($reader)->get(route('institutions.index', [...$allowed, 'attention_types' => (string) $type->id]))->assertForbidden();
    asUser($reader)->get(route('institutions.index', [...$allowed, 'attention_tenants' => (string) Tenant::factory()->create()->id]))->assertForbidden();
    asUser($reader)->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        'institution_type_ids' => [$type->id],
        'from' => today()->subDays(6)->toDateString(),
        'to' => today()->toDateString(),
    ]))->assertForbidden();
});

test('status history validates its inclusive period', function (array $period, array $errors): void {
    $this->travelTo('2026-10-25 12:00:00');

    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        ...$period,
    ]))->assertUnprocessable()->assertJsonValidationErrors($errors);
})->with([
    'missing dates' => [[], ['from', 'to']],
    'inverted period' => [['from' => '2026-10-25', 'to' => '2026-10-24'], ['to']],
    '367 days' => [['from' => '2025-10-24', 'to' => '2026-10-25'], ['to']],
    'future start' => [['from' => '2026-10-26', 'to' => '2026-10-27'], ['from']],
]);

test('status history clamps a future end to today', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-24 22:30:00', 'UTC'));
    InstitutionStatusSnapshot::factory()->for($this->tenant)->create(['taken_on' => '2026-10-24']);

    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        'from' => '2026-10-24',
        'to' => '2026-11-01',
    ]))->assertOk()
        ->assertJsonCount(2, 'data.points')
        ->assertJsonPath('data.points.0.date', '2026-10-24')
        ->assertJsonPath('data.points.1.date', '2026-10-25')
        ->assertJsonPath('data.pending', false);
});

test('finished periods contain only their stored days even after another period is cached', function (): void {
    $this->travelTo('2026-10-27 12:00:00');
    foreach (['2026-10-24', '2026-10-25', '2026-10-26'] as $date) {
        InstitutionStatusSnapshot::factory()->for($this->tenant)->create(['taken_on' => $date, 'all' => 4]);
    }

    $history = fn (string $from, string $to) => asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        'from' => $from,
        'to' => $to,
    ]));

    $history('2026-10-24', '2026-10-27')->assertOk()->assertJsonCount(4, 'data.points');
    $history('2026-10-24', '2026-10-26')->assertOk()
        ->assertJsonCount(3, 'data.points')
        ->assertJsonPath('data.points.0.date', '2026-10-24')
        ->assertJsonPath('data.points.1.date', '2026-10-25')
        ->assertJsonPath('data.points.2.date', '2026-10-26')
        ->assertJsonPath('data.points.2.all', 4)
        ->assertJsonPath('data.pending', false);
    $history('2026-10-26', '2026-10-26')->assertOk()->assertJsonCount(1, 'data.points')
        ->assertJsonPath('data.points.0.date', '2026-10-26');
});

test('today-only history uses yesterdays snapshot for live transitions', function (): void {
    $this->travelTo('2026-10-25 12:00:00');
    InstitutionStatusSnapshot::factory()->for($this->tenant)->create([
        'taken_on' => '2026-10-24',
        'institution_statuses' => [$this->institution->id => InstitutionActivityStatus::Healthy->value],
    ]);

    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', [
        'tenant_ids' => [$this->tenant->id],
        'from' => '2026-10-25',
        'to' => '2026-10-25',
    ]))->assertOk()
        ->assertJsonCount(1, 'data.points')
        ->assertJsonPath('data.points.0.date', '2026-10-25')
        ->assertJsonPath('data.points.0.reconstructed', false)
        ->assertJsonPath('data.points.0.no_activity', 1)
        ->assertJsonPath('data.points.0.entered_attention', 1)
        ->assertJsonPath('data.missingDates', [])
        ->assertJsonPath('data.pending', false);
});

test('status history reflects day-to-day changes in institution status', function (): void {
    $this->institution->update(['meeting_periodicity_days' => 10]);

    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(90), 'created_at' => now()->subDays(90)]);
    $meeting->institutions()->attach($this->institution->id);

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(89), now()->subDay(), reconstructed: true);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id],
            'from' => today()->subDays(89)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonCount(90, 'data.points');

    $series = $response->json('data.points');

    // Chronologically ascending, from 89 days ago through today
    expect($series[0]['date'])->toBe(now()->subDays(89)->toDateString())
        ->and($series[89]['date'])->toBe(now()->toDateString());

    // Shortly after the meeting the institution is still within its periodicity window
    $recoveredDay = collect($series)->firstWhere('date', now()->subDays(85)->toDateString());
    expect($recoveredDay['overdue'])->toBe(0)
        ->and($recoveredDay['current'])->toBe(1);

    // By today it has drifted well past its 10-day periodicity
    $today = collect($series)->last();
    expect($today['overdue'])->toBe(1)
        ->and($today['current'])->toBe(0);

    // Every day's buckets add up to the total institution count
    foreach ($series as $day) {
        expect($day['current'] + $day['approaching'] + $day['overdue'] + $day['no_activity'])->toBe($day['all']);
    }
});

test('status history counts institutions without meetings or check-ins as no_activity on every day, without resolving them per day', function (): void {
    $this->institution->update(['meeting_periodicity_days' => 10]);
    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(90), 'created_at' => now()->subDays(90)]);
    $meeting->institutions()->attach($this->institution->id);

    // Never met, no check-ins: the perf shortcut should still count it correctly
    // every single day, purely via the fixed idle count, not a per-day resolve().
    Institution::factory()->for($this->tenant)->create([
        'name' => ['lt' => 'Neaktyvi institucija', 'en' => 'Idle institution'],
    ]);

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(89), now()->subDay(), reconstructed: true);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id],
            'from' => today()->subDays(89)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertJsonCount(90, 'data.points');

    $series = $response->json('data.points');

    foreach ($series as $day) {
        expect($day['all'])->toBe(2)
            ->and($day['no_activity'])->toBeGreaterThanOrEqual(1)
            ->and($day['needs_attention'])->toBeGreaterThanOrEqual(1)
            ->and($day['current'] + $day['approaching'] + $day['overdue'] + $day['no_activity'])->toBe($day['all']);
    }

    // By today the met institution has drifted into overdue, the idle one is still no_activity
    $today = collect($series)->last();
    expect($today['overdue'])->toBe(1)
        ->and($today['no_activity'])->toBe(1)
        ->and($today['needs_attention'])->toBe(2);
});

test('status history keeps closed days and invalidates live counts after a mutation', function (): void {
    $params = [
        'tenant_ids' => [$this->tenant->id],
        'from' => today()->subDays(29)->toDateString(),
        'to' => today()->toDateString(),
    ];

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(29), now()->subDay(), reconstructed: true);

    $closed = asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', $params))
        ->assertSuccessful()
        ->assertJsonPath('data.points.29.all', 1)
        ->json('data.points.28');

    // A new institution changes the live point while closed days keep their snapshot.
    Institution::factory()->for($this->tenant)->create();

    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline.history', $params))
        ->assertSuccessful()
        ->assertJsonPath('data.points.28', $closed)
        ->assertJsonPath('data.points.29.all', 2);
});

test('status history sweep matches resolve() day-by-day, including meeting/check-in overtaking and upcoming-meeting transitions', function (): void {
    // Everything is registered long before the window, so what was known equals what exists now.
    // A: only a meeting, initially in the future relative to older days in the
    // range, then in the past — exercises the meeting cursor crossing its
    // "upcoming" boundary partway through the sweep.
    $institutionA = $this->institution;
    $institutionA->update(['meeting_periodicity_days' => 15]);
    $meetingA = Meeting::factory()->create(['start_time' => now()->subDays(40), 'created_at' => now()->subDays(100)]);
    $meetingA->institutions()->attach($institutionA->id);

    // B: only a check-in — not yet started, then covering, then completed and aging.
    $institutionB = Institution::factory()->for($this->tenant)->create([
        'meeting_periodicity_days' => 20,
    ]);
    InstitutionCheckIn::factory()->for($institutionB)->create([
        'start_date' => now()->subDays(55)->toDateString(),
        'created_at' => now()->subDays(100),
        'end_date' => now()->subDays(40)->toDateString(),
    ]);

    // C: a meeting, later overtaken by a check-in as the "latest activity" —
    // exercises the checkInIsLatestActivity comparison against a real meeting.
    $institutionC = Institution::factory()->for($this->tenant)->create([
        'meeting_periodicity_days' => 10,
    ]);
    $meetingC = Meeting::factory()->create(['start_time' => now()->subDays(50), 'created_at' => now()->subDays(100)]);
    $meetingC->institutions()->attach($institutionC->id);
    InstitutionCheckIn::factory()->for($institutionC)->create([
        'start_date' => now()->subDays(20)->toDateString(),
        'created_at' => now()->subDays(20),
        'end_date' => now()->subDays(10)->toDateString(),
    ]);

    $institutions = collect([$institutionA, $institutionB, $institutionC]);
    $days = 60;

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(89), now()->subDay(), reconstructed: true);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id],
            'from' => today()->subDays($days - 1)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertJsonCount($days, 'data.points');

    $series = $response->json('data.points');

    // Ground truth: call resolve() directly for every institution and every date,
    // completely independent of the sweep implementation being tested.
    $activityStatusService = app(InstitutionActivityStatusService::class);
    $today = now()->startOfDay();

    for ($offset = $days - 1; $offset >= 0; $offset--) {
        $date = $today->copy()->subDays($offset)->endOfDay();
        $dayIndex = $days - 1 - $offset;

        $expected = ['overdue' => 0, 'approaching' => 0, 'recent_check_in' => 0, 'no_activity' => 0, 'needs_attention' => 0];
        foreach ($institutions as $institution) {
            $status = $activityStatusService->resolve($institution->fresh(), $date)->status;
            if ($status->value === 'overdue') {
                $expected['overdue']++;
            }
            if ($status->value === 'approaching') {
                $expected['approaching']++;
            }
            if ($status->value === 'no_activity') {
                $expected['no_activity']++;
            }
            if ($status->value === 'recent_check_in') {
                $expected['recent_check_in']++;
            }
            if ($status->requiresAction()) {
                $expected['needs_attention']++;
            }
        }

        expect($series[$dayIndex])->toMatchArray([
            'date' => $date->toDateString(),
            'all' => 3,
            'overdue' => $expected['overdue'],
            'approaching' => $expected['approaching'],
            'no_activity' => $expected['no_activity'],
            'needs_attention' => $expected['needs_attention'],
            'recent_check_in' => $expected['recent_check_in'],
            'current' => 3 - $expected['needs_attention'] - $expected['recent_check_in'],
        ]);
    }
});

test('status history only counts a meeting from the day it was registered', function (): void {
    $this->institution->update(['meeting_periodicity_days' => 10]);

    // Held 20 days ago but only entered 5 days ago: the gap before that was real.
    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(20), 'created_at' => now()->subDays(5)]);
    $meeting->institutions()->attach($this->institution->id);

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(89), now()->subDay(), reconstructed: true);

    $series = collect(asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id],
            'from' => today()->subDays(29)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->json('data.points'))->keyBy('date');

    expect($series[now()->subDays(10)->toDateString()]['no_activity'])->toBe(1)
        ->and($series[now()->subDays(4)->toDateString()]['no_activity'])->toBe(0)
        ->and($series[now()->subDays(4)->toDateString()]['overdue'])->toBe(1);
});

test('status history keeps a later-deleted meeting for the days before it was deleted', function (): void {
    $this->institution->update(['meeting_periodicity_days' => 10]);

    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(20), 'created_at' => now()->subDays(20)]);
    $meeting->institutions()->attach($this->institution->id);
    $meeting->forceFill(['deleted_at' => now()->subDays(3)])->saveQuietly();

    app(InstitutionStatusSnapshotService::class)->capture(now()->subDays(89), now()->subDay(), reconstructed: true);

    $series = collect(asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id],
            'from' => today()->subDays(29)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->json('data.points'))->keyBy('date');

    expect($series[now()->subDays(7)->toDateString()]['overdue'])->toBe(1)
        ->and($series[now()->subDays(18)->toDateString()]['current'])->toBe(1)
        ->and($series[now()->toDateString()]['no_activity'])->toBe(1);
});

test('status history serves stored days summed over padaliniai and replays only today', function (): void {
    $other = Tenant::factory()->create(['type' => 'padalinys']);
    $yesterday = now()->subDay()->toDateString();

    InstitutionStatusSnapshot::factory()->for($this->tenant)->create(['taken_on' => $yesterday, 'all' => 4, 'overdue' => 2, 'meetings_registered' => 3]);
    InstitutionStatusSnapshot::factory()->for($other)->create(['taken_on' => $yesterday, 'all' => 6, 'overdue' => 1, 'meetings_registered' => 1, 'is_reconstructed' => true]);

    $series = collect(asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline.history', [
            'tenant_ids' => [$this->tenant->id, $other->id],
            'from' => today()->subDays(29)->toDateString(),
            'to' => today()->toDateString(),
        ]))
        ->assertSuccessful()
        ->json('data.points'))->keyBy('date');

    expect($series[$yesterday])->toMatchArray(['all' => 10, 'overdue' => 3, 'meetings_registered' => 4, 'reconstructed' => true])
        ->and($series[now()->toDateString()]['all'])->toBe(1);
});

test('rep metrics are measured per padalinys across global cadencies', function (): void {
    Cadence::query()->globalLadder()->delete();
    Cadence::factory()->create(['start_date' => now()->subYear()->toDateString(), 'end_date' => now()->addYear()->toDateString()]);
    $other = Tenant::factory()->create(['type' => 'padalinys']);
    $otherInstitution = Institution::factory()->for($other)->create();

    $recorded = Meeting::factory()->create(['start_time' => now()->subDays(10), 'created_at' => now()->subDays(9)]);
    $recorded->institutions()->attach($this->institution->id);
    $late = Meeting::factory()->create(['start_time' => now()->subDays(20), 'created_at' => now()->subDays(2)]);
    $late->institutions()->attach($otherInstitution->id);

    $metrics = fn (Tenant $tenant) => collect(asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.repMetrics', ['tenant_ids' => [$tenant->id]]))
        ->assertSuccessful()
        ->json('data.metrics'))->keyBy('key')->get('recorded_within_week');

    expect($metrics($this->tenant))->toMatchArray(['now' => 100.0, 'part' => 1, 'whole' => 1])
        ->and($metrics($other))->toMatchArray(['now' => 0.0, 'part' => 0, 'whole' => 1]);
});

test('unit and type filters scope representative activity and cadence metrics', function (): void {
    Cadence::query()->globalLadder()->delete();
    Cadence::factory()->create(['start_date' => now()->subYear()->toDateString(), 'end_date' => now()->addYear()->toDateString()]);
    $selected = InstitutionType::factory()->create();
    $excluded = InstitutionType::factory()->create();
    $matching = Institution::factory()->for($this->tenant)->create();
    $different = Institution::factory()->for($this->tenant)->create();
    $outside = Institution::factory()->for(Tenant::factory()->state(['type' => 'padalinys']))->create();
    $rep = User::factory()->create(['last_action' => now()->subDay()]);
    $otherRep = User::factory()->create(['last_action' => null]);

    foreach ([$this->institution, $matching, $different, $outside] as $institution) {
        $institution->types()->attach($institution->is($different) ? $excluded : $selected);
        $duty = Duty::factory()->for($institution)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        Dutiable::factory()->forDuty($duty)->forUser(
            $institution->is($different) || $institution->is($outside) ? $otherRep : $rep,
        )->create(['start_date' => today()->subMonth(), 'end_date' => null]);
        Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subDays(5)]);
    }

    $scope = ['tenant_ids' => [$this->tenant->id], 'institution_type_ids' => [$selected->id]];
    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline', $scope))
        ->assertOk()->assertJsonCount(2, 'data.institutions')
        ->assertJsonPath('data.representative_activity.stats.total', 1)
        ->assertJsonPath('data.representative_activity.stats.activeLast7Days', 1);
    asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline', ['tenant_ids' => [$this->tenant->id]]))
        ->assertOk()->assertJsonPath('data.representative_activity.stats.total', 2);

    asUser($this->admin)->getJson(route('api.v1.admin.visak.repMetrics', $scope))
        ->assertOk()->assertJsonPath('data.metrics.0.whole', 2);
    asUser($this->admin)->getJson(route('api.v1.admin.visak.repMetrics', [...$scope, 'institution_type_ids' => [$excluded->id]]))
        ->assertOk()->assertJsonPath('data.metrics.0.whole', 1);

    $reader = makeUser($this->tenant);
    $reader->givePermissionTo('institutions.read.padalinys');
    foreach (['api.v1.admin.visak.timeline', 'api.v1.admin.visak.repMetrics'] as $name) {
        asUser($reader)->getJson(route($name, $scope))->assertForbidden();
    }
});

test('rep metrics follow the same access rules as the other padaliniai statistics', function (): void {
    $this->getJson(route('api.v1.admin.visak.repMetrics', ['tenant_ids' => [$this->tenant->id]]))->assertUnauthorized();

    asUser(makeUser(Tenant::factory()->create(['type' => 'padalinys'])))
        ->getJson(route('api.v1.admin.visak.repMetrics', ['tenant_ids' => [$this->tenant->id]]))
        ->assertForbidden();
});

test('meetings requires an authenticated user', function (): void {
    $this->getJson(route('api.v1.admin.visak.meetings', [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subMonth()->toDateString(),
        'until' => now()->addMonth()->toDateString(),
    ]))->assertUnauthorized();
});

test('meetings in a padalinys the user does not manage leave out its non-public bodies', function (): void {
    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(5)]);
    $meeting->institutions()->attach($this->institution->id);
    $user = makeUser(Tenant::factory()->create(['type' => 'padalinys']));

    asUser($user)
        ->getJson(route('api.v1.admin.visak.meetings', [
            'tenant_ids' => [$this->tenant->id],
            'from' => now()->subMonth()->toDateString(),
            'until' => now()->addMonth()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertJsonCount(0, 'data');
});

test('meetings validates the date window', function (): void {
    asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.meetings', [
            'tenant_ids' => [$this->tenant->id],
            'from' => now()->toDateString(),
            'until' => now()->subDay()->toDateString(),
        ]))
        ->assertUnprocessable();

    asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.meetings', [
            'tenant_ids' => [$this->tenant->id],
            'from' => now()->subYears(3)->toDateString(),
            'until' => now()->toDateString(),
        ]))
        ->assertUnprocessable();

    asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.meetings', ['tenant_ids' => [$this->tenant->id], 'from' => 'not-a-date', 'until' => now()->toDateString()]))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('from');
});

test('the Gantt returns in-scope meeting markers and the first four tooltip items by agenda order', function (): void {
    $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
    $otherInstitution = Institution::factory()->for($otherTenant)->create();

    $inWindow = Meeting::factory()->create(['title' => 'In window', 'start_time' => now()->subDays(5)]);
    $inWindow->institutions()->attach($this->institution->id);

    $outOfWindow = Meeting::factory()->create(['title' => 'Out of window', 'start_time' => now()->subMonths(4)]);
    $outOfWindow->institutions()->attach($this->institution->id);

    $otherTenantMeeting = Meeting::factory()->create(['title' => 'Other tenant', 'start_time' => now()->subDays(5)]);
    $otherTenantMeeting->institutions()->attach($otherInstitution->id);

    $agendaItems = collect([6, 3, 1, 5, 4, 2])->mapWithKeys(fn (int $order): array => [
        $order => AgendaItem::factory()->for($inWindow)->create(['order' => $order]),
    ]);
    $agendaItems->each(fn (AgendaItem $item) => Vote::factory()->for($item)->create([
        'is_main' => true,
        'student_vote' => 'positive',
        'decision' => 'positive',
    ]));

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.meetings', [
            'tenant_ids' => [$this->tenant->id],
            'from' => now()->subMonth()->toDateString(),
            'until' => now()->addMonth()->toDateString(),
        ]))
        ->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonCount(1, 'data');

    $meeting = $response->json('data.0');
    expect($meeting)->toMatchArray(['id' => (string) $inWindow->id, 'institution_id' => (string) $this->institution->id, 'title' => 'In window'])
        ->toHaveKeys(['institution', 'start_time', 'type_slug', 'completion_status', 'vote_alignment_status', 'requires_student_perspective', 'has_report', 'has_protocol', 'has_calendar_event', 'calendar_event_is_draft', 'agenda_items_count'])
        ->and($meeting['agenda_items_count'])->toBe(6)
        ->and($meeting)->not->toHaveKeys(['agenda_items', 'authorized']);

    $agenda = asUser($this->admin)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
        'meeting' => $inWindow->id,
        'institution_id' => $this->institution->id,
        'tenant_ids' => [$this->tenant->id],
    ]))->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.agenda_items_count', 6)
        ->assertJsonCount(4, 'data.agenda_items')
        ->json('data.agenda_items');

    expect(array_column($agenda, 'id'))->toBe([$agendaItems[1]->id, $agendaItems[2]->id, $agendaItems[3]->id, $agendaItems[4]->id]);
    $item = $agenda[0];
    expect($item)->toHaveKeys(['id', 'title', 'type', 'votes'])
        ->and($item['votes'])->toHaveCount(1)
        ->and($item['votes'][0])->toBe(['student_vote' => 'positive', 'decision' => 'positive', 'is_consensus' => false]);
});

test('meetings are cached per window and refresh bypasses the cache', function (): void {
    $first = Meeting::factory()->create(['title' => 'First', 'start_time' => now()->subDays(5)]);
    $first->institutions()->attach($this->institution->id);

    $params = [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subMonth()->toDateString(),
        'until' => now()->addMonth()->toDateString(),
    ];

    asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', $params))
        ->assertSuccessful()
        ->assertJsonCount(1, 'data');

    // A new meeting invalidates the cached window.
    $second = Meeting::factory()->create(['title' => 'Second', 'start_time' => now()->subDays(4)]);
    $second->institutions()->attach($this->institution->id);

    asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', $params))
        ->assertSuccessful()
        ->assertJsonCount(2, 'data');

    $second->updateQuietly(['title' => 'Updated second meeting']);

    $meetingTitle = fn ($response) => collect($response->json('data'))->firstWhere('id', $second->id)['title'];

    $cached = asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', $params))->assertOk();
    expect($meetingTitle($cached))->toBe('Second');

    asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', [
        ...$params, 'until' => now()->subDays(5)->toDateString(),
    ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first->id);

    $refreshed = asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', [...$params, 'refresh' => 1]))
        ->assertOk()->assertJsonCount(2, 'data');
    expect($meetingTitle($refreshed))->toBe('Updated second meeting');
});

test('representative activity counts who acted today, this week, this month and never', function (): void {
    $duty = Duty::factory()->for($this->institution)->create();
    grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
    collect([now(), now()->subDays(3), now()->subDays(20), now()->subDays(60), null])
        ->each(function ($lastAction) use ($duty): void {
            $representative = User::factory()->create();
            $representative->forceFill(['last_action' => $lastAction])->save();
            $representative->duties()->attach($duty, ['start_date' => now()->subYear(), 'end_date' => null]);
        });

    asUser($this->admin)
        ->getJson(route('api.v1.admin.visak.timeline', ['tenant_ids' => [$this->tenant->id]]))
        ->assertJsonMissingPath('data.representative_activity.preview_users')
        ->assertJsonPath('data.representative_activity.stats', [
            'total' => 5,
            'activeToday' => 1,
            'activeLast7Days' => 2,
            'activeLast30Days' => 3,
            'neverLoggedIn' => 1,
        ]);
});

/**
 * VU SA's own bodies do meet, and dropping them server-side left the chart quietly
 * incomplete. They are marked instead, so the chart can offer to hide them.
 */
describe('internal bodies', function (): void {
    beforeEach(function (): void {
        $this->internalType = InstitutionType::factory()->create([
            'extra_attributes' => ['governance_scope' => 'vusa'],
        ]);

        $this->internalInstitution = Institution::factory()->for($this->tenant)->create();
        $this->internalInstitution->types()->attach($this->internalType);
    });

    test('internal bodies have their meetings drawn on the chart', function (): void {
        $meeting = Meeting::factory()->create(['title' => 'Valdybos posėdis', 'start_time' => now()->subDays(5)]);
        $meeting->institutions()->attach($this->internalInstitution->id);

        $titles = collect(
            asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', [
                'tenant_ids' => [$this->tenant->id],
                'from' => now()->subMonth()->toDateString(),
                'until' => now()->addMonth()->toDateString(),
            ]))->assertSuccessful()->json('data')
        )->pluck('title');

        expect($titles)->toContain('Valdybos posėdis');
    });

    test('the timeline marks which rows are internal so the chart can hide them', function (): void {
        $rows = collect(
            asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline', [
                'tenant_ids' => [$this->tenant->id],
            ]))->assertSuccessful()->json('data.institutions')
        )->keyBy('id');

        expect($rows->get((string) $this->internalInstitution->id)['is_internal'])->toBeTrue()
            ->and($rows->get((string) $this->internalInstitution->id)['governance_scope'])->toBe('vusa')
            ->and($rows->get((string) $this->institution->id)['is_internal'])->toBeFalse();
    });
});

describe('counted institution scopes', function (): void {
    beforeEach(function (): void {
        $this->vusaBody = Institution::factory()->for($this->tenant)->create();
        $this->vusaBody->types()->attach(InstitutionType::factory()->create(['extra_attributes' => ['governance_scope' => 'vusa']]));
        $duty = Duty::factory()->for($this->vusaBody)->create();
        grantPurpose($duty, ResponsibilityPurpose::StudentRepresentation);
        User::factory()->create()->duties()->attach($duty, ['start_date' => now()->subMonth()]);
    });

    test('by default a VU SA body is drawn but its institution and representatives are not counted', function (): void {
        $response = asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline', ['tenant_ids' => [$this->tenant->id]]))->assertSuccessful();

        expect(collect($response->json('data.institutions'))->keyBy('id')->get((string) $this->vusaBody->id)['in_summary'])->toBeFalse()
            ->and($response->json('data.institution_summary.all'))->toBe(1)
            ->and($response->json('data.representative_activity.stats.total'))->toBe(0);
    });

    test('counting VU SA bodies in the settings brings them into the statistics', function (): void {
        asUser($this->admin)->post(route('settings.atstovavimas.update'), ['counted_institution_scopes' => ['vu', 'vusa']])->assertSessionHasNoErrors();

        $response = asUser($this->admin)->getJson(route('api.v1.admin.visak.timeline', ['tenant_ids' => [$this->tenant->id]]))->assertSuccessful();

        expect($response->json('data.institution_summary.all'))->toBe(2)
            ->and($response->json('data.representative_activity.stats.total'))->toBe(1);
    });
});

/**
 * The padaliniai Gantt is open to every admin: public meetings anywhere, the user's own bodies,
 * and whole padaliniai only where they manage them.
 */
describe('padaliniai gantt', function (): void {
    beforeEach(function (): void {
        $this->publicType = InstitutionType::factory()->create([]);

        $settings = app(MeetingSettings::class);
        $settings->public_meeting_institution_type_ids = [$this->publicType->id];
        $settings->save();

        $this->publicInstitution = Institution::factory()->for($this->tenant)->create();
        $this->publicInstitution->types()->attach($this->publicType);

        $this->rep = makeUser(Tenant::factory()->create(['type' => 'padalinys']));
        $this->ownInstitution = $this->rep->current_duties->first()->institution;

        InstitutionCheckIn::factory()->for($this->publicInstitution)->create(['note' => 'Vidinė priežastis']);
        $this->publicInstitution->duties()->save(Duty::factory()->make())->users()->attach(User::factory()->create()->id, ['start_date' => now()->subYear()]);
    });

    test('a rep gets public bodies of other padaliniai and their own, trimmed to what they may read', function (): void {
        $rows = collect(
            asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt', [
                'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
            ]))->assertSuccessful()->json('data')
        )->keyBy('id');

        expect($rows->keys()->sort()->values()->all())
            ->toEqual(collect([(string) $this->publicInstitution->id, (string) $this->ownInstitution->id])->sort()->values()->all());

        $public = $rows->get((string) $this->publicInstitution->id);
        $own = $rows->get((string) $this->ownInstitution->id);
        expect($public['authorized'])->toBeFalse()
            ->and($public['activity_status'])->toBeNull()
            ->and($public['check_ins'])->toHaveCount(1)
            ->and($public['check_ins'][0]['note'])->toBeNull()
            ->and($public)->not->toHaveKeys(['duties', 'membership_periods', 'member_activity_categories'])
            ->and($own)->not->toHaveKeys(['authorized', 'duties', 'membership_periods', 'member_activity_categories'])
            ->and($own['activity_status'])->not->toBeNull();
    });

    test('member batches keep current and historical terms, deduplicate users and protect activity', function (): void {
        $duty = $this->rep->current_duties()->first();
        $former = User::factory()->create(['last_action' => now()->subYear()]);
        $term = ['start_date' => '2020-07-01', 'end_date' => '2021-06-30'];
        $duty->users()->attach($former, $term);
        $publicDuty = $this->publicInstitution->duties()->first();
        $publicDuty->users()->attach($former, $term);
        $unrequested = Institution::factory()->for($this->tenant)->create();
        $unrequested->types()->attach($this->publicType);
        $missingId = (string) Str::ulid();

        $data = asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt.members', [
            'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
            'institution_ids' => [$this->ownInstitution->id, strtoupper($this->publicInstitution->id), $this->institution->id, $missingId],
        ]))->assertOk()
            ->assertJsonCount(2, 'data.institutions')
            ->assertJsonCount(3, 'data.users')
            ->assertJsonMissingPath('data.institutions.'.$unrequested->id)
            ->assertJsonMissingPath('data.institutions.'.$this->institution->id)
            ->assertJsonMissingPath('data.institutions.'.$missingId)
            ->assertJsonMissingPath('data.institutions.'.$this->publicInstitution->id.'.activity')
            ->assertJsonMissingPath('data.institutions.'.$this->ownInstitution->id.'.activity')
            ->json('data');

        asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt.members', [
            'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
        ]))->assertOk()
            ->assertJsonCount(3, 'data.institutions')
            ->assertJsonCount(3, 'data.users')
            ->assertJsonPath('data.institutions.'.$unrequested->id.'.periods', [])
            ->assertJsonMissingPath('data.institutions.'.$this->institution->id)
            ->assertJsonMissingPath('data.institutions.'.$this->publicInstitution->id.'.activity')
            ->assertJsonMissingPath('data.institutions.'.$this->ownInstitution->id.'.activity');

        $periods = collect($data['institutions'][$this->ownInstitution->id]['periods'])->keyBy('user_id');
        $publicPeriods = collect($data['institutions'][$this->publicInstitution->id]['periods'])->keyBy('user_id');
        expect($data['users'][$former->id])->toBe(['name' => $former->name, 'profile_photo_path' => $former->profile_photo_path])
            ->and($periods[$this->rep->id])->toBe([
                'user_id' => $this->rep->id,
                'duty_id' => $duty->id,
                'start_date' => $duty->pivot->start_date->toDateString(),
                'end_date' => null,
            ])
            ->and($periods[$former->id])->toBe([
                'user_id' => $former->id,
                'duty_id' => $duty->id,
                ...$term,
            ])
            ->and($publicPeriods[$former->id])->toBe([
                'user_id' => $former->id,
                'duty_id' => $publicDuty->id,
                ...$term,
            ]);
    });

    test('last activity of members goes only to someone who reads the whole unit, never from their cache', function (): void {
        $member = User::factory()->create(['last_action' => now()->subYear()]);
        $this->rep->current_duties()->first()->users()->attach($member, ['start_date' => '2020-07-01', 'end_date' => null]);
        $url = route('api.v1.admin.visak.gantt.members', ['tenant_ids' => [$this->ownInstitution->tenant_id]]);
        $activityPath = 'data.institutions.'.$this->ownInstitution->id.'.activity';

        asUser($this->admin)->getJson($url)->assertOk()->assertJsonPath($activityPath.'.'.$member->id, 'stale');
        asUser($this->rep)->getJson($url)->assertOk()
            ->assertJsonMissingPath($activityPath)
            ->assertJsonPath('data.users.'.$member->id.'.name', $member->name);
    });

    test('forgetting a user\'s access drops their cached Gantt access at once', function (): void {
        $service = app(AtstovavimasDashboardService::class);
        $tenantIds = [$this->ownInstitution->tenant_id];
        expect($service->cachedGanttInstitutionAccess($this->rep, $tenantIds))->toHaveKey($this->ownInstitution->id);

        DB::table('dutiables')->where('dutiable_id', $this->rep->id)->update(['end_date' => today()->subDay()]);
        ForgetUserAccess::execute([$this->rep->id]);

        expect($service->cachedGanttInstitutionAccess($this->rep->fresh(), $tenantIds))->not->toHaveKey($this->ownInstitution->id);
    });

    test('a check-in is active through its whole last day', function (): void {
        $this->travelTo(today()->setTime(15, 0));
        InstitutionCheckIn::factory()->for($this->ownInstitution)->create(['start_date' => today()->subWeek(), 'end_date' => today()]);

        $row = collect(asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt', ['tenant_ids' => [$this->ownInstitution->tenant_id]]))->json('data'))
            ->firstWhere('id', (string) $this->ownInstitution->id);

        expect($row['active_check_in'])->not->toBeNull();
    });

    test('a Gantt subset returns requested accessible institutions and drops stale or forbidden IDs', function (string $routeName, string $institutionKey): void {
        foreach ([$this->ownInstitution, $this->publicInstitution, $this->institution] as $institution) {
            Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subDay()]);
        }
        $params = [
            'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
            'from' => now()->subWeek()->toDateString(),
            'until' => now()->toDateString(),
        ];
        $fetch = fn (array $filters) => asUser($this->rep)->getJson(route($routeName, [...$params, ...$filters]))->assertOk();

        $fetch([])->assertJsonCount(2, 'data');
        $fetch(['institution_ids' => [strtoupper($this->publicInstitution->id), $this->institution->id, (string) Str::ulid()]])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.'.$institutionKey, $this->publicInstitution->id);
        $fetch(['institution_ids' => [$this->institution->id]])->assertJsonCount(0, 'data');
        $fetch([])->assertJsonCount(2, 'data');
    })->with([
        'rows' => ['api.v1.admin.visak.gantt', 'id'],
        'meetings' => ['api.v1.admin.visak.meetings', 'institution_id'],
    ]);

    test('a padalinys reader gets their padalinys in full and only public bodies elsewhere', function (): void {
        $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->ownInstitution->tenant);
        $otherInstitution = Institution::factory()->for($this->ownInstitution->tenant)->create();

        $rows = collect(
            asUser($coordinator)->getJson(route('api.v1.admin.visak.gantt', [
                'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
            ]))->assertSuccessful()->json('data')
        )->keyBy('id');

        expect($rows->has((string) $otherInstitution->id))->toBeTrue()
            ->and($rows->get((string) $otherInstitution->id))->not->toHaveKey('authorized')
            ->and($rows->has((string) $this->institution->id))->toBeFalse()
            ->and($rows->get((string) $this->publicInstitution->id)['authorized'])->toBeFalse();
    });

    test('a rep sees public meetings without their recording state, and no meetings of closed bodies', function (): void {
        $public = Meeting::factory()->create(['title' => 'Viešas', 'start_time' => now()->subDays(5)]);
        $public->institutions()->attach($this->publicInstitution->id);
        AgendaItem::factory()->for($public)->create();

        $closed = Meeting::factory()->create(['title' => 'Uždaras', 'start_time' => now()->subDays(5)]);
        $closed->institutions()->attach($this->institution->id);

        $own = Meeting::factory()->create(['title' => 'Savas', 'start_time' => now()->subDays(5)]);
        $own->institutions()->attach($this->ownInstitution->id);

        $meetings = collect(
            asUser($this->rep)->getJson(route('api.v1.admin.visak.meetings', [
                'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
                'from' => now()->subMonth()->toDateString(),
                'until' => now()->addMonth()->toDateString(),
            ]))->assertSuccessful()->json('data')
        )->keyBy('title');

        expect($meetings->keys()->sort()->values()->all())->toEqual(['Savas', 'Viešas'])
            ->and($meetings['Viešas']['completion_status'])->toBeNull()
            ->and($meetings['Viešas']['has_report'])->toBeFalse()
            ->and($meetings['Viešas']['agenda_items_count'])->toBe(1)
            ->and($meetings['Savas']['completion_status'])->not->toBeNull();
    });

    test('a tenant tooltip redacts private agenda items per reader on a public row', function (): void {
        $pastMember = makeUser(Tenant::factory()->create(['type' => 'padalinys']));
        $this->publicInstitution->duties->first()->users()->attach($pastMember->id, ['start_date' => now()->subYear(), 'end_date' => now()->subDays(2)]);

        $meeting = Meeting::factory()->create(['title' => 'Su slaptu klausimu', 'start_time' => now()->subDays(5)]);
        $meeting->institutions()->attach($this->publicInstitution->id);
        AgendaItem::factory()->for($meeting)->create(['is_private' => true, 'title' => ['lt' => 'Slaptas klausimas', 'en' => 'Secret item'], 'public_title' => null]);

        $itemFor = fn (User $user): array => asUser($user)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
            'meeting' => $meeting->id,
            'institution_id' => $this->publicInstitution->id,
            'tenant_ids' => [$this->tenant->id],
        ]))->assertOk()->assertJsonPath('data.agenda_items_count', 1)->json('data.agenda_items.0');

        $viewerFirst = $itemFor($this->rep);
        $memberAfter = $itemFor($pastMember);
        $viewerAgain = $itemFor($this->rep);

        expect($viewerFirst)->toMatchArray(['is_redacted' => true])->and($viewerFirst['title'])->not->toBe('Slaptas klausimas')
            ->and($viewerFirst)->not->toHaveKey('votes')
            ->and($memberAfter['title'])->toBe('Slaptas klausimas')
            ->and($viewerAgain)->toMatchArray(['is_redacted' => true]);
    });

    test('a body that only links to the rep\'s own appears read-only, its meetings without agendas', function (): void {
        $related = Institution::factory()->for($this->tenant)->create();
        InstitutionLink::factory()->create(['source_institution_id' => $related->id, 'target_institution_id' => $this->ownInstitution->id]);
        $meeting = Meeting::factory()->create(['title' => 'Susijęs', 'start_time' => now()->subDays(5)]);
        $meeting->institutions()->attach($related->id);
        AgendaItem::factory()->for($meeting)->create();
        $tenantIds = [$this->tenant->id, $this->ownInstitution->tenant_id];

        $rows = collect(asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt', ['tenant_ids' => $tenantIds]))->json('data'))->keyBy('id');
        $meetings = collect(asUser($this->rep)->getJson(route('api.v1.admin.visak.meetings', [
            'tenant_ids' => $tenantIds,
            'from' => now()->subMonth()->toDateString(),
            'until' => now()->addMonth()->toDateString(),
        ]))->json('data'))->keyBy('title');

        expect($rows->get((string) $related->id)['authorized'])->toBeFalse()
            ->and($meetings['Susijęs']['authorized'])->toBeFalse()
            ->and($meetings['Susijęs']['agenda_items_count'])->toBe(0);

        asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt.members', ['tenant_ids' => $tenantIds]))
            ->assertOk()
            ->assertJsonPath('data.institutions.'.$related->id.'.periods', [])
            ->assertJsonMissingPath('data.institutions.'.$related->id.'.activity');

        asUser($this->rep)->getJson(route('api.v1.admin.atstovavimas.meetings.agenda', [
            'meeting' => $meeting->id,
            'institution_id' => $related->id,
            'tenant_ids' => $tenantIds,
        ]))->assertOk()->assertJsonPath('data', ['agenda_items' => [], 'agenda_items_count' => 0]);
    });

    test('rows carry the last held and next meeting, and a vote added later counts as activity', function (): void {
        // Activity counts what a person did, so the writes need a causer.
        $this->actingAs($this->rep);
        $this->travelTo(now()->subDays(20));
        $held = Meeting::factory()->create(['start_time' => now()->addDays(10)]);
        $held->institutions()->attach($this->ownInstitution->id);
        $upcoming = Meeting::factory()->create(['start_time' => now()->addDays(25)]);
        $upcoming->institutions()->attach($this->ownInstitution->id);
        $agendaItem = AgendaItem::factory()->for($held)->create();
        $this->travelBack();

        $this->travelTo(now()->subDays(2));
        Vote::factory()->for($agendaItem)->create();
        $this->travelBack();

        // A migration or bulk script rewriting rows is not activity.
        DB::table('meetings')->update(['updated_at' => now()]);

        $row = collect(asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt', [
            'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
        ]))->json('data'))->firstWhere('id', (string) $this->ownInstitution->id);

        expect($row['last_meeting_date'])->toBe($held->start_time->toISOString())
            ->and($row['next_meeting_date'])->toBe($upcoming->start_time->toISOString())
            ->and(Carbon\Carbon::parse($row['last_activity_at'])->tz(config('app.timezone'))->toDateString())->toBe(now()->subDays(2)->toDateString());
    });

    test('a new check-in counts as activity', function (): void {
        $this->travelTo(now()->subDays(20));
        $meeting = Meeting::factory()->create(['start_time' => now()->addDays(10)]);
        $meeting->institutions()->attach($this->ownInstitution->id);
        $this->travelBack();

        $this->travelTo(now()->subDays(3));
        InstitutionCheckIn::factory()->create(['institution_id' => $this->ownInstitution->id, 'user_id' => $this->rep->id]);
        $this->travelBack();

        $row = collect(asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt', [
            'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
        ]))->json('data'))->firstWhere('id', (string) $this->ownInstitution->id);

        expect(Carbon\Carbon::parse($row['last_activity_at'])->tz(config('app.timezone'))->toDateString())->toBe(now()->subDays(3)->toDateString());
    });

    test('a body the rep\'s own links to appears in full', function (): void {
        $related = Institution::factory()->for($this->tenant)->create();
        InstitutionLink::factory()->create(['source_institution_id' => $this->ownInstitution->id, 'target_institution_id' => $related->id]);

        $rows = collect(asUser($this->rep)->getJson(route('api.v1.admin.visak.gantt', [
            'tenant_ids' => [$this->tenant->id, $this->ownInstitution->tenant_id],
        ]))->json('data'))->keyBy('id');

        expect($rows->get((string) $related->id))->not->toHaveKey('authorized')
            ->and($rows->get((string) $related->id)['activity_status'])->not->toBeNull();
    });

    test('a body the user administers as secretary appears in full', function (): void {
        $secretary = makeUser(Tenant::factory()->create(['type' => 'padalinys']));
        $administered = Institution::factory()->for($this->tenant)->create();
        $secretary->secretariedInstitutions()->attach($administered, ['cadence_id' => Cadence::factory()->current()->create()->id]);

        $rows = collect(asUser($secretary)->getJson(route('api.v1.admin.visak.gantt', [
            'tenant_ids' => [$this->tenant->id],
        ]))->json('data'))->keyBy('id');

        expect($rows->get((string) $administered->id))->not->toBeNull()->not->toHaveKey('authorized');
    });

    test('a cached window of full meetings is never served to a user who may only see them as public', function (): void {
        $public = Meeting::factory()->create(['title' => 'Viešas', 'start_time' => now()->subDays(5)]);
        $public->institutions()->attach($this->publicInstitution->id);
        $params = [
            'tenant_ids' => [$this->tenant->id],
            'from' => now()->subMonth()->toDateString(),
            'until' => now()->addMonth()->toDateString(),
        ];
        asUser($this->admin)->getJson(route('api.v1.admin.visak.meetings', $params))
            ->assertJsonPath('data.0.completion_status', fn ($status) => $status !== null);

        $response = asUser($this->rep)->getJson(route('api.v1.admin.visak.meetings', $params));

        $response->assertJsonPath('data.0.title', 'Viešas')
            ->assertJsonPath('data.0.completion_status', null);
    });

    test('the stats timeline stays closed to padaliniai the user does not manage', function (): void {
        asUser($this->rep)
            ->getJson(route('api.v1.admin.visak.timeline', ['tenant_ids' => [$this->tenant->id]]))
            ->assertForbidden();
    });
});

test('gantt rows carry their institution types for type sections', function (): void {
    $type = InstitutionType::factory()->create(['title' => ['lt' => 'Studijų kolegija', 'en' => 'Study board']]);
    $this->institution->types()->attach($type);

    $row = collect(asUser($this->admin)->getJson(route('api.v1.admin.visak.gantt', ['tenant_ids' => [$this->tenant->id]]))
        ->assertSuccessful()->json('data'))->firstWhere('id', (string) $this->institution->id);

    expect($row['types'])->toBe([['id' => (string) $type->id, 'title' => 'Studijų kolegija']]);
});

test('Gantt summaries match status resolution from meeting and check-in history', function (): void {
    $this->travelTo('2026-11-21 12:00:00');
    $institution = $this->institution;
    $held = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-11-10 10:00:00']);
    $upcoming = Meeting::factory()->hasAttached($institution)->create(['start_time' => '2026-11-25 10:00:00']);
    InstitutionCheckIn::factory()->for($institution)->create(['start_date' => '2026-10-01', 'end_date' => '2026-10-15']);
    InstitutionCheckIn::factory()->for($institution)->create(['start_date' => '2026-11-01', 'end_date' => '2026-11-22']);
    InstitutionCheckIn::factory()->for($institution)->create(['start_date' => '2026-11-25', 'end_date' => '2026-11-30']);

    $expected = app(InstitutionActivityStatusService::class)->resolve($institution->fresh())->toArray();

    asUser($this->admin)->getJson(route('api.v1.admin.visak.gantt', ['tenant_ids' => [$this->tenant->id]]))
        ->assertOk()
        ->assertJsonPath('data.0.last_meeting_date', $held->start_time->toISOString())
        ->assertJsonPath('data.0.next_meeting_date', $upcoming->start_time->toISOString())
        ->assertJsonPath('data.0.activity_status', $expected)
        ->assertJsonCount(3, 'data.0.check_ins');
});

test('Gantt rows skip status resolution for a public institution outside full access', function (): void {
    $rep = makeUser($this->tenant);
    $type = InstitutionType::factory()->create();
    $this->institution->types()->attach($type);
    $settings = app(MeetingSettings::class);
    $settings->public_meeting_institution_type_ids = [$type->id];
    $settings->save();
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()->subDay()]);
    $this->partialMock(InstitutionActivityStatusService::class)->shouldNotReceive('resolve');

    asUser($rep)->getJson(route('api.v1.admin.visak.gantt', [
        'tenant_ids' => [$this->tenant->id],
        'institution_ids' => [$this->institution->id],
    ]))->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.authorized', false)
        ->assertJsonPath('data.0.activity_status', null)
        ->assertJsonPath('data.0.last_meeting_date', $meeting->start_time->toISOString());
});

test('Gantt rows use a constant query count and never load meeting models for one or five institutions', function (): void {
    $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $institutions = Institution::factory()->for($this->tenant)->count(5)->create();
    foreach ($institutions as $institution) {
        Meeting::factory()->hasAttached($institution)->count(3)->create(['start_time' => now()->subMonth()]);
    }
    $fetch = fn (array $filters) => asUser($coordinator)->getJson(route('api.v1.admin.visak.gantt', [
        'tenant_ids' => [$this->tenant->id],
        ...$filters,
    ]))->assertOk();
    $measure = function (array $ids) use ($fetch): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $response = $fetch(['institution_ids' => $ids]);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertJsonCount(count($ids), 'data');
        expect(collect($queries)->pluck('query')->contains(fn (string $sql): bool => str_contains($sql, 'pivot_meeting_id')))->toBeFalse();

        return count($queries);
    };

    $fetch([]);
    $small = $measure([$institutions->first()->id]);

    expect($measure($institutions->modelKeys()))->toBe($small);
});

test('member batches for one or five institutions use the same number of queries', function (): void {
    $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $member = User::factory()->create();
    $institutions = Institution::factory()->for($this->tenant)->count(5)->create();
    foreach ($institutions as $institution) {
        Duty::factory()->for($institution)->create()->users()->attach($member, ['start_date' => now()->subDay()]);
    }
    $params = ['tenant_ids' => [$this->tenant->id]];
    $measure = function (array $ids) use ($coordinator, $params, $member): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $response = asUser($coordinator)->getJson(route('api.v1.admin.visak.gantt.members', [
                ...$params,
                'institution_ids' => $ids,
            ]))->assertOk();
            $queries = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertJsonCount(count($ids), 'data.institutions')
            ->assertJsonCount(1, 'data.users')
            ->assertJsonPath('data.institutions.'.$ids[0].'.periods.0.user_id', $member->id);

        return $queries;
    };

    asUser($coordinator)->getJson(route('api.v1.admin.visak.gantt', $params))->assertOk();
    $small = $measure([$institutions->first()->id]);

    expect($measure($institutions->modelKeys()))->toBe($small);
});

test('the members endpoint returns empty maps when no institution is accessible', function (): void {
    $rep = makeUser($this->tenant);
    $params = ['tenant_ids' => [$this->tenant->id]];

    asUser($rep)->getJson(route('api.v1.admin.visak.gantt.members', [
        'tenant_ids' => [Tenant::factory()->create(['type' => 'padalinys'])->id],
    ]))
        ->assertOk()->assertContent('{"success":true,"data":{"users":{},"institutions":{}}}');
    asUser($rep)->getJson(route('api.v1.admin.visak.gantt.members', [
        ...$params,
        'institution_ids' => [$this->institution->id],
    ]))->assertOk()->assertContent('{"success":true,"data":{"users":{},"institutions":{}}}');
});

test('the member batch and Gantt access caches reuse normalized tenant and institution selections', function (): void {
    $otherTenant = Tenant::factory()->create(['type' => 'padalinys']);
    $other = Institution::factory()->for($otherTenant)->create();
    $tenantIds = [$this->tenant->id, $otherTenant->id];
    $ids = [$this->institution->id, $other->id];
    $events = Event::fake([KeyWritten::class]);
    $fetch = fn (array $tenants, array $institutions) => asUser($this->admin)->getJson(route('api.v1.admin.visak.gantt.members', [
        'tenant_ids' => $tenants,
        'institution_ids' => $institutions,
    ]))->assertOk()->assertJsonCount(2, 'data.institutions');

    $fetch($tenantIds, $ids);
    $fetch(array_reverse($tenantIds), array_reverse($ids));
    app(AtstovavimasDashboardService::class)->cachedGanttInstitutionAccess($this->admin, [$otherTenant->id, ...$tenantIds]);

    $writes = $events->dispatched(KeyWritten::class, fn (KeyWritten $event): bool => str_starts_with($event->key, 'visak:statistics:'));
    expect($writes->filter(fn (array $args): bool => $args[0]->value instanceof Collection && $args[0]->value->has($ids)))
        ->toHaveCount(1)
        ->and($writes->filter(fn (array $args): bool => is_array($args[0]->value) && isset($args[0]->value['institutions'])))
        ->toHaveCount(1);
});

test('full and explicit Gantt selections use different cache entries and subset order does not change the key', function (string $routeName, string $institutionKey): void {
    $other = Institution::factory()->for($this->tenant)->create();
    $ids = [$this->institution->id, $other->id];
    foreach ([$this->institution, $other] as $institution) {
        Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subDay()]);
    }
    $fetch = fn (array $filters) => asUser($this->admin)->getJson(route($routeName, [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subWeek()->toDateString(),
        'until' => now()->toDateString(),
        ...$filters,
    ]))->assertOk()->assertJsonCount(2, 'data');
    $events = Event::fake([KeyWritten::class]);

    $fetch([]);
    $fetch(['institution_ids' => $ids]);
    $fetch(['institution_ids' => array_reverse($ids)]);

    $keys = $events->dispatched(KeyWritten::class, fn (KeyWritten $event): bool => str_starts_with($event->key, 'visak:statistics:')
        && is_array($event->value) && count($event->value) === 2
        && array_diff($ids, array_column($event->value, $institutionKey)) === [])
        ->map(fn (array $arguments): string => $arguments[0]->key);

    expect($keys)->toHaveCount(2)->and($keys->unique())->toHaveCount(2);
})->with([
    'rows' => ['api.v1.admin.visak.gantt', 'id'],
    'meetings' => ['api.v1.admin.visak.meetings', 'institution_id'],
]);

test('Gantt subsets validate ULIDs and the 100-institution limit', function (string $routeName): void {
    $params = [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subWeek()->toDateString(),
        'until' => now()->toDateString(),
    ];
    $fetch = fn (array $ids) => asUser($this->admin)->getJson(route($routeName, [...$params, 'institution_ids' => $ids]));

    $fetch(['invalid'])->assertUnprocessable()->assertJsonValidationErrors('institution_ids.0');
    $fetch(array_fill(0, 101, $this->institution->id))->assertUnprocessable()->assertJsonValidationErrors('institution_ids');
})->with(['api.v1.admin.visak.gantt', 'api.v1.admin.visak.meetings', 'api.v1.admin.visak.gantt.members']);

test('the Gantt uses a constant query count for one or five meetings with private agenda items', function (): void {
    $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $addMeetings = function (int $count): void {
        $meetings = Meeting::factory()->count($count)->hasAttached($this->institution)->create(['start_time' => now()->subDays(3)]);
        foreach ($meetings as $meeting) {
            $item = AgendaItem::factory()->for($meeting)->voting()->create(['is_private' => true]);
            Vote::factory()->for($item, 'agendaItem')->positive()->create();
        }
    };
    $fetch = fn (int $daysUntil) => asUser($coordinator)->getJson(route('api.v1.admin.visak.meetings', [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subMonth()->toDateString(),
        'until' => now()->addDays($daysUntil)->toDateString(),
    ]))->assertOk();
    $measure = function (int $expectedMeetings) use ($fetch): int {
        $fetch($expectedMeetings + 10);
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $response = $fetch($expectedMeetings);
            $queries = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertJsonCount($expectedMeetings, 'data')
            ->assertJsonPath('data.0.agenda_items_count', 1)
            ->assertJsonMissingPath('data.0.agenda_items');

        return $queries;
    };

    $addMeetings(1);
    $small = $measure(1);
    $addMeetings(4);

    expect($measure(5))->toBe($small);
});

test('full Gantt markers preserve private outcomes only through the last day of a historical term', function (): void {
    $role = Role::findOrCreate('Gantt institution reader', 'web');
    $role->givePermissionTo('institutions.read.padalinys');
    $reader = makeTenantUserWithRole($role->name, $this->tenant);
    $formerDuty = Duty::factory()->for($this->institution)->create();
    $reader->duties()->attach($formerDuty, ['start_date' => now()->subMonth(), 'end_date' => now()->subDays(3)]);
    $lastDay = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()->subDays(3)]);
    $afterTerm = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()->subDays(2)]);
    foreach ([$lastDay, $afterTerm] as $meeting) {
        $public = AgendaItem::factory()->for($meeting)->voting()->create();
        Vote::factory()->for($public, 'agendaItem')->positive()->create();
        $private = AgendaItem::factory()->for($meeting)->voting()->create(['is_private' => true]);
        Vote::factory()->for($private, 'agendaItem')->create([
            'student_vote' => 'positive', 'decision' => 'negative', 'student_benefit' => 'negative',
        ]);
    }

    $markers = collect(asUser($reader)->getJson(route('api.v1.admin.visak.meetings', [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subWeek()->toDateString(),
        'until' => now()->toDateString(),
    ]))->assertOk()->assertJsonCount(2, 'data')->json('data'))->keyBy('id');

    expect($markers[$lastDay->id])->toMatchArray(['completion_status' => 'complete', 'vote_alignment_status' => 'mixed', 'agenda_items_count' => 2])
        ->and($markers[$afterTerm->id])->toMatchArray(['completion_status' => null, 'vote_alignment_status' => 'all_match', 'agenda_items_count' => 2]);
});

describe('activity requests on the gantt', function (): void {
    beforeEach(function (): void {
        $this->rep = makeUser(Tenant::factory()->create(['type' => 'padalinys']));
        $this->ownInstitution = $this->rep->current_duties->first()->institution;
        $this->spansFor = fn (User $user, array $tenantIds) => collect(asUser($user)
            ->getJson(route('api.v1.admin.visak.activityRequests', ['tenant_ids' => $tenantIds]))
            ->assertSuccessful()->json('data'));
    });

    test('an asker sees every open request, one span per institution and campaign', function (): void {
        InstitutionActivityRequest::factory()->for($this->institution)->create(['period_start' => '2026-08-01', 'period_end' => '2026-09-15']);
        InstitutionActivityRequest::factory()->for($this->institution)->create(['period_start' => '2026-07-15', 'period_end' => '2026-09-01']);
        InstitutionActivityRequest::factory()->for($this->institution)->create(['campaign_type' => InstitutionActivityCampaign::MissingMeetings, 'period_start' => '2026-02-01', 'period_end' => '2026-09-15']);
        InstitutionActivityRequest::factory()->for($this->institution)->expired()->create();
        InstitutionActivityRequest::factory()->for($this->institution)->answered()->create();
        InstitutionActivityRequest::factory()->for($this->institution)->create(['resolved_at' => now()]);

        $spans = ($this->spansFor)($this->admin, [$this->tenant->id])->keyBy('campaign');

        expect($spans)->toHaveCount(2)
            ->and($spans['activity_confirmation'])->toMatchArray([
                'institution_id' => (string) $this->institution->id,
                'period_start' => '2026-07-15',
                'period_end' => '2026-09-15',
                'recipients_count' => 2,
            ])
            ->and($spans['missing_meetings']['recipients_count'])->toBe(1);
    });

    test('anyone else sees only the requests sent to them', function (): void {
        InstitutionActivityRequest::factory()->for($this->ownInstitution)->create(['recipient_id' => $this->rep->id]);
        InstitutionActivityRequest::factory()->for($this->ownInstitution)->create();
        InstitutionActivityRequest::factory()->for($this->institution)->create(['recipient_id' => $this->rep->id]);

        $spans = ($this->spansFor)($this->rep, [$this->ownInstitution->tenant_id, $this->tenant->id]);

        // The other padalinys' institution is not on this rep's Gantt at all, so its request stays out.
        expect($spans)->toHaveCount(1)
            ->and($spans[0])->toMatchArray(['institution_id' => (string) $this->ownInstitution->id, 'recipients_count' => 1]);
    });

    test('requires an authenticated user', function (): void {
        $this->getJson(route('api.v1.admin.visak.activityRequests', ['tenant_ids' => [$this->tenant->id]]))->assertUnauthorized();
    });
});

test('gantt meetings batch private agenda access for a padalinys coordinator', function (): void {
    $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()->subDays(3)]);
    $addItems = fn (int $count) => AgendaItem::factory()->for($meeting)->count($count)->create([
        'is_private' => true,
        'title' => ['lt' => 'Uždaras klausimas', 'en' => 'Private item'],
    ]);

    $fetch = fn (int $daysUntil) => asUser($coordinator)->getJson(route('api.v1.admin.visak.meetings', [
        'tenant_ids' => [$this->tenant->id],
        'from' => now()->subMonth()->toDateString(),
        'until' => now()->addDays($daysUntil)->toDateString(),
    ]))->assertOk();

    $measure = function (int $expectedItems) use ($fetch): int {
        $fetch($expectedItems + 1);
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $response = $fetch($expectedItems);
            $queries = count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $response->assertJsonPath('data.0.agenda_items_count', $expectedItems)
            ->assertJsonMissingPath('data.0.agenda_items');

        return $queries;
    };

    $addItems(1);
    $small = $measure(1);
    $addItems(4);

    expect($measure(5))->toBe($small);
});
