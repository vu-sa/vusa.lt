<?php

use App\Enums\AgendaItemType;
use App\Models\Meeting;
use App\Models\Pivots\AgendaItem;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('offers a super admin every action on an item of their own institution, on rows, table and preview', function (): void {
    usesTypesenseInBrowser();

    $tenant = Tenant::query()->where('alias', 'vusa')->firstOrFail();
    $meeting = Meeting::factory()->create();
    $user = makeAdminUser($tenant);
    $meeting->institutions()->attach($user->duties()->first()->institution);
    $item = AgendaItem::factory()->for($meeting)->create(['title' => ['lt' => 'Stipendijų tvarka'], 'type' => AgendaItemType::Informational]);
    $item->searchable();
    $meeting->searchable();

    $page = loginAsAdmin($user, '/mano/agendaItems?tenant_shortnames='.$tenant->shortname);
    $page->assertSee('Stipendijų tvarka')->assertSee('Aptarimas');

    $openMenu = fn () => $page->page()->locator('[data-slot="collection-row-actions"] button[aria-label="Daugiau veiksmų"]:visible')->first()->click();
    $menuItem = fn (string $label): string => '[data-slot=dropdown-menu-content] [role=menuitem]:has-text("'.$label.'")';

    foreach (['rows', 'table', 'preview'] as $view) {
        navigateTo($page, '/mano/agendaItems?tenant_shortnames='.$tenant->shortname.'&view='.$view.'&item='.$item->id);
        waitForInertiaRender($page, '[data-slot=admin-shell]');
        $page->assertSee('Aptarimas');

        // The preview list is narrow, so its Edit folds into the menu.
        if ($view !== 'preview') {
            $page->assertVisible('[data-slot="collection-row-actions"] [aria-label="Redaguoti"]:visible');
        }

        $openMenu();

        if ($view === 'preview') {
            $page->assertVisible($menuItem('Redaguoti'));
        }

        $page->assertVisible($menuItem('Ištrinti'));
    }

    $page->assertNoJavaScriptErrors();
});
