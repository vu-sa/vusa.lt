<?php

use App\Actions\ActivityRequests\GetUserActivityRequests;
use App\Enums\InstitutionActivityAnswer;
use App\Enums\InstitutionActivityCampaign;
use App\Enums\MeetingType;
use App\Enums\ResponsibilityPurpose;
use App\Models\Institution;
use App\Models\InstitutionActivityRequest;
use App\Models\Meeting;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $this->freezeTime();
    $this->tenant = Tenant::query()->firstOrFail();
    $this->recipient = makeUser($this->tenant);
    $this->institution = $this->recipient->duties()->firstOrFail()->institution;
    $this->history = app(GetUserActivityRequests::class);
});

test('personal history requires authentication', function (): void {
    $this->get(route('profile.activityRequests'))->assertRedirect(route('login'));
});

test('personal history stays self scoped without any administrative permission or current duty', function (): void {
    $this->recipient->dutiables()->update(['end_date' => today()->subDay()]);
    $own = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    InstitutionActivityRequest::factory()->create(['institution_id' => $this->institution->id]);

    asUser($this->recipient)->get(route('profile.activityRequests', ['recipient_id' => User::factory()->create()->id]))
        ->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/ShowMyActivityRequests')
        ->has('activityRequests.data', 1)
        ->where('activityRequests.data.0.id', $own->id)
        ->where('activityRequests.data.0.status', 'pending')
        ->where('activityRequests.data.0.answer_url', $own->answerUrl()));
});

test('user record history is deferred and restricted per institution before pagination', function (): void {
    $viewer = makeTenantUserWithRole(ResponsibilitySeeder::REP_COORDINATION, $this->tenant);
    $visible = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    $foreign = Institution::factory()->for(Tenant::query()->whereKeyNot($this->tenant->id)->firstOrFail())->create();
    InstitutionActivityRequest::factory()->count(21)->create(['recipient_id' => $this->recipient->id, 'institution_id' => $foreign->id]);

    asUser($viewer)->get(route('users.show', $this->recipient))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.viewActivityRequests', true)->missing('activityRequests')
            ->loadDeferredProps('activityRequests', fn (Assert $reload) => $reload
                ->has('activityRequests.data', 1)
                ->where('activityRequests.data.0.id', $visible->id)
                ->where('activityRequests.data.0.answer_url', null)
                ->where('activityRequests.next_page', null)));
});

test('reading a user alone gives no request history even on a partial reload', function (): void {
    $viewer = makeUser($this->tenant);
    $role = Role::create(['name' => 'Test user reader', 'guard_name' => 'web']);
    $role->givePermissionTo('users.read.padalinys');
    $viewer->duties()->firstOrFail()->assignRole($role);
    InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);

    asUser($viewer)->get(route('users.show', $this->recipient))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('can.viewActivityRequests', false)
            ->loadDeferredProps('activityRequests', fn (Assert $reload) => $reload->has('activityRequests.data', 0)));
});

test('a person without user read access cannot open another user record', function (array $query): void {
    asUser($this->recipient)->get(route('users.show', [
        'user' => User::factory()->create(),
        ...$query,
    ]))->assertForbidden();
})->with(['valid' => [[]], 'malformed history page' => [['activity_requests_page' => ['x']]]]);

test('personal history ignores an invalid optional page', function (): void {
    $own = InstitutionActivityRequest::factory()->create([
        'recipient_id' => $this->recipient->id,
        'institution_id' => $this->institution->id,
    ]);

    asUser($this->recipient)->get(route('profile.activityRequests', ['activity_requests_page' => ['x']]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('activityRequests.data.0.id', $own->id)
            ->where('activityRequests.page', 1)
        );
});

test('institution specific coordination reveals only that institutions requests', function (): void {
    stripPurposePermissions(ResponsibilityPurpose::StudentRepCoordination);
    $viewer = makeUser($this->tenant);
    ResponsibilityGrant::factory()->forDuty($viewer->duties()->firstOrFail())->forInstitution($this->institution)->create();
    $visible = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => Institution::factory()->for($this->tenant)]);

    $history = $this->history->history($this->recipient, $viewer);

    expect(array_column($history['data'], 'id'))->toBe([$visible->id])
        ->and($history['data'][0]['answer_url'])->toBeNull();
});

test('global institution editors and super administrators see requests across tenants', function (string $role): void {
    $viewer = $role === config('permission.super_admin_role_name')
        ? makeAdminUser($this->tenant) : makeTenantUserWithRole($role, $this->tenant);
    InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id]);

    $history = $this->history->history($this->recipient, $viewer);

    expect($history['data'])->toHaveCount(2)
        ->and(array_column($history['data'], 'answer_url'))->toBe([null, null]);
})->with([ResponsibilitySeeder::FULL_ADMIN, 'Super Admin']);

test('history preserves both campaign types and status precedence', function (array $state, string $expected): void {
    $request = InstitutionActivityRequest::factory()->create([
        'recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id,
        'campaign_type' => InstitutionActivityCampaign::MissingMeetings, ...$state,
    ]);

    $row = $this->history->history($this->recipient, $this->recipient)['data'][0];

    expect($row['status'])->toBe($expected)
        ->and($row['campaign_type'])->toBe('missing_meetings')
        ->and($row['answer_url'])->toBe($expected === 'pending' ? $request->answerUrl() : null);
})->with([
    'pending' => [[], 'pending'],
    'answered wins' => [fn () => ['answer' => InstitutionActivityAnswer::NotMet, 'answered_at' => now(), 'resolved_at' => now(), 'expires_at' => today()->subDay()], 'answered'],
    'resolved wins' => [fn () => ['resolved_at' => now(), 'expires_at' => today()->subDay()], 'resolved'],
    'expired' => [fn () => ['expires_at' => today()->subDay()], 'expired'],
]);

test('meeting results keep the date but omit the link and exact details when the meeting is restricted', function (): void {
    $meeting = Meeting::factory()->create(['type' => MeetingType::Email]);
    $request = InstitutionActivityRequest::factory()->answered()->create([
        'recipient_id' => $this->recipient->id,
        'institution_id' => $this->institution->id,
        'meeting_id' => $meeting->id,
    ]);
    $request->meetings()->attach($meeting);

    $restricted = $this->history->history($this->recipient, $this->recipient)['data'][0]['meetings'];
    $visible = $this->history->history($this->recipient, makeAdminUser($this->tenant))['data'][0]['meetings'];

    expect($restricted)->toBe([[
        'id' => $meeting->id,
        'date' => $meeting->start_time->toDateString(),
        'url' => null,
    ]])->and($visible)->toBe([[
        'id' => $meeting->id,
        'date' => $meeting->start_time->toDateString(),
        'url' => route('meetings.show', $meeting),
        'start_time' => $meeting->start_time->toISOString(),
        'type' => 'email',
    ]]);
});

test('history puts pending requests first and paginates twenty at a time', function (): void {
    InstitutionActivityRequest::factory()->count(20)->answered()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    $pending = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id, 'created_at' => today()->subDay()]);

    $first = $this->history->history($this->recipient, $this->recipient);
    $second = $this->history->history($this->recipient, $this->recipient, 2);

    expect($first['data'])->toHaveCount(20)
        ->and($first['data'][0]['id'])->toBe($pending->id)
        ->and($first['next_page'])->toBe(2)
        ->and($second['data'])->toHaveCount(1)
        ->and($second['page'])->toBe(2)
        ->and($second['next_page'])->toBeNull();
});

test('home groups own pending requests by institution, opens the earliest expiring and reports the total', function (): void {
    $first = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id, 'expires_at' => today()->addDay()]);
    InstitutionActivityRequest::factory()->count(3)->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    InstitutionActivityRequest::factory()->answered()->create(['recipient_id' => $this->recipient->id]);
    InstitutionActivityRequest::factory()->expired()->create(['recipient_id' => $this->recipient->id]);
    InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'resolved_at' => now()]);
    InstitutionActivityRequest::factory()->create(['institution_id' => $this->institution->id]);
    $deleted = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id]);
    $deleted->institution->delete();

    asUser($this->recipient)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('pendingInstitutionRequests.total', 4)
        ->has('pendingInstitutionRequests.items', 1)
        ->where('pendingInstitutionRequests.items.0.id', (string) $this->institution->id)
        ->where('pendingInstitutionRequests.items.0.activity_request.id', $first->id)
        ->where('pendingInstitutionRequests.items.0.activity_request.answer_url', $first->answerUrl())
        ->where('pendingInstitutionRequests.items.0.activity_request.pending_count', 4));
});

test('recipient answer links retain the original expiry and opening one records nothing', function (): void {
    $request = InstitutionActivityRequest::factory()->create(['recipient_id' => $this->recipient->id, 'institution_id' => $this->institution->id]);
    $url = $this->history->history($this->recipient, $this->recipient)['data'][0]['answer_url'];

    expect(URL::hasValidSignature(Request::create($url)))->toBeTrue();
    asUser($this->recipient)->get($url)->assertOk();
    expect($request->fresh()->answered_at)->toBeNull();
    $this->travelTo($request->expires_at->addSecond());
    $this->get($url)->assertForbidden();
});

test('open missing-meetings requests expose incomplete meeting counts in home summary and personal history', function (): void {
    $meeting = Meeting::factory()->hasAttached($this->institution)->create(['start_time' => now()->subDays(3)]);
    $missing = InstitutionActivityRequest::factory()->create([
        'recipient_id' => $this->recipient->id,
        'institution_id' => $this->institution->id,
        'campaign_type' => InstitutionActivityCampaign::MissingMeetings,
        'period_start' => today()->subMonth(),
        'period_end' => today(),
    ]);

    asUser($this->recipient)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('pendingInstitutionRequests.items.0.activity_request.incomplete_meetings_count', 1));

    expect($this->history->history($this->recipient, $this->recipient)['data'][0]['incomplete_meetings_count'])->toBe(1);

    $meeting->agendaItems()->create(['title' => ['lt' => 'Informacinis'], 'type' => 'informational', 'order' => 1]);

    asUser($this->recipient)->get(route('dashboard'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('pendingInstitutionRequests.items.0.activity_request.incomplete_meetings_count', 0));

    expect($this->history->history($this->recipient, $this->recipient)['data'][0]['incomplete_meetings_count'])->toBe(0)
        ->and($missing->fresh()->isOpen())->toBeTrue();
});
