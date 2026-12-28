<?php

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(fn () => $this->seed(DocsSeeder::class));

it('lends an item and takes it back', function (): void {
    $representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
    $manager = User::query()->firstWhere('email', DocsSeeder::RESOURCE_MANAGER_EMAIL);
    $representative->reservationDraft()->delete();
    $tent = Resource::query()->where('name->lt', 'Kvidičo varžybų palapinė 3×3 m')->firstOrFail();

    $page = loginAsAdmin($representative, "/mano/resources/{$tent->id}", 1100, 760);
    waitForInertiaRender($page, '[data-slot=record-title]');
    walkthroughStep($page, 'borrow-item', 'reserve', 'Rezervuoti');
    $page->click('button:has-text("Rezervuoti"):visible');

    waitForInertiaRender($page, '#reservation-start');
    $page->fill('#reservation-name', 'Skraidymo būrelio atvirų durų diena');
    $page->fill('#reservation-description', 'Palapinė registracijos stalui. Atsiims Hermiona Įkyrėlė.');
    foreach (['start' => now()->addDays(20)->setTime(9, 0), 'end' => now()->addDays(21)->setTime(18, 0)] as $edge => $time) {
        $page->fill("#reservation-{$edge}", $time->format('Y-m-d H:i'));
    }
    $page->click('#condition');
    walkthroughStep($page, 'borrow-item', 'submit', 'Pateikti');
    $page->click('[data-testid=form-page-save]');
    waitForInertiaRender($page, '[data-slot=reservation-step-group]');
    $page->assertNoJavaScriptErrors();

    $reservation = Reservation::query()->where('name', 'Skraidymo būrelio atvirų durų diena')->sole();
    $page = loginAsAdmin($manager, "/mano/reservations/{$reservation->id}", 1100, 760);

    $decide = function (string $action) use ($page): void {
        $page->click("[data-slot=reservation-step-group] button:has-text(\"{$action}\")");
        $page->click("[data-slot=reservation-decision-dialog] button:has-text(\"{$action}\")");
        $page->assertMissing('[data-slot=reservation-decision-dialog]');
    };

    waitForInertiaRender($page, '[data-slot=reservation-step-group]');
    walkthroughStep($page, 'borrow-item', 'approve', 'Tvirtinti');
    $decide('Tvirtinti');
    walkthroughStep($page, 'borrow-item', 'hand-over', 'Išduoti');
    $decide('Išduoti');
    walkthroughStep($page, 'borrow-item', 'take-back', 'Grąžinta');
    $decide('Grąžinta');
    $page->assertNoJavaScriptErrors();

    expect($reservation->resources()->sole()->pivot->state->getValue())->toBe('returned');
});
