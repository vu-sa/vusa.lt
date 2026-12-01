<?php

use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Services\AdminNavigation\AdminNavigationCatalog;
use App\Settings\SeasonSettings;
use App\Support\Season;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->save();

    $this->user = makeUser(Tenant::query()->first());
});

function travelToVilnius(string $moment): void
{
    test()->travelTo(CarbonImmutable::parse($moment, 'Europe/Vilnius'));
}

test('a plain member opens the current tree during the season', function (): void {
    travelToVilnius('2026-12-10 12:00');

    asUser($this->user)->get(route('seasonTree.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Season/ShowSeasonTree')
            ->where('year', 2026)
            ->where('locked', false)
            ->whereType('emblems', 'array')
            ->has('emblems.logo-coins', fn (Assert $emblem) => $emblem
                ->whereType('name', 'string')
                ->whereType('description', 'string')
                ->whereType('hung', 'string|null')));
});

test('the page says whether you play as the turtle', function (bool $alias): void {
    travelToVilnius('2026-12-10 12:00');
    $this->user->setSeasonTreeAlias($alias);

    asUser($this->user)->get(route('seasonTree.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('me.id', $this->user->id)
            ->where('me.alias', $alias));
})->with([true, false]);

test('the tree reports locked from Christmas Day onwards', function (): void {
    travelToVilnius('2026-12-25 00:00');

    asUser($this->user)->get(route('seasonTree.show'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('locked', true));
});

test('there is no tree before the season starts', function (): void {
    travelToVilnius('2026-11-30 23:59');

    asUser($this->user)->get(route('seasonTree.show'))->assertNotFound();
    asUser($this->user)->get(route('seasonTree.show', 2026))->assertNotFound();
});

test('a finished year stays readable and locked after the season', function (): void {
    travelToVilnius('2027-03-01 12:00');

    asUser($this->user)->get(route('seasonTree.show'))->assertNotFound();
    asUser($this->user)->get(route('seasonTree.show', 2026))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('year', 2026)->where('locked', true));
});

test('the bare tree link redirects to the latest archived year after the season when ornaments exist', function (): void {
    TreeOrnament::factory()->for($this->user)->create(['year' => 2026]);
    Season::forgetLastTreeYear();
    travelToVilnius('2027-03-01 12:00');

    asUser($this->user)->get(route('seasonTree.show'))
        ->assertRedirect(route('seasonTree.show', ['year' => 2026]));
});

test('years before the first tree and future years are not found', function (): void {
    travelToVilnius('2026-12-10 12:00');

    asUser($this->user)->get(route('seasonTree.show', 2025))->assertNotFound();
    asUser($this->user)->get(route('seasonTree.show', 2027))->assertNotFound();
});

test('the tree adds no section tab, even in season', function (): void {
    travelToVilnius('2026-12-10 12:00');

    $routes = collect(app(AdminNavigationCatalog::class)->for($this->user)['workspaces'])
        ->flatMap(fn (array $workspace) => $workspace['sections'])
        ->pluck('routeName');

    expect($routes)->not->toContain('seasonTree.show');
});

test('the tree gathers snow slowly at first and mostly in the last week', function (string $at, float $snow): void {
    travelToVilnius($at);

    // JSON drops the ".0" of a whole float, so compare as numbers.
    asUser($this->user)->get(route('seasonTree.show'))
        ->assertInertia(fn (Assert $page) => $page->where('snowCover', fn ($value): bool => abs($value - $snow) < 0.0005));
})->with([
    'the first day' => ['2026-12-01 00:00', 0],
    'a week in' => ['2026-12-08 00:00', 0.041],
    'half way to the lock' => ['2026-12-13 00:00', 0.119],
    'a week before the lock' => ['2026-12-18 00:00', 0.299],
    'locked' => ['2026-12-28 12:00', 1],
]);
