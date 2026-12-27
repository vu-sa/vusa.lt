<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Pivots\Dutiable;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

it('explains what archiving ends before it is confirmed', function (): void {
    $tenant = Tenant::main();
    $actor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $actor->update(['name' => 'Albas Dumbldoras', 'email' => 'albas.dumbldoras@hogvartsas.test']);
    $institution = Institution::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => ['lt' => 'Veiklą baigianti institucija', 'en' => 'Closing institution'],
        'short_name' => ['lt' => 'VBI', 'en' => 'CI'],
        'description' => [
            'lt' => '<p>Institucija baigia veiklą. Ankstesni narių pareigų laikotarpiai išsaugomi.</p>',
            'en' => '<p>The institution is closing. Members’ previous assignment periods are preserved.</p>',
        ],
    ]);
    $duty = Duty::factory()->for($institution)->create();
    $term = Dutiable::factory()->forDuty($duty)->active()->create(['start_date' => today()->subYear()]);
    $page = loginAsAdmin($actor, "/mano/institutions/{$institution->id}/edit", 1440, 900);
    waitForInertiaRender($page, '[data-slot=archive-record]');
    $page->click('[data-slot=archive-record] button');
    $page->assertVisible('[data-testid=archive-ending-terms]');
    docsScreenshot($page, 'institution-archive');

    $page->click('[data-slot=confirm-dialog-action]');
    waitForInertiaRender($page, '[data-slot=archived-record-alert]');
    expect($institution->fresh()->isArchived())->toBeTrue()
        ->and($term->fresh()->end_date->toDateString())->toBe(today()->subDay()->toDateString())
        ->and($term->fresh()->ended_by_institution_deactivation)->toBeTrue();
    $page->assertNoJavaScriptErrors();
});

it('archives from the list, keeps the record behind the status filter and brings it back', function (): void {
    usesTypesenseInBrowser();
    $tenant = Tenant::main();
    $actor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $actor->update(['name' => 'Albas Dumbldoras', 'email' => 'albas.dumbldoras@hogvartsas.test']);
    $institution = Institution::factory()->for($tenant)->create(['name' => ['lt' => 'Būsenos patikra', 'en' => 'Activity review']]);
    $row = '[data-slot=institution-collection-row]:has-text("Būsenos patikra")';
    $page = loginAsAdmin($actor, '/mano/institutions', 390, 900);
    waitForInertiaRender($page, $row);

    $page->click($row.' button[aria-label="Daugiau veiksmų"]:visible');
    $page->click('[role=dialog] button:has-text("Archyvuoti")');
    waitForInertiaRender($page, '[data-slot=confirm-dialog-action]:not([disabled])');
    $page->click('[data-slot=confirm-dialog-action]');
    $page->assertNotPresent($row);
    expect($institution->fresh()->isArchived())->toBeTrue();

    $page->navigate("/mano/institutions/{$institution->id}");
    waitForInertiaRender($page, '[data-slot=archived-record-alert]');
    $page->click('[data-slot=archived-record-alert] button');
    $page->assertNotPresent('[data-slot=archived-record-alert]');
    expect($institution->fresh()->isArchived())->toBeFalse();
    $page->assertNoJavaScriptErrors();
});

it('offers to open a restored untitled institution and keeps it identifiable in the live list', function (): void {
    usesTypesenseInBrowser();
    $tenant = Tenant::main();
    $actor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $actor->update(['name' => 'Albas Dumbldoras', 'email' => 'albas.dumbldoras@hogvartsas.test']);
    $institution = Institution::factory()->for($tenant)->create();
    $institution->delete();
    DB::table('institutions')->where('id', $institution->id)->update(['name' => null, 'short_name' => null]);
    $institution = $institution->fresh();
    $page = loginAsAdmin($actor, '/mano/institutions?showDeleted=true', 390, 900);
    waitForInertiaRender($page, '[data-slot=institution-collection-row]');
    $page->assertSee('Be pavadinimo · '.$institution->alias);
    $page->click('[data-slot=institution-collection-row]:has-text("'.$institution->alias.'") button[aria-label="Daugiau veiksmų"]:visible');
    $page->click('[role=dialog] button:has-text("Atkurti")');
    waitForInertiaRender($page, '[data-sonner-toast] [data-action]:has-text("Atidaryti")');
    expect($institution->fresh()->trashed())->toBeFalse();
    $page->click('[data-sonner-toast] [data-action]:has-text("Atidaryti")');
    waitForInertiaRender($page, '[data-slot=record-title]');
    $page->assertPathIs('/mano/institutions/'.$institution->id);
    $page->assertSee('Be pavadinimo · '.$institution->alias);
    expect($institution->fresh()->getRawOriginal('name'))->toBeNull();
    $page->navigate('/mano/institutions');
    waitForInertiaRender($page, '[data-slot=institution-collection-row]:has-text("'.$institution->alias.'")');
    $page->assertNoJavaScriptErrors();
});
