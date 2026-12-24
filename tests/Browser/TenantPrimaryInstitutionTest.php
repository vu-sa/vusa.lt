<?php

use App\Enums\TenantType;
use App\Models\Institution;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('selects a tenant institution on the edit page and preserves it after a browser save', function (): void {
    usesTypesenseInBrowser();
    $tenant = Tenant::factory()->create([
        'fullname' => 'Picker test tenant', 'shortname' => 'Picker tenant', 'type' => TenantType::Padalinys,
    ]);
    $institution = Institution::factory()->for($tenant)->create([
        'name' => ['lt' => 'Picker test institution', 'en' => 'Picker test institution'],
        'is_active' => true,
    ]);
    $page = loginAsAdmin(makeAdminUser($tenant), '/mano/tenants', 390, 900);
    $page->script('document.head.insertAdjacentHTML("beforeend", "<style>*,*::before,*::after{transition:none!important;animation:none!important}</style>")');
    $page->click('[data-collection-open]:has-text("Picker test tenant")');
    $page->assertVisible('#tenant-primary-institution');

    $page->click('#tenant-primary-institution');
    $page->assertSee('Picker test institution');
    $searchInput = '[role=dialog] [data-slot=collection-control-row] input[type=search]';
    $page->fill($searchInput, 'zzzz-no-institution-matches');
    $page->assertSee('Šio padalinio institucijų nerasta.');
    $page->fill($searchInput, 'Picker test institution');
    $page->assertSee('Picker test institution');
    $page->click('button[aria-label="Picker test institution"]');
    $page->click('[role=dialog] button:has-text("Pasirinkti")');
    $page->assertSeeIn('#tenant-primary-institution', 'Picker test institution');
    $page->click('[data-testid=form-page-mobile-save] button[type=submit]');
    $page->assertSee('Visi pakeitimai išsaugoti');
    expect($tenant->fresh()->primary_institution_id)->toBe($institution->id);
    $page->assertNoJavaScriptErrors();
});
