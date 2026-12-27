<?php

use App\Models\Institution;
use App\Models\InstitutionType;
use App\Models\Meeting;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Settings\MeetingSettings;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb' => [
            'driver' => 'reverb',
            'key' => 'record-key',
            'secret' => 'record-secret',
            'app_id' => 'record-app',
            'options' => ['cluster' => 'eu', 'useTLS' => true],
        ],
    ]);
    Broadcast::purge('reverb');
    require base_path('routes/channels.php');
});

test('only full meeting viewers may authenticate to the channel for an existing untrashed meeting', function (): void {
    $tenant = Tenant::query()->first();
    $reader = makeTenantUserWithPermissions(['meetings.read.padalinys'], $tenant);
    $outsider = makeUser($tenant);
    $institution = Institution::factory()->for($tenant)->create();
    $meeting = Meeting::factory()->hasAttached($institution)->create(['start_time' => now()->subDay()]);
    $payload = ['channel_name' => "private-records.meeting.{$meeting->id}", 'socket_id' => '123.456'];

    asUser($reader)->postJson('/broadcasting/auth', $payload)->assertOk()->assertJsonStructure(['auth']);
    asUser($outsider)->postJson('/broadcasting/auth', $payload)->assertForbidden();

    $publicType = InstitutionType::factory()->create();
    $institution->types()->attach($publicType);
    app(MeetingSettings::class)->fill(['public_meeting_institution_type_ids' => [$publicType->id]])->save();
    asUserWithInertia($outsider)->get(route('meetings.show', $meeting))->assertOk()->assertJsonPath('props.readOnly', true);
    asUser($outsider)->postJson('/broadcasting/auth', $payload)->assertForbidden();

    asUser($reader)->postJson('/broadcasting/auth', [...$payload, 'channel_name' => "private-records.unknown.{$meeting->id}"])->assertForbidden();
    asUser($reader)->postJson('/broadcasting/auth', [...$payload, 'channel_name' => 'private-records.meeting.missing'])->assertForbidden();

    $meeting->delete();
    asUser($reader)->postJson('/broadcasting/auth', $payload)->assertForbidden();
});

test('a reservation participant can authenticate to its channel', function (): void {
    $participant = User::factory()->create();
    $reservation = Reservation::factory()->hasAttached($participant)->create();
    $payload = ['channel_name' => "private-records.reservation.{$reservation->id}", 'socket_id' => '123.456'];

    asUser($participant)->postJson('/broadcasting/auth', $payload)->assertOk();
    asUser(User::factory()->create())->postJson('/broadcasting/auth', $payload)->assertForbidden();
});

test('document discovery channel membership follows document creation permission', function (): void {
    $tenant = Tenant::query()->first();
    $creator = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_MEETINGS, $tenant);
    $payload = ['channel_name' => 'private-document-discovery', 'socket_id' => '123.456'];

    asUser($creator)->postJson('/broadcasting/auth', $payload)->assertOk();
    asUser(makeUser($tenant))->postJson('/broadcasting/auth', $payload)->assertForbidden();
});

test('a notification channel belongs to one user, however alike the ids start', function (): void {
    $owner = User::factory()->create(['id' => '01k9e4zzzzzzzzzzzzzzzzzzz1']);
    $other = User::factory()->create(['id' => '01k9e4zzzzzzzzzzzzzzzzzzz2']);
    $payload = ['channel_name' => "private-App.Models.User.{$owner->id}", 'socket_id' => '123.456'];

    asUser($owner)->postJson('/broadcasting/auth', $payload)->assertOk()->assertJsonStructure(['auth']);
    asUser($other)->postJson('/broadcasting/auth', $payload)->assertForbidden();
});
