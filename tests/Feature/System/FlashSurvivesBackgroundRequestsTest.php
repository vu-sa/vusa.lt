<?php

use App\Models\Tenant;
use Database\Seeders\ResponsibilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

pest()->use(RefreshDatabase::class);

test('a background admin API call leaves the success message for the page that follows', function (): void {
    Route::middleware(['web', 'auth'])->post(
        '/mano/_test/flash',
        fn (): RedirectResponse => redirect()->route('dashboard')->with('success', 'Išsaugota.'),
    );

    asUser(makeTenantUserWithRole(ResponsibilitySeeder::UNIT_COMMUNICATION, Tenant::query()->first()));

    $this->post('/mano/_test/flash')->assertRedirect(route('dashboard'));

    $this->getJson(route('api.v1.admin.tutorials.progress'))->assertOk();
    $this->getJson(route('api.v1.admin.tutorials.progress'))->assertOk();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('flash.success', 'Išsaugota.')->etc());

    $this->getJson(route('api.v1.admin.tutorials.progress'))->assertOk();

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('flash.success', null)->etc());
});
