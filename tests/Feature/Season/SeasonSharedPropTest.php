<?php

use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Settings\SeasonSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    config(['app.timezone' => 'Europe/Vilnius']);
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();
    Cache::forget('season:last-tree-year:v1');
});

test('the admin season prop is null outside the season', function (): void {
    $user = makeUser(Tenant::query()->first());
    $this->travelTo(CarbonImmutable::parse('2026-11-30 23:59:00', 'Europe/Vilnius'));

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('season', null));
});

test('the admin season prop remains present when decorations are turned off', function (): void {
    $user = makeUser(Tenant::query()->first());
    $user->setSeasonalDecorations(false);
    $this->travelTo(CarbonImmutable::parse('2027-01-02 12:00:00', 'Europe/Vilnius'));

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('season', [
            'key' => 'advent', 'year' => 2026, 'treeLocked' => true,
        ]));
});

test('direct admin HTML includes the season only when active and opted in', function (string $date, bool $decorations, bool $expected): void {
    $user = makeUser(Tenant::query()->first());
    $user->setSeasonalDecorations($decorations);
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));

    $response = asUser($user)->get(route('dashboard'))->assertOk();

    if ($expected) {
        $response->assertSee('data-season="advent"', false)
            ->assertSee('data-season-loader="advent"', false);
    } else {
        $response->assertDontSee('data-season=', false)
            ->assertDontSee('data-season-loader=', false);
    }
})->with([
    'active and opted in' => ['2026-12-10 12:00:00', true, true],
    'active and opted out' => ['2026-12-10 12:00:00', false, false],
    'outside the season' => ['2026-11-30 12:00:00', true, false],
]);

test('public guest pages show only the seasonal loader during the season', function (string $date, bool $active): void {
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));

    $response = $this->get(route('home', ['subdomain' => 'www', 'lang' => 'lt']))->assertOk()
        ->assertDontSee('data-season=', false)
        ->assertInertia(fn (Assert $page) => $page->where('season', null)->missing('seasonArchive'));

    if ($active) {
        $response->assertSee('data-season-loader="advent"', false);
    } else {
        $response->assertDontSee('data-season-loader=', false);
    }
})->with([
    'in season' => ['2026-12-10 12:00:00', true],
    'out of season' => ['2027-01-07 00:00:00', false],
]);

test('the login page shares the season with guests while it lasts', function (string $date, ?array $season): void {
    $this->travelTo(CarbonImmutable::parse($date, 'Europe/Vilnius'));

    $this->get(route('login'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('season', $season)->missing('seasonArchive'));
})->with([
    'in season' => ['2026-12-10 12:00:00', ['key' => 'advent', 'year' => 2026, 'treeLocked' => false]],
    'out of season' => ['2027-01-07 00:00:00', null],
]);

test('the archive is null during the season even with past ornaments', function (): void {
    $user = makeUser(Tenant::query()->first());
    TreeOrnament::factory()->for($user)->create(['year' => 2025]);
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'Europe/Vilnius'));

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('seasonArchive', null));
});

test('the archive selects the newest finished tree even when seasons are disabled', function (bool $enabled): void {
    $user = makeUser(Tenant::query()->first());
    $settings = app(SeasonSettings::class);
    $settings->enabled = $enabled;
    $settings->save();
    foreach ([2025, 2026, 2027] as $year) {
        TreeOrnament::factory()->for($user)->create(['year' => $year]);
    }
    $this->travelTo(CarbonImmutable::parse('2027-01-07 00:00:00', 'Europe/Vilnius'));

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('seasonArchive', ['year' => 2026]));
})->with([true, false]);

test('the archive is null when there are no ornaments', function (): void {
    $user = makeUser(Tenant::query()->first());
    $this->travelTo(CarbonImmutable::parse('2027-01-07 00:00:00', 'Europe/Vilnius'));

    asUserWithInertia($user)->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('seasonArchive', null));
});

test('public pages omit the archive even when a finished tree exists', function (): void {
    TreeOrnament::factory()->create(['year' => 2026]);
    $this->travelTo(CarbonImmutable::parse('2027-01-07 00:00:00', 'Europe/Vilnius'));

    $this->get(route('home', ['subdomain' => 'www', 'lang' => 'lt']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->missing('seasonArchive'));
});
