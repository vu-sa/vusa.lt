<?php

use App\Models\Cadence;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow('2026-09-20');

    $this->tenant = Tenant::query()->first();
    $this->admin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $this->tenant);
    $this->institution = Institution::factory()->for($this->tenant)->create();
    $this->duty = Duty::factory()->for($this->institution)->create();
});

afterEach(fn () => Carbon::setTestNow());

test('lists the global terms newest first and marks the current one', function (): void {
    Cadence::factory()->forYear(2025)->create();
    Cadence::factory()->forYear(2026)->create();

    $this->duty->update([
        'email' => 'atstovas@vusa.lt',
        'description' => ['lt' => '<p>Atstovauja studentams.</p>', 'en' => '<p>Represents students.</p>'],
    ]);

    $response = asUser($this->admin)
        ->getJson(route('api.v1.admin.duties.cadences', $this->duty))
        ->assertOk();

    expect($response->json('data.*.start_date'))->toBe(['2026-07-01', '2025-07-01'])
        ->and($response->json('data.*.is_current'))->toBe([true, false])
        ->and($response->json('data.0.label'))->toBe('2026–2027')
        ->and($response->json('meta.duty'))->toBe([
            'email' => 'atstovas@vusa.lt',
            'description' => ['lt' => '<p>Atstovauja studentams.</p>', 'en' => '<p>Represents students.</p>'],
        ]);
});

test('a duty following a conference exposes recorded and projected windows', function (): void {
    $shared = Cadence::factory()->forYear(2026)->create();
    Cadence::factory()->forYear(2027)->create();
    $conference = Institution::factory()->for($this->tenant)->create();
    $meeting = Meeting::factory()->hasAttached($conference)->create(['start_time' => '2026-05-18 10:00']);
    $conference->cadenceStarts()->create(['cadence_id' => $shared->id, 'date' => '2026-05-18', 'meeting_id' => $meeting->id]);
    $this->duty->forceFill(['cadence_institution_id' => $conference->id])->save();
    $this->admin->givePermissionTo('meetings.read.padalinys');

    asUser($this->admin)->getJson(route('api.v1.admin.duties.cadences', $this->duty))->assertOk()
        ->assertJsonPath('data.0.start_date', '2027-05-18')
        ->assertJsonPath('data.0.projected', true)
        ->assertJsonPath('data.0.start_meeting', null)
        ->assertJsonPath('data.1.id', $shared->id)
        ->assertJsonPath('data.1.label', '2026–2027')
        ->assertJsonPath('data.1.begins_together', true)
        ->assertJsonPath('data.1.start_meeting.id', $meeting->id)
        ->assertJsonPath('data.1.start_meeting.institution.id', $conference->id);
});

test('someone who cannot staff the duty is refused', function (): void {
    asUser(makeUser($this->tenant))
        ->getJson(route('api.v1.admin.duties.cadences', $this->duty))
        ->assertForbidden();
});

test('an admin of another tenant is refused', function (): void {
    $otherAdmin = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->whereKeyNot($this->tenant->id)->first());

    asUser($otherAdmin)
        ->getJson(route('api.v1.admin.duties.cadences', $this->duty))
        ->assertForbidden();
});
