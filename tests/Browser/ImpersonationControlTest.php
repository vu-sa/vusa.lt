<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

it('impersonates a member from the toast and returns from the account menu', function (): void {
    config(['app.env' => 'local']);

    $actor = User::factory()->create();
    $actor->assignRole(config('permission.super_admin_role_name'));
    User::factory()->create(['name' => 'Akvilė Banytė', 'email' => 'akvile@example.com']);

    $page = loginAsAdmin($actor);
    waitForInertiaRender($page, '[data-sonner-toast] [data-action]');

    foreach ([390, 820, 1440] as $width) {
        $page->resize($width, 900);
        expect($page->script('document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue();
    }

    $page->click('[data-sonner-toast] [data-action]');
    waitForInertiaRender($page, '[data-slot=impersonate-dialog] input');
    $page->fill('[data-slot=impersonate-dialog] input', 'Akvilė');
    $page->click('[data-slot=impersonate-dialog] button:has-text("Akvilė Banytė")');

    waitForInertiaRender($page, '[data-slot=account-menu-trigger][data-impersonating]');
    $page->assertMissing('[data-sonner-toast] [data-action]');

    $page->click('[data-slot=account-menu-trigger]');
    $page->click('[data-slot=impersonation-stop]');

    waitForInertiaRender($page, '[data-slot=account-menu-trigger]:not([data-impersonating])');
    $page->assertNoJavaScriptErrors();
});
