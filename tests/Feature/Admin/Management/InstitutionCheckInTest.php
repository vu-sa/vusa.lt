<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\InstitutionCheckIn;
use App\Models\Meeting;
use App\Models\ResponsibilityGrant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CheckInService;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

pest()->use(RefreshDatabase::class);

test('allows creating check-in with past start date', function (): void {
    $tenant = Tenant::factory()->create();
    $user = makeUser($tenant);
    $user->givePermissionTo('institutions.update.padalinys');
    $institution = Institution::factory()->for($tenant)->create();

    $startDateTime = now()->subMonths(6)->startOfDay();
    $endDateTime = now()->subMonths(5)->startOfDay();
    $startDate = $startDateTime->toDateString();
    $endDate = $endDateTime->toDateString();

    $response = asUser($user)->post(route('institutions.check-ins.store', $institution), [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'note' => 'Test past check-in',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $this->assertDatabaseHas('institution_check_ins', [
        'institution_id' => $institution->id,
        'user_id' => $user->id,
        'start_date' => $startDateTime->toDateString(),
        'end_date' => $endDateTime->toDateString(),
    ]);
});

test('rejects a check-in period that contains a recorded meeting', function (): void {
    $tenant = Tenant::factory()->create();
    $user = makeUser($tenant);
    $user->givePermissionTo('institutions.update.padalinys');
    $institution = Institution::factory()->for($tenant)->create();
    $meeting = Meeting::factory()->create(['start_time' => now()->subDays(10)]);
    $meeting->institutions()->attach($institution->id);

    asUser($user)->post(route('institutions.check-ins.store', $institution), [
        'start_date' => now()->subMonth()->toDateString(),
        'end_date' => now()->addWeek()->toDateString(),
    ])->assertSessionHasErrors(['start_date']);

    expect($institution->checkIns()->count())->toBe(0);
});

test('rejects check-in end date beyond three months', function (): void {
    $tenant = Tenant::factory()->create();
    $user = makeUser($tenant);
    $user->givePermissionTo('institutions.update.padalinys');
    $institution = Institution::factory()->for($tenant)->create();

    $startDate = now()->toDateString();
    $endDate = now()->addMonths(3)->addDay()->toDateString();

    $response = asUser($user)->post(route('institutions.check-ins.store', $institution), [
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);

    $response->assertSessionHasErrors(['end_date']);

    $this->assertDatabaseMissing('institution_check_ins', [
        'institution_id' => $institution->id,
        'user_id' => $user->id,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
});

test('a coordinator can clear active reports for the institution they coordinate', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $institution = Institution::factory()->for($tenant)->create();
    $coordinator = makeUser($tenant);
    $duty = $coordinator->duties()->firstOrFail();
    ResponsibilityGrant::factory()->forDuty($duty)->forInstitution($institution)->create();
    $report = InstitutionCheckIn::factory()->for($institution)->create([
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
    ]);

    asUser($coordinator)->delete(route('institutions.check-ins.destroyActive', $institution))->assertRedirect();

    expect($report->fresh())->toBeNull();
});

test('a member can clear their active report on the afternoon of its last day', function (): void {
    $member = makeUser(Tenant::query()->firstOrFail());
    $institution = $member->duties()->firstOrFail()->institution;

    $this->travelTo(today()->setTime(15, 0), function () use ($member, $institution): void {
        $report = InstitutionCheckIn::factory()->for($institution)->for($member)->create([
            'start_date' => today()->subDay()->toDateString(),
            'end_date' => today()->toDateString(),
        ]);

        asUser($member)->delete(route('institutions.check-ins.destroyActive', $institution))->assertRedirect();

        expect($report->fresh())->toBeNull();
    });
});

test('institution update permission in another padalinys cannot clear reports here', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $otherTenant = Tenant::query()->whereKeyNot($tenant->id)->firstOrFail();
    $institution = Institution::factory()->for($tenant)->create();
    $outsider = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $otherTenant);
    $report = InstitutionCheckIn::factory()->for($institution)->create([
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
    ]);

    asUser($outsider)->delete(route('institutions.check-ins.destroyActive', $institution))->assertForbidden();

    expect($report->fresh())->not->toBeNull();
});

test('a member clears only their own active report', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $institution = Institution::factory()->for($tenant)->create();
    $duty = Duty::factory()->for($institution)->create();
    $member = makeUser($tenant);
    $member->duties()->attach($duty, ['start_date' => now()->subMonth()->toDateString()]);
    $own = InstitutionCheckIn::factory()->for($institution)->for($member)->create([
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
    ]);
    $other = InstitutionCheckIn::factory()->for($institution)->create([
        'start_date' => now()->subDay()->toDateString(),
        'end_date' => now()->addMonth()->toDateString(),
    ]);

    asUser($member)->delete(route('institutions.check-ins.destroyActive', $institution))->assertRedirect();

    expect($own->fresh())->toBeNull()
        ->and($other->fresh())->not->toBeNull();

    asUser($member)->delete(route('institutions.check-ins.destroyActive', $institution))->assertForbidden();
});

test('a member reports a period without meetings, an outsider cannot', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $member = makeUser($tenant);
    $institution = $member->duties()->firstOrFail()->institution;
    $outsider = makeUser($tenant);
    $period = ['start_date' => now()->toDateString(), 'end_date' => now()->addMonth()->toDateString()];

    asUser($outsider)->post(route('institutions.check-ins.store', $institution), $period)->assertForbidden();
    asUser($member)->post(route('institutions.check-ins.store', $institution), $period)->assertSessionHasNoErrors();

    expect($institution->checkIns()->sole()->user_id)->toBe($member->id);
});

test('a former institution member cannot create or view a check-in', function (): void {
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $duty = Duty::factory()->for($institution)->create();
    $formerMember = User::factory()->hasAttached($duty, [
        'start_date' => now()->subYears(3),
        'end_date' => now()->subYears(2),
    ])->create();
    $report = InstitutionCheckIn::factory()->for($institution)->create();

    asUser($formerMember)->post(route('institutions.check-ins.store', $institution), [
        'start_date' => today()->toDateString(),
        'end_date' => today()->addWeek()->toDateString(),
    ])->assertForbidden();

    $this->assertDatabaseMissing('institution_check_ins', [
        'institution_id' => $institution->id,
        'user_id' => $formerMember->id,
    ]);
    expect(Gate::forUser($formerMember)->allows('view', $report))->toBeFalse();
});

test('a member with a non-ended term can create and view check-ins', function (int $startInMonths): void {
    $institution = Institution::factory()->for(Tenant::query()->firstOrFail())->create();
    $duty = Duty::factory()->for($institution)->create();
    $member = User::factory()->hasAttached($duty, [
        'start_date' => now()->addMonths($startInMonths),
        'end_date' => null,
    ])->create();
    $report = InstitutionCheckIn::factory()->for($institution)->create();

    asUser($member)->post(route('institutions.check-ins.store', $institution), [
        'start_date' => today()->toDateString(),
        'end_date' => today()->addWeek()->toDateString(),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('institution_check_ins', [
        'institution_id' => $institution->id,
        'user_id' => $member->id,
    ]);
    expect(Gate::forUser($member)->allows('view', $report))->toBeTrue();
})->with(['a current term' => -1, 'an upcoming term' => 1]);

test('a check-in must end after it starts', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $member = makeUser($tenant);

    asUser($member)
        ->post(route('institutions.check-ins.store', $member->duties()->firstOrFail()->institution), [
            'start_date' => now()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ])
        ->assertSessionHasErrors('end_date');
});

test('recording a meeting inside a reported period ends the report the day before, or removes it', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $coordinator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $institution = Institution::factory()->for($tenant)->create();
    $shortened = InstitutionCheckIn::factory()->for($institution)->create([
        'start_date' => now()->subDays(10)->toDateString(),
        'end_date' => now()->addDays(20)->toDateString(),
    ]);
    $meetingDate = now()->addDays(5)->setTime(15, 0);

    asUser($coordinator)
        ->post(route('meetings.store'), ['start_time' => $meetingDate->toDateTimeString(), 'institution_id' => $institution->id])
        ->assertSessionHasNoErrors();

    expect($shortened->fresh()->end_date->toDateString())->toBe($meetingDate->copy()->subDay()->toDateString());

    $removed = InstitutionCheckIn::factory()->for($institution)->create([
        'start_date' => now()->addDays(30)->toDateString(),
        'end_date' => now()->addDays(60)->toDateString(),
    ]);

    asUser($coordinator)
        ->post(route('meetings.store'), ['start_time' => now()->addDays(30)->startOfDay()->toDateTimeString(), 'institution_id' => $institution->id])
        ->assertSessionHasNoErrors();

    expect($removed->fresh())->toBeNull();
});

test('a timed meeting shortens or removes a report by calendar day', function (string $meetingAt, ?string $end): void {
    $institution = Institution::factory()->create();
    $checkIn = InstitutionCheckIn::factory()->for($institution)->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-10']);

    app(CheckInService::class)->adjustForMeeting($institution, Carbon::parse($meetingAt));

    expect($checkIn->fresh()?->end_date->toDateString())->toBe($end);
})->with([
    'the day before' => ['2026-11-30 23:59', '2026-12-10'],
    'first day' => ['2026-12-01 14:00', null],
    'first day sent in UTC' => ['2026-11-30T22:30:00Z', null],
    'middle day' => ['2026-12-05 14:00', '2026-12-04'],
    'last day' => ['2026-12-10 14:00', '2026-12-09'],
    'the day after' => ['2026-12-11 00:00', '2026-12-10'],
]);
