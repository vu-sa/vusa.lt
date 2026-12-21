<?php

use App\Models\Tenant;
use App\Models\TreeOrnament;
use App\Services\SeasonTreePicture;
use App\Settings\SeasonSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

pest()->use(RefreshDatabase::class);

it('turns the tree on the page into a saved picture for the greeting email', function (): void {
    Storage::fake('public');
    $settings = app(SeasonSettings::class);
    $settings->enabled = true;
    $settings->starts_on = now()->subDays(18)->format('m-d');
    $settings->tree_locks_on = now()->addDays(5)->format('m-d');
    $settings->ends_on = now()->addDays(15)->format('m-d');
    $settings->save();
    $year = now()->subDays(18)->year;

    foreach ([['bulb', '#3f86c9', 'plywood'], ['logo-turtle', null, 'gilded'], ['logo-esn', null, 'crystal'], ['straw', null, 'plywood']] as $index => [$kind, $color, $finish]) {
        TreeOrnament::factory()->create(['year' => $year, 'kind' => $kind, 'color' => $color, 'finish' => $finish, 'x' => 0.4 + $index * 0.07, 'y' => 0.6]);
    }

    // The tree page stands outside the admin shell, which the login helper waits for.
    $page = loginAsAdmin(makeAdminUser(Tenant::query()->first()), '/mano/profile', 1440, 900);
    navigateTo($page, '/mano/eglute');
    waitForInertiaRender($page, '[data-slot="tree-picture-button"]');
    $page->click('[data-slot="tree-picture-button"]');
    $page->page()->waitForSelector('[data-slot="tree-picture-dialog"] img');
    $page->click('[data-slot="tree-picture-save"]');
    $page->page()->waitForSelector('[data-slot="tree-picture-dialog"]', ['state' => 'detached']);

    $files = Storage::disk('public')->files('season-tree');
    expect($files)->toHaveCount(1)
        ->and(getimagesizefromstring(Storage::disk('public')->get($files[0])))->toMatchArray([0 => SeasonTreePicture::WIDTH, 1 => SeasonTreePicture::HEIGHT, 'mime' => 'image/jpeg']);
    $page->assertNoJavaScriptErrors();
});
