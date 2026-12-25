<?php

use App\Models\Duty;
use App\Models\Institution;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('saves and clears a duty reference through the built form on desktop and phone', function (): void {
    $tenant = Tenant::query()->first();
    $actor = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $duty = Duty::factory()->for(Institution::factory()->for($tenant))->create();
    $path = '/mano/duties/'.$duty->id;
    $page = loginAsAdmin($actor, $path.'/edit', 1440, 900);

    $page->assertMissing('#places_to_occupy')->click('[data-testid=duty-extras-panel] [data-slot=form-panel-trigger]')->click('[data-testid=duty-seats-add]');
    $page->fill('#places_to_occupy', '38');
    $page->click('[data-testid=form-page-save]')->assertSee('Visi pakeitimai išsaugoti');
    expect($duty->fresh()->places_to_occupy)->toBe(38);

    navigateTo($page, $path);
    $page->assertPresent('[data-slot=record-facts]')->assertSee('Vietų skaičius');

    $page->resize(390, 900);
    navigateTo($page, $path.'/edit');
    $page->assertPresent('#places_to_occupy')->click('[data-testid=duty-extras-panel] [data-slot=form-panel-trigger]')->click('[data-testid=duty-seats-clear]');
    $page->assertMissing('#places_to_occupy')->assertPresent('[data-testid=duty-seats-add]');
    $page->click('[data-testid=form-page-mobile-save] button')->assertSee('Visi pakeitimai išsaugoti');
    expect($duty->fresh()->places_to_occupy)->toBeNull();

    navigateTo($page, $path);
    $page->assertPresent('[data-slot=record-facts]')->assertDontSee('Vietų skaičius')->assertNoJavaScriptErrors();
});
