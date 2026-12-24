<?php

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceCategory;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    // Real requests in every stage and a filled cart: empty states would hide both layout and data bugs.
    $this->seed(DocsSeeder::class);
});

/** No `$t()` call fell through to its raw key. Rendered text only (not the page-data script), lower-cased since CSS uppercases headings. */
function expectNoRawReservationKeys($page): void
{
    $script = 'document.body.innerText.toLowerCase().includes("reservations.")';
    $page->assertScript($script, false);
}

/** The page fits the viewport at a phone and a desktop width. */
function expectReservationPageFits($page, string $slot): void
{
    foreach ([390, 1440] as $width) {
        $page->resize($width, 900);

        expect($page->script('document.documentElement.scrollWidth'))->toBeLessThanOrEqual($width)
            ->and($page->script("document.querySelector('[data-slot={$slot}]').getBoundingClientRect().width <= window.innerWidth"))->toBeTrue();
    }
}

it('shows a resource manager the requests waiting for them on the overview', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::RESOURCE_MANAGER_EMAIL), '/mano/dashboard/reservations');
    waitForInertiaRender($page, '[data-slot=reservations-approve]');

    $page->assertSee(DocsSeeder::PRIMARY_RESERVATION_NAME);
    expectNoRawReservationKeys($page);

    expectReservationPageFits($page, 'reservations-approve');

    $page->resize(1440, 900);
    docsScreenshot($page, 'reservations-overview');

    $page->assertNoJavaScriptErrors();
});

it('opens the checkout with the representative\'s saved cart', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL), '/mano/reservations/create');
    waitForInertiaRender($page, '[data-slot=form-page]');

    $page->assertSee('Kvidičo varžybų palapinė 3×3 m')
        ->assertSee('Hogvartso SA vėliava');
    expectNoRawReservationKeys($page);

    expectReservationPageFits($page, 'form-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'reservation-form');
    docsScreenshot($page, 'v3-reservation-cart', highlights: [
        '[data-testid=form-page-bar] [data-slot=status-badge]',
        '[data-testid=form-page-aside] > :first-child',
        '[data-testid=form-page-save]',
    ]);

    $page->assertNoJavaScriptErrors();
});

it('offers the manager the next step for each item on the reservation page', function (): void {
    $reservation = Reservation::query()->where('name', DocsSeeder::MIXED_RESERVATION_NAME)->firstOrFail();
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::RESOURCE_MANAGER_EMAIL), "/mano/reservations/{$reservation->id}");
    waitForInertiaRender($page, '[data-slot=record-title]');

    // Waiting → approve, reserved → hand over, lent → mark returned.
    $page->assertSee('Tvirtinti')
        ->assertSee('Išduoti')
        ->assertSee('Grąžinta');
    expectNoRawReservationKeys($page);

    $page->resize(1440, 1200);
    docsScreenshot($page, 'reservation-decisions');

    foreach (['light', 'dark'] as $theme) {
        $page->script('document.documentElement.classList.toggle("dark", '.($theme === 'dark' ? 'true' : 'false').')');
        foreach ([390, 820, 1180, 1440] as $width) {
            $page->resize($width, 900);
            expect($page->script('document.documentElement.scrollWidth'))->toBeLessThanOrEqual($width);
        }
    }

    $page->assertNoJavaScriptErrors();
});

it('lists every padalinys\' resources as cards with what is free', function (): void {
    // The list reads Typesense from the browser, which tests leave off unless asked.
    usesTypesenseInBrowser();
    Resource::query()->get()->searchable();

    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL), '/mano/resources');
    waitForInertiaRender($page, '[data-slot=resource-collection-card]');

    $page->assertSee('Magiškas megafonas „Sonorus“')
        ->assertSee('Minčių projektorius „Ominė“');
    expectNoRawReservationKeys($page);
    expectReservationPageFits($page, 'collection-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'resources-index');

    $page->assertNoJavaScriptErrors();
});

it('shows the reservation collection with status filters and quick filters', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::RESOURCE_MANAGER_EMAIL), '/mano/reservations');
    waitForInertiaRender($page, '[data-slot=collection-page]');

    $page->assertSee(DocsSeeder::MIXED_RESERVATION_NAME);
    expectNoRawReservationKeys($page);

    expectReservationPageFits($page, 'collection-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'reservations-index');

    $page->assertNoJavaScriptErrors();
});

it('lists the resource categories for their manager', function (): void {
    foreach ([['Garso technika', 'Kolonėlės, mikrofonai ir pultai'], ['Projektoriai', 'Projektoriai ir ekranai renginiams']] as [$name, $description]) {
        ResourceCategory::query()->create(['name' => ['lt' => $name, 'en' => $name], 'description' => ['lt' => $description, 'en' => $description]]);
    }

    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::RESOURCE_MANAGER_EMAIL), '/mano/resourceCategories');
    waitForInertiaRender($page, '[data-slot=collection-page]');

    $page->assertSee('Garso technika');

    // The collection mounts as a table and switches to phone rows a frame or two later.
    $page->resize(390, 844);
    $page->wait(0.5);
    expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();

    $page->resize(1440, 900);
    docsScreenshot($page, 'resource-categories');

    $page->assertNoJavaScriptErrors();
});

it('merges reservations from the index at phone and desktop widths', function (): void {
    $participant = User::factory()->create(['name' => 'Sujungimo dalyvis']);
    $user = User::factory()->create();
    $target = Reservation::factory()->hasAttached($user)->create(['name' => 'Paliekama rezervacija']);
    $source = Reservation::factory()->hasAttached($user)->hasAttached($participant)->create(['name' => 'Perkeliama rezervacija']);

    $page = loginAsAdmin($user, '/mano/reservations');
    $page->resize(390, 900)->click('Sujungti rezervacijas');
    $page->click('[aria-label="Pažymėti visus rodomus"]')->click('Sujungti');
    $page->click("[data-merge-target='{$target->id}']")->assertSee('Sujungimo dalyvis');
    expectReservationPageFits($page, 'dialog-content');

    $page->fill('#reservation-merge-description', 'Atnaujinta informacija')
        ->click('[data-slot=merge-submit]')
        ->assertSee('Rezervacijos sujungtos.')
        ->assertDontSee('Perkeliama rezervacija')
        ->assertNoJavaScriptErrors();

    expect($target->fresh()->description)->toBe('Atnaujinta informacija');
    $this->assertModelMissing($source);
});

it('merges two reservations ticked in the list', function (): void {
    $admin = User::query()->firstWhere('email', DocsSeeder::RESOURCE_MANAGER_EMAIL);
    $admin->assignRole(config('permission.super_admin_role_name'));
    $kept = Reservation::factory()->hasAttached($admin)->create(['name' => 'Paliekama rezervacija']);
    $merged = Reservation::factory()->hasAttached($admin)->create(['name' => 'Sujungiama rezervacija']);

    $page = loginAsAdmin($admin, '/mano/reservations');

    foreach ([$kept, $merged] as $reservation) {
        $page->click("tr:has(a[href$=\"/reservations/{$reservation->id}\"]) [data-slot=checkbox]");
    }

    $page->click('[data-testid=merge-selected]')
        ->click("[data-merge-target=\"{$kept->id}\"]")
        ->assertPresent('#reservation-merge-description')
        ->click('[data-slot=merge-submit]')
        ->assertMissing('[data-slot=merge-submit]')
        ->assertNoJavaScriptErrors();

    expect(Reservation::query()->find($merged->id))->toBeNull()
        ->and(Reservation::query()->find($kept->id))->not->toBeNull();
});
