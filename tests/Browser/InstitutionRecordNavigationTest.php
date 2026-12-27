<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Meeting;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('keeps institution sections reachable on phones and desktops', function (): void {
    $tenant = Tenant::query()->first();
    $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $institution = Institution::factory()->for($tenant)->create();
    foreach (range(1, 5) as $order) {
        $duty = Duty::factory()->for($institution)->create(['order' => $order]);
        Dutiable::factory()->forDuty($duty)->active()->count($order === 1 ? 9 : 1)->create();
    }
    foreach ([-3, -2, -1, 1] as $days) {
        $meeting = Meeting::factory()->create(['start_time' => now()->addDays($days)]);
        $meeting->institutions()->attach($institution);
    }
    $page = loginAsAdmin($user, "/mano/institutions/{$institution->id}", 390, 844);
    waitForInertiaRender($page, '[data-slot="record-title"]');
    foreach ([390, 820, 1180, 1440] as $width) {
        $page->resize($width, 900);
        expect($page->script('document.documentElement.scrollWidth'))->toBeLessThanOrEqual($width);
        if ($width >= 768) {
            $page->assertScript('(() => {
                const tabs = document.querySelector("[role=tablist]");
                tabs.scrollTop = 100;
                return tabs.scrollTop === 0 && tabs.scrollHeight === tabs.clientHeight;
            })()');
        } else {
            $page->assertScript('(() => {
                const holder = [...document.querySelectorAll("[data-slot=duty-holders-trigger]")]
                    .find(button => button.textContent.includes("Užima 9"));
                return holder?.querySelector("[data-slot=avatar]")?.getBoundingClientRect().width > 0;
            })()');
        }
        if ($width < 768) {
            $page->select('[data-slot="record-section-switcher"] select', 'comments');
        } else {
            $page->click('[role="tab"][data-section="comments"]');
        }
        $page->assertVisible('[id^="record-panel-"][id$="-comments"]');
        // An empty discussion waits behind its add button; once opened it stays open.
        if ($page->script('document.querySelector("[data-slot=record-activity] [data-slot=fill-action-button]") !== null')) {
            $page->click('[data-slot=record-activity] [data-slot=fill-action-button]');
        }
        if ($page->script('document.querySelector("[data-testid=composer-launcher]") !== null')) {
            $page->click('[data-testid=composer-launcher]');
        }
        $page->type('[id^="record-panel-"][id$="-comments"] [contenteditable=true]', "Draft {$width}");
        if ($width < 768) {
            $page->select('[data-slot="record-section-switcher"] select', 'overview');
        } else {
            $page->click('[role="tab"][data-section="overview"]');
        }
        $page->assertVisible('[data-slot="institution-overview"]');
        if ($width < 768) {
            $page->select('[data-slot="record-section-switcher"] select', 'comments');
        } else {
            $page->click('[role="tab"][data-section="comments"]');
        }
        $page->assertSee("Draft {$width}");
    }
    $page->resize(820, 900);
    $page->script('document.querySelector("[role=tablist]").style.maxWidth = "320px"');
    $overviewTab = $page->page()->locator('[role="tab"][data-section="overview"]');
    $overviewTab->press('End');
    $page->assertScript('document.activeElement?.dataset.section === "comments" && document.querySelector("[role=tablist]").scrollLeft > 0');
    $page->script('document.querySelector("[role=tablist]").style.removeProperty("max-width")');

    $page->resize(1440, 900);
    $page->click('[role="tab"][data-section="duties"]');
    $page->assertPresent('[data-slot="institution-duty-row"]');
    $page->click('button:has-text("Keisti tvarką")');
    $page->assertPresent('[data-slot="sortable-row-list"] .handle');
    $before = $page->script("document.querySelector('[data-slot=sortable-row-list] a').href");
    $page->page()->locator('[data-slot="sortable-row-list"] li:nth-child(1) .handle')->dragTo($page->page()->locator('[data-slot="sortable-row-list"] li:nth-child(3) .handle'), ['steps' => 20]);
    $page->assertScript("document.querySelector('[data-slot=sortable-row-list] a').href !== ".json_encode($before));
    $page->click('[data-slot="institution-duties-section"] button:has-text("Atšaukti")');
    $page->click('[id^="record-panel-"][id$="-duties"] [data-slot="duty-holders-trigger"]:has-text("Užima 9")');
    $page->assertVisible('[data-slot="duty-holders-popover"]');
    $page->assertNoJavaScriptErrors();
});
