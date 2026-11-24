<?php

use App\Models\AdventDoor;
use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Settings\SeasonSettings;
use App\Support\Season;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.timezone' => 'Europe/Vilnius']);
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();
});

test('the home tree summary loads in its own deferred group for the active year', function (string $date, bool $locked, bool $mineHung): void {
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));
    $user = makeUser(Tenant::query()->first());
    TreeOrnament::factory()->for($user)->create(['year' => 2025]);
    TreeOrnament::factory()->create(['year' => 2026]);
    if ($mineHung) {
        TreeOrnament::factory()->for($user)->create(['year' => 2026]);
    }

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/ShowAdminHome')
            ->missing('seasonTree')
            ->loadDeferredProps('season', fn (Assert $deferred) => $deferred
                ->where('seasonTree.year', 2026)
                ->where('seasonTree.count', $mineHung ? 2 : 1)
                ->where('seasonTree.mineHung', $mineHung)
                ->where('seasonTree.locked', $locked)
                // The hero's tree carries the same snow as the tree page (JSON drops a whole float's ".0").
                ->where('seasonTree.snowCover', fn ($value): bool => abs($value - app(Season::class)->current()->snowCover(now())) < 0.0005)
                ->has('seasonTree.ornaments', $mineHung ? 2 : 1, fn (Assert $ornament) => $ornament
                    ->hasAll(['kind', 'color', 'second_color', 'string_length', 'x', 'y'])
                    ->missing('user_id'))
                ->missing('latestNews')
            ));
})->with([
    'open with mine' => ['2026-12-10 12:00:00', false, true],
    'open without mine' => ['2026-12-10 12:00:00', false, false],
    'locked in January' => ['2027-01-02 12:00:00', true, true],
]);

test('an empty current tree has no hung ornament', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));
    $user = makeUser(Tenant::query()->first());

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('seasonTree')
            ->loadDeferredProps('season', fn (Assert $deferred) => $deferred
                ->where('seasonTree', ['year' => 2026, 'count' => 0, 'mineHung' => false, 'locked' => false, 'snowCover' => app(Season::class)->current()?->snowCover(now()), 'ornaments' => [], 'unopenedDoors' => true])
            ));
});

test('the home tree is omitted for users who switched decorations off', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));
    $user = makeUser(Tenant::query()->first());
    $user->setSeasonalDecorations(false);

    $response = asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('seasonTree')
            ->reload(fn (Assert $partial) => $partial->missing('seasonTree'), only: 'seasonTree'));

    expect($response->json('deferredProps'))->not->toHaveKey('season');
});

test('Pradžia mentions unopened doors until every door so far is open', function (array $opened, bool $unopened): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));
    $user = makeUser(Tenant::query()->first());
    foreach ($opened as $day) {
        AdventDoor::factory()->for($user)->create(['year' => 2026, 'day' => $day]);
    }

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps('season', fn (Assert $deferred) => $deferred
            ->where('seasonTree.unopenedDoors', $unopened)));
})->with([
    'only today\'s opened' => [[10], true],
    'every door so far opened' => [range(1, 10), false],
]);

test('the home tree prop is omitted when no season is active', function (string $date, bool $enabled): void {
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));
    $settings = app(SeasonSettings::class);
    $settings->enabled = $enabled;
    $settings->save();
    $user = makeUser(Tenant::query()->first());
    TreeOrnament::factory()->for($user)->create(['year' => 2026]);

    $response = asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->missing('seasonTree'));

    expect($response->json('deferredProps'))->not->toHaveKey('season');
})->with([
    'before the season' => ['2026-11-30 12:00:00', true],
    'after the season' => ['2027-01-07 00:00:00', true],
    'disabled' => ['2026-12-10 12:00:00', false],
]);
