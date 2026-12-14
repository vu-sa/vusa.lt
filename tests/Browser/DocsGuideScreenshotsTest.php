<?php

use App\Models\Meeting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    if (! env('DOCS_SCREENSHOTS')) {
        $this->markTestSkipped('Set DOCS_SCREENSHOTS to capture the user guide.');
    }

    $this->seed(DocsSeeder::class);
    Tenant::query()->update(['goals_enabled' => true]);
});

it('captures the login page screenshot for the user guide', function (): void {
    $page = visit('/login')->resize(1280, 900);
    $page->assertSee('Prisijungti');
    docsScreenshot($page, 'login-page');
    $page->assertNoJavaScriptErrors();
});

it('captures remaining admin section screenshots for the user guide', function (): void {
    $admin = User::query()->firstWhere('email', DocsSeeder::CENTRAL_COORDINATOR_EMAIL);
    $admin->assignRole(config('permission.super_admin_role_name'));

    $pages = [
        'mano-learning' => '/mano/learning',
        'mano-notifications' => '/mano/notifications',
        'organizacija-duty-wizard' => '/mano/duties-update-users',
        'organizacija-study-programs' => '/mano/studyPrograms',
        'organizacija-tenants' => '/mano/tenants',
        'sistema-responsibilities' => '/mano/responsibilities',
        'sistema-settings' => '/mano/settings',
        'sistema-status' => '/mano/system-status',
        'sistema-support-requests' => '/mano/support-requests',
        'sistema-types' => '/mano/types',
        'svetaine-banners' => '/mano/banners',
        'svetaine-calendar' => '/mano/calendar',
        'svetaine-event-types' => '/mano/eventTypes',
        'svetaine-files' => '/mano/files',
        'svetaine-navigation' => '/mano/navigation',
        'svetaine-quick-links' => '/mano/quickLinks',
        'svetaine-study-sets' => '/mano/studySets',
        'svetaine-tags' => '/mano/tags',
        'visak-documents' => '/mano/documents',
        'visak-institution-graph' => '/mano/institutionGraph',
        'visak-goals' => '/mano/goals',
        'wiki-home' => '/mano/knowledge',
    ];

    $firstUrl = array_shift($pages);
    $page = loginAsAdmin($admin, $firstUrl, 1440, 900);
    waitForInertiaRender($page);
    docsScreenshot($page, 'mano-learning');

    foreach ($pages as $name => $url) {
        navigateTo($page, $url);
        waitForInertiaRender($page);
        docsScreenshot($page, $name);
    }

    $meeting = Meeting::query()->firstOrFail();
    navigateTo($page, "/mano/meetings/{$meeting->id}?tab=files");
    waitForInertiaRender($page);
    docsScreenshot($page, 'visak-files');

    navigateTo($page, "/mano/meetings/{$meeting->id}");
    waitForInertiaRender($page);
    $page->script('document.querySelector("[data-slot=discussion-panel], #comments, section:last-of-type")?.scrollIntoView({ block: "center" })');
    docsScreenshot($page, 'visak-comments');

    $page->assertNoJavaScriptErrors();
});
