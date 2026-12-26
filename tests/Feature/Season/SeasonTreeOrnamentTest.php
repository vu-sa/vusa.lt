<?php

use App\Actions\MergeUsers;
use App\Actions\ResolveOrnamentKinds;
use App\Events\SeasonTreeBroadcast;
use App\Models\Activity;
use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Models\TreeOrnamentHeart;
use App\Models\User;
use App\Services\TreeOrnamentPresenter;
use App\Settings\SeasonSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.timezone' => 'Europe/Vilnius']);
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->ornament_adjust_minutes = 5;
    $settings->ornament_cooldown_hours = 24;
    $settings->save();
});

function treeOrnamentInput(array $overrides = []): array
{
    return array_replace(['kind' => 'bulb', 'color' => '#c82032', 'string_length' => 54, 'x' => 0.5, 'y' => 0.6], $overrides);
}

test('signed-in users receive only the current tree badge looks keyed by user id', function (): void {
    [$first, $second] = User::factory()->count(2)->create();
    TreeOrnament::factory()->for($first)->create(['second_color' => '#3f86c9', 'greeting' => 'Hello']);
    TreeOrnament::factory()->for($second)->create(['kind' => 'logo-turtle', 'color' => null, 'finish' => 'gilded']);
    TreeOrnament::factory()->for($first)->create(['year' => 2025]);

    asUser($first)->getJson(route('api.v1.admin.seasonTree.badges'))->assertOk()->assertExactJson([
        'success' => true,
        'data' => [
            $first->id => ['kind' => 'bulb', 'color' => '#c82032', 'second_color' => '#3f86c9', 'finish' => 'plywood'],
            $second->id => ['kind' => 'logo-turtle', 'color' => null, 'second_color' => null, 'finish' => 'gilded'],
        ],
    ]);
});

test('badges serialize as an empty object outside the season even with a cached tree', function (): void {
    $user = User::factory()->create();
    TreeOrnament::factory()->for($user)->create();
    $url = route('api.v1.admin.seasonTree.badges');
    $this->travelTo(CarbonImmutable::parse('2027-01-06 23:59:00', 'Europe/Vilnius'));
    asUser($user)->getJson($url)->assertOk()->assertJsonPath("data.{$user->id}.kind", 'bulb');
    $this->travel(2)->minutes();

    $response = $this->getJson($url)->assertOk();

    expect(json_decode($response->getContent())->data)->toEqual((object) []);
});

test('hanging and changing an ornament refresh the cached badge map', function (): void {
    $user = User::factory()->create();
    $badges = route('api.v1.admin.seasonTree.badges');
    $save = route('api.v1.admin.seasonTree.ornament.save', 2026);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->getJson($badges)->assertOk()->assertJsonPath('data', []);
    $this->putJson($save, treeOrnamentInput())->assertOk();
    $this->getJson($badges)->assertOk()->assertJsonPath("data.{$user->id}.color", '#c82032');

    $this->putJson($save, treeOrnamentInput(['color' => '#3f86c9']))->assertOk();
    $this->getJson($badges)->assertOk()->assertJsonPath("data.{$user->id}.color", '#3f86c9');
    Event::assertDispatchedTimes(SeasonTreeBroadcast::class, 2);
});

test('deleting an ornament clears its cached badge after commit', function (bool $cascade): void {
    $viewer = User::factory()->create();
    $owner = User::factory()->create();
    $ornament = TreeOrnament::factory()->for($owner)->create();
    $url = route('api.v1.admin.seasonTree.badges');

    asUser($viewer)->getJson($url)->assertOk()->assertJsonPath("data.{$owner->id}.kind", 'bulb');

    DB::transaction(function () use ($owner, $ornament, $cascade): void {
        if ($cascade) {
            $owner->forceDelete();
        } else {
            $ornament->delete();
        }

        expect(TreeOrnamentPresenter::badges(2026))->toHaveKey($owner->id);
    });

    $this->getJson($url)->assertOk()->assertJsonMissingPath("data.{$owner->id}");
})->with(['directly' => false, 'when the owner is permanently deleted' => true]);

test('merging accounts refreshes the badge maps for each affected year', function (): void {
    $kept = User::factory()->create();
    $source = User::factory()->create(['name' => $kept->name]);
    TreeOrnament::factory()->for($source)->create();
    TreeOrnament::factory()->for($source)->create(['year' => 2025]);

    expect(TreeOrnamentPresenter::badges(2026))->toHaveKey($source->id)
        ->and(TreeOrnamentPresenter::badges(2025))->toHaveKey($source->id);

    MergeUsers::execute($kept, collect([$source]), $kept->email);

    expect(array_keys(TreeOrnamentPresenter::badges(2026)))->toBe([$kept->id])
        ->and(array_keys(TreeOrnamentPresenter::badges(2025)))->toBe([$kept->id]);
});

test('guests cannot read tree badges', function (): void {
    $this->getJson(route('api.v1.admin.seasonTree.badges'))->assertUnauthorized();
});

test('hanging an ornament returns the shared payload and broadcasts it to other sockets', function (): void {
    $user = makeUser(Tenant::query()->first());
    Event::fake([SeasonTreeBroadcast::class]);

    $response = asUser($user)->withHeader('X-Socket-ID', '123.456')
        ->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput([
            'user_id' => User::factory()->create()->id, 'year' => 2025, 'greeting_hidden_at' => now(),
        ]))->assertOk()->assertJsonPath('success', true)
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.tenant', $user->current_duties->first()->institution->tenant->shortname)
        ->assertJsonPath('data.x', 0.5)->assertJsonPath('data.hearts', 0)
        ->assertJsonPath('data.greeting_hidden', false)
        ->assertJsonStructure(['data' => ['id', 'user' => ['id', 'name'], 'tenant', 'kind', 'color', 'string_length', 'x', 'y', 'greeting', 'greeting_hidden', 'hearts', 'hung_at']]);

    $this->assertDatabaseHas('tree_ornaments', ['id' => $response->json('data.id'), 'year' => 2026, 'user_id' => $user->id]);
    Event::assertDispatched(SeasonTreeBroadcast::class, fn (SeasonTreeBroadcast $event): bool => $event->broadcastAs() === 'ornament.saved' && $event->year === 2026
        && $event->socket === '123.456'
        && ! array_key_exists('mine', $event->broadcastWith())
        && $event->broadcastWith() === Arr::except($response->json('data'), 'mine')
        && $event->broadcastOn()[0]->name === 'presence-season-tree.2026');
});

test('saving an ornament returns the same mine payload as the page at adjust and cooldown boundaries without broadcasting it', function (): void {
    $user = makeUser(Tenant::query()->first());
    $saveUrl = route('api.v1.admin.seasonTree.ornament.save', 2026);
    $pageMine = fn (): array => asUser($user)->get(route('seasonTree.show'))->assertOk()->inertiaProps('mine');
    Event::fake([SeasonTreeBroadcast::class]);

    $first = asUser($user)->putJson($saveUrl, treeOrnamentInput())->assertOk();
    expect($first->json('data.mine'))->toBe($pageMine())
        ->and($first->json('data.mine.adjustUntil'))->toBe('2026-12-10T12:05:00+02:00')
        ->and($first->json('data.mine.rehangAt'))->toBe('2026-12-11T12:00:00+02:00');
    Event::assertDispatched(SeasonTreeBroadcast::class, fn (SeasonTreeBroadcast $event): bool => ! array_key_exists('mine', $event->broadcastWith()));

    // Inside the adjust window: adjustUntil and rehangAt remain anchored to hung_at.
    $this->travel(4)->minutes();
    $adjusted = asUser($user)->putJson($saveUrl, treeOrnamentInput(['x' => 0.51]))->assertOk();
    expect($adjusted->json('data.mine'))->toBe($pageMine())
        ->and($adjusted->json('data.mine.adjustUntil'))->toBe('2026-12-10T12:05:00+02:00')
        ->and($adjusted->json('data.mine.rehangAt'))->toBe('2026-12-11T12:00:00+02:00');

    // Exact adjust boundary (unchanged PUT): adjustUntil drops to null, rehangAt stays.
    $this->travel(1)->minutes();
    $atAdjustBoundary = asUser($user)->putJson($saveUrl, treeOrnamentInput(['x' => 0.51]))->assertOk();
    expect($atAdjustBoundary->json('data.mine'))->toBe($pageMine())
        ->and($atAdjustBoundary->json('data.mine.adjustUntil'))->toBeNull()
        ->and($atAdjustBoundary->json('data.mine.rehangAt'))->toBe('2026-12-11T12:00:00+02:00');

    // Exact cooldown boundary (unchanged PUT): both windows drop to null.
    $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'Europe/Vilnius'));
    $atCooldownBoundary = asUser($user)->putJson($saveUrl, treeOrnamentInput(['x' => 0.51]))->assertOk();
    expect($atCooldownBoundary->json('data.mine'))->toBe($pageMine())
        ->and($atCooldownBoundary->json('data.mine.adjustUntil'))->toBeNull()
        ->and($atCooldownBoundary->json('data.mine.rehangAt'))->toBeNull();

    // Rehanging at the cooldown boundary starts fresh windows and still excludes mine from broadcasts.
    $rehung = asUser($user)->putJson($saveUrl, treeOrnamentInput(['x' => 0.52]))->assertOk();
    expect($rehung->json('data.mine'))->toBe($pageMine())
        ->and($rehung->json('data.mine.adjustUntil'))->toBe('2026-12-11T12:05:00+02:00')
        ->and($rehung->json('data.mine.rehangAt'))->toBe('2026-12-12T12:00:00+02:00');
    Event::assertDispatched(SeasonTreeBroadcast::class, fn (SeasonTreeBroadcast $event): bool => $event->broadcastWith()['x'] === 0.52
        && ! array_key_exists('mine', $event->broadcastWith()));

    // Greeting and moderation responses keep their existing payload without mine.
    $ornament = TreeOrnament::query()->where('user_id', $user->id)->firstOrFail();
    asUser($user)->patchJson(route('api.v1.admin.seasonTree.ornament.greeting', 2026), ['greeting' => 'Labas'])
        ->assertOk()->assertJsonMissingPath('data.mine');
    asUser(makeAdminUser())->postJson(route('api.v1.admin.seasonTree.ornaments.hideGreeting', $ornament))
        ->assertOk()->assertJsonMissingPath('data.mine');
});

test('adjustment before five minutes moves the same ornament without resetting hung_at', function (): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create();
    $hungAt = $ornament->hung_at;
    $this->travel(4)->minutes();
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['x' => 0.51]))
        ->assertOk()->assertJsonPath('data.id', $ornament->id)->assertJsonPath('data.x', 0.51);

    expect($ornament->fresh()->hung_at->equalTo($hungAt))->toBeTrue();
    $this->assertDatabaseCount('tree_ornaments', 1);
    Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->payload['x'] === 0.51);
});

test('a signed in member without duties can hang a basic ornament with no tenant', function (): void {
    $user = User::factory()->create();
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput())
        ->assertOk()->assertJsonPath('data.user.id', $user->id)->assertJsonPath('data.tenant', null);

    $this->assertDatabaseHas('tree_ornaments', ['user_id' => $user->id, 'year' => 2026]);
    Event::assertDispatched(SeasonTreeBroadcast::class);
});

test('changes at the adjustment boundary are refused until the cooldown boundary then reset hung_at', function (): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create();
    $hungAt = $ornament->hung_at;
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornament.save', 2026);
    $this->travel(5)->minutes();

    asUser($user)->putJson($url, treeOrnamentInput(['x' => 0.51]))->assertUnprocessable()
        ->assertJsonPath('message', __('season.tree_errors.cooldown'));
    expect((float) $ornament->fresh()->x)->toBe(0.5);
    Event::assertNotDispatched(SeasonTreeBroadcast::class);

    $this->travelTo($hungAt->addHours(24)->subSecond());
    asUser($user)->putJson($url, treeOrnamentInput(['color' => '#ffffff']))->assertUnprocessable();

    $this->travelTo($hungAt->addHours(24));
    asUser($user)->putJson($url, treeOrnamentInput(['x' => 0.51]))->assertOk();
    expect($ornament->fresh()->hung_at->equalTo(now()))->toBeTrue();
    Event::assertDispatched(SeasonTreeBroadcast::class);
});

test('each ornament attribute obeys the cooldown', function (array $change): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create(['hung_at' => now()->subHour()]);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput($change))
        ->assertUnprocessable()->assertJsonValidationErrors('ornament');

    expect($ornament->fresh()->kind)->toBe('bulb');
    Event::assertNotDispatched(SeasonTreeBroadcast::class);
})->with([
    'kind' => [['kind' => 'straw', 'color' => null]],
    'colour' => [['color' => '#ffffff']],
    'string' => [['string_length' => 74]],
    'position' => [['y' => 0.61]],
]);

test('an unchanged PUT during cooldown preserves hung_at without broadcasting', function (): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create(['hung_at' => now()->subHour()]);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput())->assertOk();

    expect($ornament->fresh()->hung_at->equalTo($ornament->hung_at))->toBeTrue();
    Event::assertNotDispatched(SeasonTreeBroadcast::class);
});

test('omitting looks keeps earned finishes, cords and borders except on switching to a craft ornament', function (): void {
    $user = User::factory()->create();
    TreeOrnament::factory()->for($user)->create([
        'kind' => 'logo-knf', 'color' => null, 'finish' => 'gilded', 'cord' => 'ribbon', 'border' => 'snow',
    ]);
    $url = route('api.v1.admin.seasonTree.ornament.save', 2026);

    asUser($user)->putJson($url, treeOrnamentInput(['kind' => 'logo-knf', 'color' => null, 'x' => 0.51]))->assertOk()
        ->assertJsonPath('data.finish', 'gilded')->assertJsonPath('data.cord', 'ribbon')->assertJsonPath('data.border', 'snow');

    asUser($user)->putJson($url, treeOrnamentInput(['kind' => 'straw', 'color' => null]))->assertOk()
        ->assertJsonPath('data.finish', 'plywood')->assertJsonPath('data.cord', 'ribbon')->assertJsonPath('data.border', 'snow');
});

test('ornament timing follows the configured adjustment and cooldown settings', function (): void {
    $user = makeUser(Tenant::query()->first());
    $settings = app(SeasonSettings::class);
    $settings->ornament_adjust_minutes = 10;
    $settings->ornament_cooldown_hours = 2;
    $settings->save();
    $ornament = TreeOrnament::factory()->for($user)->create();
    $hungAt = $ornament->hung_at;
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornament.save', 2026);
    $this->travel(9)->minutes();

    asUser($user)->putJson($url, treeOrnamentInput(['x' => 0.51]))->assertOk();
    expect($ornament->fresh()->hung_at->equalTo($hungAt))->toBeTrue();

    $this->travel(1)->minutes();
    asUser($user)->putJson($url, treeOrnamentInput(['x' => 0.52]))->assertUnprocessable();

    $this->travelTo($hungAt->addHours(2));
    asUser($user)->putJson($url, treeOrnamentInput(['x' => 0.52]))->assertOk();
    expect($ornament->fresh()->hung_at->equalTo(now()))->toBeTrue();
    Event::assertDispatchedTimes(SeasonTreeBroadcast::class, 2);
});

test('closed trees refuse hanging, greeting edits and hearts with 422 and no broadcast', function (string $date, bool $enabled, int $year): void {
    $user = makeAdminUser();
    $other = User::factory()->create();
    $mine = TreeOrnament::factory()->for($user)->create(['year' => $year]);
    $ornament = TreeOrnament::factory()->for($other)->create(['year' => $year]);
    $settings = app(SeasonSettings::class);
    $settings->enabled = $enabled;
    $settings->save();
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', $year), treeOrnamentInput(['x' => 0.51]))->assertUnprocessable();
    asUser($user)->patchJson(route('api.v1.admin.seasonTree.ornament.greeting', $year), ['greeting' => 'Hello'])->assertUnprocessable();
    asUser($user)->postJson(route('api.v1.admin.seasonTree.ornaments.heart', $ornament))->assertUnprocessable();

    expect($mine->fresh()->greeting)->toBeNull()
        ->and($ornament->fresh()->greeting_hidden_at)->toBeNull();
    $this->assertDatabaseCount('tree_ornament_hearts', 0);
    Event::assertNotDispatched(SeasonTreeBroadcast::class);
})->with([
    'locked' => ['2026-12-25 00:00:00', true, 2026],
    'before opening' => ['2026-11-30 12:00:00', true, 2026],
    'after season' => ['2027-02-01 12:00:00', true, 2026],
    'disabled' => ['2026-12-10 12:00:00', false, 2026],
    'wrong year' => ['2026-12-10 12:00:00', true, 2025],
]);

test('invalid ornament input is rejected with 422 without creating a row', function (array $change, string $field): void {
    $user = makeUser(Tenant::query()->first());
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput($change))
        ->assertUnprocessable()->assertJsonValidationErrors($field);

    $this->assertDatabaseCount('tree_ornaments', 0);
    Event::assertNotDispatched(SeasonTreeBroadcast::class);
})->with([
    'outside tree' => [['x' => 0.05, 'y' => 0.5], 'x'],
    'negative x' => [['x' => -0.1], 'x'],
    'y above one' => [['y' => 1.01], 'y'],
    'missing x' => [['x' => null], 'x'],
    'array coordinate' => [['y' => []], 'y'],
    'bulb missing colour' => [['color' => null], 'color'],
    'array VU SA bauble colour' => [['kind' => 'bulb-vusa', 'color' => ['#bb061e']], 'color'],
    'invalid hex' => [['color' => '#fffffg'], 'color'],
    'straw with colour' => [['kind' => 'straw'], 'color'],
    'unknown kind' => [['kind' => 'star'], 'kind'],
    'unknown logo' => [['kind' => 'logo-nope', 'color' => null], 'kind'],
    'short string' => [['string_length' => 23], 'string_length'],
    'long string' => [['string_length' => 75], 'string_length'],
    'fractional string' => [['string_length' => 54.5], 'string_length'],
]);

test('a basic straw ornament accepts a null colour and string length boundaries', function (int $length): void {
    $user = makeUser(Tenant::query()->first());
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput([
        'kind' => 'straw', 'color' => null, 'string_length' => $length,
    ]))->assertOk()->assertJsonPath('data.color', null)->assertJsonPath('data.string_length', $length);

    $this->assertDatabaseHas('tree_ornaments', ['user_id' => $user->id, 'kind' => 'straw', 'color' => null]);
    Event::assertDispatched(SeasonTreeBroadcast::class);
})->with([24, 74]);

test('the straw garden is everyone\'s now', function (): void {
    $user = User::factory()->create();
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['kind' => 'straw-garden', 'color' => null]))
        ->assertOk()->assertJsonPath('data.kind', 'straw-garden');
});

test('greetings are trimmed plain text and empty becomes null without moving the ornament', function (?string $input, ?string $stored): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create(['greeting' => null, 'hung_at' => now()->subHour()]);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->patchJson(route('api.v1.admin.seasonTree.ornament.greeting', 2026), ['greeting' => $input])
        ->assertOk()->assertJsonPath('data.greeting', $stored);

    expect($ornament->fresh()->greeting)->toBe($stored)
        ->and($ornament->fresh()->hung_at->equalTo($ornament->hung_at))->toBeTrue();

    if ($stored === null) {
        Event::assertNotDispatched(SeasonTreeBroadcast::class);
    } else {
        Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->action === 'saved' && $event->payload['greeting'] === $stored);
    }
})->with([
    'trim' => ['  Linkėjimai!  ', 'Linkėjimai!'],
    'plain text markup' => [' <b>Hello</b> ', '<b>Hello</b>'],
    'empty' => ['   ', null],
    'null' => [null, null],
    'limit' => [str_repeat('ą', 140), str_repeat('ą', 140)],
]);

test('greetings over 140 characters are rejected with 422', function (): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create(['greeting' => 'Original']);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->patchJson(route('api.v1.admin.seasonTree.ornament.greeting', 2026), ['greeting' => str_repeat('ą', 141)])
        ->assertUnprocessable()->assertJsonValidationErrors('greeting');

    expect($ornament->fresh()->greeting)->toBe('Original');
    Event::assertNotDispatched(SeasonTreeBroadcast::class);
});

test('a greeting can only update the acting users ornament', function (): void {
    $owner = makeUser(Tenant::query()->first());
    $outsider = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($owner)->create(['greeting' => 'Original']);
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornament.greeting', 2026);

    asUser($outsider)->patchJson($url, ['greeting' => 'Other', 'id' => $ornament->id, 'user_id' => $owner->id])->assertForbidden();
    expect($ornament->fresh()->greeting)->toBe('Original');
    Event::assertNotDispatched(SeasonTreeBroadcast::class);

    $own = TreeOrnament::factory()->for($outsider)->create();
    asUser($outsider)->patchJson($url, ['greeting' => 'Mine', 'id' => $ornament->id, 'user_id' => $owner->id])->assertOk();
    expect($own->fresh()->greeting)->toBe('Mine')->and($ornament->fresh()->greeting)->toBe('Original');
});

test('hearts toggle once per member across tenants and broadcast the total without viewer state', function (): void {
    $user = makeUser(Tenant::query()->first());
    $owner = makeUser(Tenant::query()->whereKeyNot($user->current_duties()->first()->institution->tenant_id)->first());
    $ornament = TreeOrnament::factory()->for($owner)->create();
    TreeOrnamentHeart::factory()->for($ornament)->create();
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornaments.heart', $ornament);

    asUser($user)->postJson($url)->assertOk()->assertExactJson([
        'success' => true, 'data' => ['id' => $ornament->id, 'hearts' => 2, 'hearted' => true],
    ]);
    $this->assertDatabaseHas('tree_ornament_hearts', ['tree_ornament_id' => $ornament->id, 'user_id' => $user->id]);
    Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->broadcastAs() === 'ornament.hearts'
        && $event->payload === ['id' => $ornament->id, 'hearts' => 2]);

    asUser($user)->postJson($url)->assertOk()->assertJsonPath('data.hearts', 1)->assertJsonPath('data.hearted', false);
    $this->assertDatabaseMissing('tree_ornament_hearts', ['tree_ornament_id' => $ornament->id, 'user_id' => $user->id]);
    Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->payload === ['id' => $ornament->id, 'hearts' => 1]);
});

test('anyone signed in sees who hearted an ornament, newest first and departed members included', function (): void {
    $viewer = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->create();
    $url = route('api.v1.admin.seasonTree.ornaments.hearts', $ornament);

    asUser($viewer)->getJson($url)->assertOk()->assertExactJson(['success' => true, 'data' => ['id' => $ornament->id, 'users' => []]]);

    [$early, $departed] = User::factory()->count(2)->create();
    TreeOrnamentHeart::factory()->for($ornament)->for($early)->create(['created_at' => now()->subHour()]);
    TreeOrnamentHeart::factory()->for($ornament)->for($departed)->create();
    TreeOrnamentHeart::factory()->for(TreeOrnament::factory())->create();
    $departed->delete();

    asUser($viewer)->getJson($url)->assertOk()
        ->assertJsonPath('data.users.*.id', [$departed->id, $early->id])
        ->assertJsonPath('data.users.0.name', $departed->name)
        ->assertJsonStructure(['data' => ['users' => [['id', 'name', 'profile_photo_path']]]]);

    $this->app['auth']->forgetGuards();
    $this->getJson($url)->assertUnauthorized();
});

test('an inherited ornament loses the new owner’s heart when accounts merge', function (): void {
    $kept = User::factory()->create();
    $source = User::factory()->create(['name' => $kept->name]);
    $ornament = TreeOrnament::factory()->for($source)->create();
    TreeOrnamentHeart::factory()->for($ornament)->for($kept)->create();

    MergeUsers::execute($kept, collect([$source]), $kept->email);

    asUser($kept)->get(route('seasonTree.show'))->assertInertia(fn (Assert $page) => $page
        ->where('mine.ornament.id', $ornament->id)
        ->where('mine.ornament.hearts', 0)
        ->where('heartedIds', []));
});

test('a member cannot heart their own ornament or moderate a greeting', function (): void {
    $user = makeUser(Tenant::query()->first());
    $ornament = TreeOrnament::factory()->for($user)->create(['greeting' => 'Hello']);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->postJson(route('api.v1.admin.seasonTree.ornaments.heart', $ornament))->assertForbidden();
    asUser($user)->postJson(route('api.v1.admin.seasonTree.ornaments.hideGreeting', $ornament))->assertForbidden();

    expect($ornament->fresh()->greeting_hidden_at)->toBeNull();
    $this->assertDatabaseCount('tree_ornament_hearts', 0);
    Event::assertNotDispatched(SeasonTreeBroadcast::class);
});

test('super admins hide and restore greetings with an audit trail and redacted broadcasts', function (string $date): void {
    $admin = makeAdminUser();
    $ornament = TreeOrnament::factory()->create(['year' => 2026, 'greeting' => 'Private greeting']);
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornaments.hideGreeting', $ornament);

    asUser($admin)->postJson($url)->assertOk()->assertJsonPath('data.greeting', null)
        ->assertJsonPath('data.greeting_hidden', true)->assertJsonPath('data.greeting_original', 'Private greeting');

    expect($ornament->fresh()->greeting_hidden_at)->not->toBeNull()
        ->and(Activity::forSubject($ornament)->causedBy($admin)->latest('id')->first()->properties->get('greeting_hidden'))->toBeTrue();
    Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->payload['greeting_hidden']
        && $event->payload['greeting'] === null && ! array_key_exists('greeting_original', $event->payload));

    asUser($admin)->postJson($url)->assertOk()->assertJsonPath('data.greeting', 'Private greeting')->assertJsonPath('data.greeting_hidden', false);
    expect($ornament->fresh()->greeting_hidden_at)->toBeNull()
        ->and(Activity::forSubject($ornament)->causedBy($admin)->count())->toBe(2);
    Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->payload['greeting'] === 'Private greeting');
})->with([
    'open' => '2026-12-10 12:00:00',
    'locked' => '2026-12-25 00:00:00',
    'after season' => '2027-02-01 12:00:00',
]);

test('tree writes enforce per-user limits while allowing catch-up door opens and leaving weather available', function (): void {
    [$first, $second] = User::factory()->count(2)->create();
    $door = route('api.v1.admin.seasonTree.doors.open', [2026, 1]);
    $ornament = route('api.v1.admin.seasonTree.ornament.save', 2026);
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($first);
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $this->putJson($ornament, treeOrnamentInput())->assertOk();
    }
    $this->putJson($ornament, treeOrnamentInput())->assertTooManyRequests();
    // Interactive catch-up actions (opening doors / hearting) keep their own headroom.
    $this->postJson($door)->assertOk();
    $this->getJson(route('api.v1.admin.weather.show', ['city' => 'invalid']))
        ->assertUnprocessable()->assertJsonValidationErrors('city');

    asUser($second)->putJson($ornament, treeOrnamentInput())->assertOk();
    Event::assertDispatchedTimes(SeasonTreeBroadcast::class, 2);
});

test('page props include my ornament windows hearts kinds and identity', function (): void {
    $user = makeUser(Tenant::query()->first());
    $mine = TreeOrnament::factory()->for($user)->create();
    $other = TreeOrnament::factory()->create();
    TreeOrnamentHeart::factory()->for($user)->for($other)->create();

    asUser($user)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('year', 2026)->where('locked', false)->has('ornaments', 2)
        ->where('heartedIds', [$other->id])->where('mine.ornament.id', $mine->id)
        ->where('mine.allowedKinds', ResolveOrnamentKinds::basic())
        ->where('mine.adjustUntil', '2026-12-10T12:05:00+02:00')
        ->where('mine.rehangAt', '2026-12-11T12:00:00+02:00')
        ->where('canModerate', false)->where('stringLength', ['min' => 24, 'max' => 74])
        ->where('me', ['id' => $user->id, 'name' => $user->name, 'alias' => false]));
});

test('a page without my ornament has null windows and an empty tree', function (): void {
    $user = makeUser(Tenant::query()->first());

    asUser($user)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('ornaments', 0)->where('heartedIds', [])->where('mine.ornament', null)
        ->where('mine.adjustUntil', null)->where('mine.rehangAt', null));
});

test('the current page drops each timing window when it expires', function (): void {
    $user = makeUser(Tenant::query()->first());
    TreeOrnament::factory()->for($user)->create();
    $this->travel(5)->minutes();

    asUser($user)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('mine.adjustUntil', null)->where('mine.rehangAt', '2026-12-11T12:00:00+02:00'));

    $this->travelTo(CarbonImmutable::parse('2026-12-11 12:00:00', 'Europe/Vilnius'));
    asUser($user)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('mine.adjustUntil', null)->where('mine.rehangAt', null));
});

test('past trees retain ornaments and hearts but offer no kinds or expired windows', function (): void {
    $user = makeUser(Tenant::query()->first());
    $mine = TreeOrnament::factory()->for($user)->create();
    $other = TreeOrnament::factory()->create();
    TreeOrnamentHeart::factory()->for($user)->for($other)->create();
    $this->travelTo(CarbonImmutable::parse('2027-03-01 12:00:00', 'Europe/Vilnius'));

    asUser($user)->get(route('seasonTree.show', 2026))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('locked', true)->has('ornaments', 2)->where('heartedIds', [$other->id])
        ->where('mine.ornament.id', $mine->id)->where('mine.allowedKinds', [])
        ->where('mine.adjustUntil', null)->where('mine.rehangAt', null));
});

test('hidden greeting originals are visible only to the author and super admins', function (): void {
    $owner = makeUser(Tenant::query()->first());
    $viewer = makeUser(Tenant::query()->first());
    $admin = makeAdminUser();
    $ornament = TreeOrnament::factory()->for($owner)->create(['greeting' => 'Hidden text', 'greeting_hidden_at' => now()]);

    asUser($viewer)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('ornaments.0.greeting', null)->where('ornaments.0.greeting_hidden', true)->missing('ornaments.0.greeting_original'));
    asUser($owner)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('ornaments.0.greeting_original', 'Hidden text')->where('mine.ornament.greeting_original', 'Hidden text'));
    asUser($admin)->get(route('seasonTree.show'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('ornaments.0.greeting_original', 'Hidden text')->where('canModerate', true));

    Event::fake([SeasonTreeBroadcast::class]);
    asUser($owner)->patchJson(route('api.v1.admin.seasonTree.ornament.greeting', 2026), ['greeting' => 'Edited hidden text'])->assertOk();
    Event::assertDispatched(SeasonTreeBroadcast::class, fn ($event): bool => $event->payload['greeting'] === null
        && ! array_key_exists('greeting_original', $event->payload));
    expect($ornament->fresh()->greeting_hidden_at)->not->toBeNull();
});

test('guests cannot use tree write endpoints', function (): void {
    $ornament = TreeOrnament::factory()->create();

    $this->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput())->assertUnauthorized();
    $this->patchJson(route('api.v1.admin.seasonTree.ornament.greeting', 2026), ['greeting' => 'Hello'])->assertUnauthorized();
    $this->postJson(route('api.v1.admin.seasonTree.ornaments.heart', $ornament))->assertUnauthorized();
    $this->postJson(route('api.v1.admin.seasonTree.ornaments.hideGreeting', $ornament))->assertUnauthorized();
});

test('members can save each new craft ornament', function (string $kind): void {
    $user = User::factory()->create();
    Event::fake([SeasonTreeBroadcast::class]);
    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['kind' => $kind, 'color' => null]))
        ->assertOk()->assertJsonPath('data.kind', $kind);
    $this->assertDatabaseHas('tree_ornaments', ['user_id' => $user->id, 'kind' => $kind]);
})->with(['paper-star', 'felt-mitten', 'ceramic-bell', 'wood-bird', 'straw-garden']);

test('members without a hung FFSA light bulb cannot choose one', function (): void {
    $user = User::factory()->create();

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['kind' => 'logo-ff-lempute', 'color' => null]))
        ->assertUnprocessable()->assertJsonValidationErrors('kind');

    $this->assertDatabaseMissing('tree_ornaments', ['user_id' => $user->id]);
});

test('a bauble can blend into a second colour, other ornaments cannot', function (): void {
    $user = User::factory()->create();
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornament.save', 2026);

    asUser($user)->putJson($url, treeOrnamentInput(['second_color' => '#3F86C9']))
        ->assertOk()->assertJsonPath('data.color', '#c82032')->assertJsonPath('data.second_color', '#3f86c9');
    asUser(User::factory()->create())->putJson($url, treeOrnamentInput(['kind' => 'straw', 'color' => null, 'second_color' => '#3f86c9']))
        ->assertUnprocessable()->assertJsonValidationErrors('second_color');
    asUser(User::factory()->create())->putJson($url, treeOrnamentInput(['second_color' => 'blue']))
        ->assertUnprocessable()->assertJsonValidationErrors('second_color');
});

test('a classic bauble can use the rainbow colour variant without a second colour', function (): void {
    $user = User::factory()->create();
    Event::fake([SeasonTreeBroadcast::class]);
    $url = route('api.v1.admin.seasonTree.ornament.save', 2026);

    asUser($user)->putJson($url, treeOrnamentInput(['color' => 'RAINBOW', 'second_color' => null]))
        ->assertOk()->assertJsonPath('data.color', 'rainbow')->assertJsonPath('data.second_color', null);
    asUser(User::factory()->create())->putJson($url, treeOrnamentInput(['color' => 'rainbow', 'second_color' => '#3f86c9']))
        ->assertUnprocessable()->assertJsonValidationErrors('second_color');
    asUser(User::factory()->create())->putJson($url, treeOrnamentInput(['kind' => 'bulb-vusa', 'color' => 'rainbow']))
        ->assertUnprocessable()->assertJsonValidationErrors('color');
    asUser(User::factory()->create())->putJson($url, treeOrnamentInput(['second_color' => 'rainbow']))
        ->assertUnprocessable()->assertJsonValidationErrors('second_color');
});

test('the VU SA bauble is everyone\'s and comes only in its four colourways', function (string $color, bool $accepted): void {
    $response = asUser(makeUser(Tenant::query()->first()))
        ->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['kind' => 'bulb-vusa', 'color' => $color]));

    $accepted
        ? $response->assertOk()->assertJsonPath('data.kind', 'bulb-vusa')->assertJsonPath('data.color', $color)
        : $response->assertUnprocessable()->assertJsonValidationErrors('color');
})->with([
    'red' => ['#bb061e', true],
    'dark' => ['#1a1512', true],
    'any other colour' => ['#c82032', false],
]);

test('an uppercase VU SA bauble colour is stored in lowercase', function (): void {
    $user = User::factory()->create();
    Event::fake([SeasonTreeBroadcast::class]);

    asUser($user)->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['kind' => 'bulb-vusa', 'color' => '#BB061E']))
        ->assertOk()->assertJsonPath('data.color', '#bb061e');

    $this->assertDatabaseHas('tree_ornaments', ['user_id' => $user->id, 'color' => '#bb061e']);
});

test('the VU SA bauble takes no second colour', function (): void {
    asUser(makeUser(Tenant::query()->first()))
        ->putJson(route('api.v1.admin.seasonTree.ornament.save', 2026), treeOrnamentInput(['kind' => 'bulb-vusa', 'color' => '#bb061e', 'second_color' => '#ffb113']))
        ->assertUnprocessable()->assertJsonValidationErrors('second_color');
});
