<?php

use App\Models\Problem;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    // Problems in every status, one raised in a council agenda item: empty pages would hide layout bugs.
    $this->seed(DocsSeeder::class);

    $this->representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
});

/** No `$t()` call fell through to its raw key; lower-cased since CSS uppercases headings. */
function expectNoRawProblemKeys($page): void
{
    $script = '/\b(shell|problems|entities)\.[a-z_]+\.[a-z_]/.test(document.body.innerText.toLowerCase())';
    $page->assertScript($script, false);
}

/** The page fits the viewport at a phone and a desktop width. */
function expectProblemPageFits($page, string $slot): void
{
    foreach ([390, 1440] as $width) {
        $page->resize($width, 900);
        $page->script('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))');

        expect($page->script('document.documentElement.scrollWidth'))->toBeLessThanOrEqual($width)
            ->and($page->script("document.querySelector('[data-slot={$slot}]').getBoundingClientRect().width <= window.innerWidth"))->toBeTrue();
    }
}

it('lists every padalinys\' problems with their status', function (): void {
    $page = loginAsAdmin($this->representative, '/mano/problems');
    waitForInertiaRender($page, '[data-slot=collection-page]');

    $page->assertSee(DocsSeeder::OPEN_PROBLEM);
    expectNoRawProblemKeys($page);
    expectProblemPageFits($page, 'collection-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'problems-index');

    $page->assertNoJavaScriptErrors();
});

it('opens a problem with where it was discussed', function (): void {
    $problem = Problem::query()->where('title->lt', DocsSeeder::OPEN_PROBLEM)->firstOrFail();

    $page = loginAsAdmin($this->representative, "/mano/problems/{$problem->id}");
    waitForInertiaRender($page, '[data-slot=record-title]');

    $page->assertSee(DocsSeeder::OPEN_PROBLEM)
        ->assertSee('Svarstyta posėdžiuose');
    expectNoRawProblemKeys($page);
    expectProblemPageFits($page, 'record-facts');

    $page->resize(1440, 1000);
    docsScreenshot($page, 'problem-record');

    $page->click('[role=tab]:has-text("Svarstyta posėdžiuose")');
    docsScreenshot($page, 'v3-problem-meetings', highlights: [
        '[role=tab][aria-selected=true]',
        '[id^="record-panel-"][id$="-posedziai"]',
    ]);

    $page->assertNoJavaScriptErrors();
});

it('registers a problem through the form', function (): void {
    // Reached from the list, as a rep would: a hard load mounts the editors before translations arrive.
    $page = loginAsAdmin($this->representative, '/mano/problems', 1440, 1000);
    waitForInertiaRender($page, '[data-slot=collection-page]');
    expectNoRawProblemKeys($page);
    $page->click('[data-slot=collection-page] a[href$="/mano/problems/create"]');
    waitForInertiaRender($page, '#problem-title');

    $page->type('#problem-title', 'Per mažai vietų Hogvartso bibliotekoje prieš V.B.S. egzaminus');
    $page->click('[data-testid=problem-description-editor] .ProseMirror');
    $page->type('[data-testid=problem-description-editor] .ProseMirror', 'Prieš V.B.S. egzaminus bibliotekoje trūksta vietų.');
    $page->select('#problem-tenant', (string) $this->representative->tenants()->value('tenants.id'));

    // Picking the padalinys scrolls the form's own container; the frame starts at the top.
    $page->script('document.querySelectorAll("*").forEach(element => { if (element.scrollTop > 0) element.scrollTop = 0; })');
    docsScreenshot($page, 'problem-form');

    $page->click('[data-testid=form-page-save]');
    waitForInertiaRender($page, '[data-slot=record-title]');

    $problem = Problem::query()->where('title->lt', 'Per mažai vietų Hogvartso bibliotekoje prieš V.B.S. egzaminus')->sole();
    expect($problem->created_by)->toBe($this->representative->id);
    $page->assertPathIs("/mano/problems/{$problem->id}");

    $page->assertNoJavaScriptErrors();
});

it('lets a full administrator manage the shared categories', function (): void {
    $page = loginAsAdmin(makeTenantUserWithRole(ResponsibilitySeeder::FULL_ADMIN), '/mano/problemCategories');
    waitForInertiaRender($page, '[data-slot=collection-page]');

    $page->assertSee('Komunikacija');
    expectNoRawProblemKeys($page);
    expectProblemPageFits($page, 'collection-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'problem-categories');

    $page->assertNoJavaScriptErrors();
});
