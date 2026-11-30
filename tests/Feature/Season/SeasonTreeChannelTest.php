<?php

use App\Models\User;
use App\Settings\SeasonSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb' => [
            'driver' => 'reverb',
            'key' => 'tree-key',
            'secret' => 'tree-secret',
            'app_id' => 'tree-app',
            'options' => ['cluster' => 'eu', 'useTLS' => true],
        ],
    ]);
    Broadcast::purge('reverb');
    require base_path('routes/channels.php');
    config(['app.timezone' => 'Europe/Vilnius']);
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();
});

test('any signed in member can join the tree presence channel with their id, name and photo', function (): void {
    $user = User::factory()->create();

    $response = asUser($user)->postJson('/broadcasting/auth', [
        'channel_name' => 'presence-season-tree.2026', 'socket_id' => '123.456',
    ])->assertOk()->assertJsonStructure(['auth', 'channel_data']);

    expect(json_decode($response->json('channel_data'), true, flags: JSON_THROW_ON_ERROR))->toBe([
        'user_id' => $user->id, 'user_info' => ['id' => $user->id, 'name' => $user->name, 'profile_photo_path' => $user->profile_photo_path],
    ]);
});

test('a member pretending to be the turtle has an aliased signed presence identity', function (): void {
    $user = User::factory()->create([
        'name' => 'Ieva Petraitytė',
        'profile_photo_path' => '/images/ieva.jpg',
        'ui_preferences' => ['season_tree_alias' => true],
    ]);

    $response = asUser($user)->postJson('/broadcasting/auth', [
        'channel_name' => 'presence-season-tree.2026', 'socket_id' => '123.456',
    ])->assertOk();

    $data = json_decode($response->json('channel_data'), true, flags: JSON_THROW_ON_ERROR);
    $info = $data['user_info'];

    expect($info['id'])->toStartWith('turtle-')->not->toBe($user->id)
        ->and($data['user_id'])->toBe($info['id'])
        ->and($info['name'])->toBe(__('season.tree.alias_name'))
        ->and($info['profile_photo_path'])->toBe('/logos/emblems/turtle-santa.svg')
        ->and($info['alias'])->toBeTrue()
        ->and($response->json('auth'))->toBe('tree-key:'.hash_hmac(
            'sha256', '123.456:presence-season-tree.2026:'.$response->json('channel_data'), 'tree-secret',
        ));
});

test('only this season\'s tree has a live channel', function (string $year): void {
    asUser(User::factory()->create())->postJson('/broadcasting/auth', [
        'channel_name' => "presence-season-tree.{$year}", 'socket_id' => '123.456',
    ])->assertForbidden();
})->with(['last year' => '2025', 'next year' => '2027', 'not a year' => 'abc']);

test('the current season stops accepting presence members at the tree lock', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-25 00:00:00', 'Europe/Vilnius'));

    asUser(User::factory()->create())->postJson('/broadcasting/auth', [
        'channel_name' => 'presence-season-tree.2026', 'socket_id' => '123.456',
    ])->assertForbidden();
});

test('guests cannot join the tree presence channel', function (): void {
    $this->postJson('/broadcasting/auth', [
        'channel_name' => 'presence-season-tree.2026', 'socket_id' => '123.456',
    ])->assertUnauthorized();
});
