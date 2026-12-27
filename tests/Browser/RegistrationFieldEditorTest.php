<?php

use App\Models\Form;
use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('adds and saves a registration field using native sheet controls', function (): void {
    $tenant = Tenant::query()->first();
    $user = makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, $tenant);
    $form = Form::factory()->for($tenant)->create();
    $page = loginAsAdmin($user, "/mano/forms/{$form->id}/edit", 1440, 900);
    waitForInertiaRender($page, '[data-slot=empty-state] button');
    $page->click('[data-slot=empty-state] button');
    $page->type('#form-field-label', 'Kontaktinis el. paštas');
    $page->select('select#type', 'string')->select('select#subtype', 'email');

    $page->click('[data-slot=sheet-form] button[type=submit]');
    $page->assertMissing('[data-slot=sheet-form]');
    waitForInertiaRender($page, '[role=status]:has-text("Neišsaugota")');
    $page->click('[data-testid=form-page-save]');
    waitForInertiaRender($page, '[role=status]:has-text("Visi pakeitimai išsaugoti")');
    $field = $form->formFields()->firstOrFail();
    expect($field->type)->toBe('string')
        ->and($field->subtype)->toBe('email')
        ->and($field->getTranslation('label', 'lt'))->toBe('Kontaktinis el. paštas');
    $page->assertNoJavaScriptErrors();
});
