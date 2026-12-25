<?php

use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

/**
 * The one part of the action window no Vitest run can reach.
 *
 * Its screens are code-split chunks resolved at runtime and its shell picks between a
 * Drawer and a Dialog from a live media query — jsdom models neither, so the component
 * tests stub the presentation and assert the wiring instead. This proves the real bundle
 * actually opens, loads a screen, and offers only what the user may do.
 */
beforeEach(function (): void {
    // The seeded role, not a hand-built one: what the window offers is decided by real
    // permissions, so the test should be wrong if that grant ever changes.
    $this->representative = makeUser(Tenant::query()->first());
    $this->representative->update(['pronouns' => ['lt' => 'jis / jo', 'en' => 'he / him']]);
    $this->representative->duties()->first()->assignRole(ResponsibilitySeeder::REPRESENTATION);
});

/** The shell's "+ Sukurti" button in the top bar. */
const CREATE_TRIGGER = '[data-slot="shell-top-bar"] [data-tour="action-create"]';

/** The visible title of every choice on the current screen. */
function actionWindowChoices($page): array
{
    return $page->script(
        '[...document.querySelectorAll("[data-slot=action-choice-button]")]'
        .'.map(button => button.innerText.split("\n")[0])'
    );
}

it('opens from the create button and offers only the actions the user may take', function (): void {
    $this->representative->update(['name' => 'Jonas Jonaitis', 'pronouns' => ['lt' => '', 'en' => 'she / her']]);
    $page = loginAsAdmin($this->representative);

    waitForInertiaRender($page, CREATE_TRIGGER);
    $page->click(CREATE_TRIGGER);

    waitForInertiaRender($page, '[data-slot="action-window-screen"]');
    docsScreenshot($page, 'action-window', selector: '[role="dialog"]');

    // No coordinator persona: a representative can manage neither duties nor settings.
    expect(actionWindowChoices($page))->toBe([
        'Kaip studentų atstovė',
        'Kaip VU SA narė',
    ]);

    $page->click('[data-slot="action-choice-button"]:has-text("Kaip studentų atstovė")');
    waitForInertiaRender($page, '[data-slot="action-choice-button"]:has-text("Fiksuoti posėdį")');

    expect(actionWindowChoices($page))->toBe([
        'Fiksuoti posėdį',
        'Posėdžio nebuvo',
        'Užbaigti posėdį',
        'Nauja problema',
    ]);
    $page->assertNoJavaScriptErrors();
});

it('walks from the institution to the meeting type', function (): void {
    $institution = $this->representative->duties()->first()->institution;

    $page = loginAsAdmin($this->representative);

    waitForInertiaRender($page, CREATE_TRIGGER);
    $page->click(CREATE_TRIGGER);
    waitForInertiaRender($page, '[data-slot="action-window-screen"]');

    $page->click('[data-slot="action-choice-button"]:has-text("Kaip studentų atstovas")');
    waitForInertiaRender($page, '[data-slot="action-choice-button"]:has-text("Fiksuoti posėdį")');
    $page->click('[data-slot="action-choice-button"]:has-text("Fiksuoti posėdį")');

    // The picker is fed by the action-window API, so this also proves the endpoint
    // answers with the caller's own institutions.
    waitForInertiaRender($page, sprintf('[data-slot="action-choice-button"]:has-text("%s")', $institution->name));
    $page->click(sprintf('[data-slot="action-choice-button"]:has-text("%s")', $institution->name));

    waitForInertiaRender($page, '[data-slot="action-choice-button"]:has-text("Gyvas posėdis")');

    expect(actionWindowChoices($page))->toBe([
        'Gyvas posėdis',
        'Nuotolinis posėdis',
        'Sprendimas el. paštu',
        'Kita',
    ]);
    $page->assertNoJavaScriptErrors();
});

it('keeps typed agenda titles when a rotated phone swaps the drawer for a dialog', function (): void {
    $page = loginAsAdmin($this->representative, '/mano/meetings', 390, 844);
    $page->click('button:has-text("Fiksuoti posėdį"):visible, button:has-text("Sukurti"):visible');
    $choose = fn (string $choice) => $page->click('[data-slot="action-window-screen"] [data-slot="action-choice-button"]:has-text("'.$choice.'")');

    waitForInertiaRender($page, '[data-slot="action-choice-button"]');
    $choose($this->representative->duties()->first()->institution->name);
    $choose('Gyvas posėdis');
    $choose('Šiandien');
    waitForInertiaRender($page, '[data-slot="action-choice-button"]:has-text("Nurodyti tikslų laiką…")');
    $page->click('[data-slot="action-window-screen"] [data-slot="action-choice-button"] >> nth=0');
    $choose('Surašyti klausimus');
    waitForInertiaRender($page, '[data-slot="agenda-items-editor"] input');
    $page->page()->locator('[data-slot="agenda-items-editor"] input >> nth=0')->fill('Studijų kokybė');

    foreach ([844, 390] as $width) {
        $page->resize($width, 844);
        waitForInertiaRender($page, $width < 768 ? '[data-vaul-drawer]' : '[role="dialog"]:not([data-vaul-drawer])');

        expect($page->script('document.querySelector("[data-slot=agenda-items-editor] input")?.value'))->toBe('Studijų kokybė');
    }
});
