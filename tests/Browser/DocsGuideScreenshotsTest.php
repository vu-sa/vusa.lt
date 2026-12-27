<?php

use App\Models\KnowledgeItem;
use App\Models\KnowledgeSection;
use App\Models\Meeting;
use App\Models\Tenant;
use App\Models\Training;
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
    foreach (['2026-10-17' => 'Rudens burtų akademija atstovams', '2026-03-14' => 'Derybų su goblinais dirbtuvės', '2025-10-11' => 'Pirmakursių atstovų stovykla'] as $date => $title) {
        Training::factory()->create(['title' => ['lt' => $title, 'en' => $title], 'date' => $date, 'links' => [['label' => 'Įrašas', 'url' => 'https://hogvartsas.test/irasas']]]);
    }

    $pages = [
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
        'wiki-trainings' => '/mano/knowledge/trainings',
    ];

    $firstUrl = array_shift($pages);
    $page = loginAsAdmin($admin, $firstUrl, 1440, 900);
    waitForInertiaRender($page);
    docsScreenshot($page, 'mano-notifications');

    foreach ($pages as $name => $url) {
        $page->navigate($url);
        waitForInertiaRender($page);
        docsScreenshot($page, $name);
    }

    $meeting = Meeting::query()->firstOrFail();
    $page->navigate("/mano/meetings/{$meeting->id}?tab=files");
    waitForInertiaRender($page);
    docsScreenshot($page, 'visak-files');

    $page->navigate("/mano/meetings/{$meeting->id}");
    waitForInertiaRender($page);
    $page->script('document.querySelector("[data-slot=discussion-panel], #comments, section:last-of-type")?.scrollIntoView({ block: "center" })');
    docsScreenshot($page, 'visak-comments');

    $page->assertNoJavaScriptErrors();
});

it('captures the learning path and the Wiki as a representative sees them', function (): void {
    $sections = [
        'Hogvartso valdymas' => ['Burtininkų taryba' => 'svarsto svarbiausius Hogvartso klausimus', 'Kvorumas' => 'mažiausias narių skaičius, kurio reikia sprendimui priimti'],
        'Studijos' => ['Burtų programos komitetas' => 'rūpinasi, kad burtų studijos būtų kokybiškos', 'Egzaminų nuostatai' => 'nustato, kaip laikomi ir perlaikomi egzaminai'],
    ];
    foreach ($sections as $sectionTitle => $articles) {
        $section = KnowledgeSection::factory()->create(['title' => ['lt' => $sectionTitle, 'en' => $sectionTitle], 'description' => ['lt' => '', 'en' => '']]);
        foreach ($articles as $title => $summary) {
            KnowledgeItem::factory()->audience(['importance' => 'recommended'])->create([
                'knowledge_section_id' => $section->id,
                'title' => ['lt' => $title, 'en' => $title],
                'summary' => ['lt' => "<strong>{$title}</strong> – {$summary}.", 'en' => ''],
            ]);
        }
    }

    $representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
    $page = loginAsAdmin($representative, '/mano/learning', 1440, 900);
    waitForInertiaRender($page);
    docsScreenshot($page, 'mano-learning');

    $page->navigate('/mano/knowledge');
    waitForInertiaRender($page);
    docsScreenshot($page, 'wiki-home');
    $page->assertNoJavaScriptErrors();
});
