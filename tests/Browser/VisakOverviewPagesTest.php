<?php

use App\Models\InstitutionStatusSnapshot;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RepStatisticsScope;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pest\Browser\Support\ComputeUrl;

pest()->use(RefreshDatabase::class);

beforeEach(function (): void {
    // Real meetings, tasks and coordinators: empty states would hide both layout and data bugs.
    $this->seed(DocsSeeder::class);
});

/** No `$t()` call fell through to its raw key; lower-cased since CSS uppercases headings. */
function expectNoRawVisakKeys($page): void
{
    $script = '/\b(visak|tasks|atstovavimas|representatives)\.[a-z_]+\.[a-z_]/.test(document.body.innerText.toLowerCase())';
    $page->assertScript($script, false);
}

/** The page fits the viewport at a phone and a desktop width. */
function expectVisakPageFits($page, string $slot): void
{
    foreach (['light', 'dark'] as $theme) {
        $page->script("document.documentElement.classList.toggle('dark', '".$theme."' === 'dark')");
        foreach ([390, 820, 1180, 1440] as $width) {
            $page->resize($width, 900);
            expect($page->script('document.documentElement.scrollWidth'))->toBeLessThanOrEqual($width)
                ->and($page->script("document.querySelector('[data-slot={$slot}]').getBoundingClientRect().width <= window.innerWidth"))->toBeTrue();
        }
    }
    $page->script("document.documentElement.classList.remove('dark')");
}

it('shows a representative their institutions and upcoming meetings on the ViSAK overview', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL), '/mano/dashboard/atstovavimas');
    waitForInertiaRender($page, '[data-slot=atstovavimas-primary-section]');

    $page->assertSee(DocsSeeder::COUNCIL_INSTITUTION);
    expectNoRawVisakKeys($page);

    expectVisakPageFits($page, 'atstovavimas-primary-section');

    $page->resize(1440, 1200);
    docsScreenshot($page, 'visak-overview');
    docsScreenshot($page, 'visak-overview-annotated', highlights: [
        '[data-tour=attention-card]',
        '[data-slot=atstovavimas-primary-section] > div > :nth-child(2)',
        '[data-slot=atstovavimas-primary-section] > aside > :first-child',
        '[data-tour=visak-timeline]',
    ]);
    docsScreenshot($page, 'visak-overview-institutions', selector: '[data-tour=attention-card]');
    docsScreenshot($page, 'visak-overview-meetings', selector: '[data-slot=atstovavimas-primary-section] > div > :nth-child(2)');
    docsScreenshot($page, 'visak-overview-coordinator', selector: '[data-slot=atstovavimas-primary-section] > aside > :first-child');
    docsScreenshot($page, 'visak-overview-timeline', selector: '[data-tour=visak-timeline]');

    $page->assertNoJavaScriptErrors();
});

it('shows the padalinys overview and its statistics trend to a coordinator', function (): void {
    $tenant = Tenant::query()->firstOrFail();
    $institutions = RepStatisticsScope::institutions([$tenant->id])->pluck('id')->values();
    foreach (range(1, 89) as $daysAgo) {
        $statuses = match (true) {
            $daysAgo >= 70 => ['healthy', 'healthy', 'approaching', 'no_activity'],
            $daysAgo >= 50 => ['healthy', 'healthy', 'recent_check_in', 'overdue'],
            $daysAgo >= 30 => ['healthy', 'healthy', 'healthy', 'overdue'],
            $daysAgo >= 15 => ['healthy', 'healthy', 'approaching', 'overdue'],
            default => ['healthy', 'healthy', 'healthy', 'no_activity'],
        };
        $assigned = $institutions->mapWithKeys(fn ($id, int $index) => [$id => $statuses[$index % count($statuses)]]);
        $counts = $assigned->countBy();

        InstitutionStatusSnapshot::factory()->for($tenant)->create([
            'taken_on' => today()->subDays($daysAgo)->toDateString(),
            'all' => $institutions->count(),
            'needs_attention' => (int) ($counts->get('overdue', 0) + $counts->get('no_activity', 0) + $counts->get('approaching', 0)),
            'overdue' => (int) $counts->get('overdue', 0),
            'approaching' => (int) $counts->get('approaching', 0),
            'no_activity' => (int) $counts->get('no_activity', 0),
            'recent_check_in' => (int) $counts->get('recent_check_in', 0),
            'current' => (int) $counts->get('healthy', 0),
            'left_attention' => $daysAgo % 12 === 4 ? 1 : 0,
            'entered_attention' => $daysAgo % 12 === 8 ? 1 : 0,
            'institution_statuses' => $assigned->all(),
        ]);
    }
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::COORDINATOR_EMAIL), '/mano/dashboard/atstovavimas/padaliniai');
    waitForInertiaRender($page, '[data-slot=atstovavimas-tenant-primary-section]');

    expectNoRawVisakKeys($page);

    expectVisakPageFits($page, 'atstovavimas-tenant-primary-section');

    $page->resize(1440, 1200);
    waitForInertiaRender($page, '[data-slot=institutions-needing-attention-ask]');
    docsScreenshot($page, 'visak-padaliniai');
    docsScreenshot($page, 'v3-ask-representatives', highlights: ['[data-slot=institutions-needing-attention-ask]']);

    $statisticsUrl = ComputeUrl::from(route('dashboard.atstovavimas.statistika', absolute: false));
    navigateTo($page, $statisticsUrl.'#tendencija');
    waitForInertiaRender($page, '[data-slot=institution-trend-plot][aria-busy=false]');
    expectNoRawVisakKeys($page);

    foreach ([30, 90, 180] as $range) {
        $page->click("[data-testid=trend-range-{$range}]");
        waitForInertiaRender($page, '[data-slot=institution-trend-plot][aria-busy=false]');
        $page->resize(390, 900);
        $page->script('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(() => resolve(true))))');
        expect($page->script("(() => {
            const bars = [...document.querySelectorAll('[data-testid=trend-chart-svg] rect[data-direction]')].filter(bar => bar.dataset.direction === '1').map(bar => bar.getBoundingClientRect());
            return bars.length > 1 && bars.every((bar, index) => index === 0 || bars[index - 1].right < bar.left);
        })()"))->toBeTrue();
    }
    $page->click('[data-testid=trend-range-90]');
    waitForInertiaRender($page, '[data-slot=institution-trend-plot][aria-busy=false]');
    $page->resize(1440, 1200);
    // A pending resize redraw replaces the inspector and dismisses its tooltip; retry both together.
    $page->assertScript(<<<'JS'
        (async () => {
            const inspector = document.querySelector('[data-testid=trend-inspector]');
            if (!inspector) return false;
            inspector.blur();
            inspector.focus({ preventScroll: true });
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const box = document.querySelector('[data-slot=trend-tooltip]')?.getBoundingClientRect();
            return !!box && box.left >= 0 && box.top >= 0 && box.right <= innerWidth && box.bottom <= innerHeight;
        })()
        JS);

    $page->assertNoJavaScriptErrors();
});

it('fits the Padaliniai representative indicators on phone, tablet and desktop', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::COORDINATOR_EMAIL), '/mano/dashboard/atstovavimas/padaliniai');
    waitForInertiaRender($page, '[data-slot=representative-share-bar]');

    expectNoRawVisakKeys($page);
    expectVisakPageFits($page, 'representative-activity');
    $page->resize(1440, 1200);
    docsScreenshot($page, 'visak-atstovu-aktyvumas', selector: '[data-slot=representative-activity]');

    $page->script("document.querySelector('[data-slot=representative-metrics]').scrollIntoView()");
    waitForInertiaRender($page, '[data-testid=tenant-rep-metrics-table]');
    docsScreenshot($page, 'visak-atstovu-rodikliai');

    $representative = User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL);
    navigateTo($page, route('representatives.show', $representative, absolute: false));
    waitForInertiaRender($page, '[data-slot=record-facts]');
    docsScreenshot($page, 'visak-atstovas');

    $page->assertNoJavaScriptErrors();
});

it('lists the padaliniai tasks for the central coordinator', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::CENTRAL_COORDINATOR_EMAIL), '/mano/tasks/summary');
    waitForInertiaRender($page, '[data-slot=collection-page]');

    // The representative's agenda task, raised by the seeded meeting through its subscriber.
    $page->assertSee('Užpildyti darbotvarkės');
    expectNoRawVisakKeys($page);

    expectVisakPageFits($page, 'collection-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'tasks-summary');

    $page->assertNoJavaScriptErrors();
});

it('lists a representative\'s own tasks', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::REPRESENTATIVE_EMAIL), '/mano/tasks');
    waitForInertiaRender($page, '[data-slot=collection-page]');

    expectNoRawVisakKeys($page);
    expectVisakPageFits($page, 'collection-page');

    $page->resize(1440, 900);
    docsScreenshot($page, 'tasks-index');

    $page->assertNoJavaScriptErrors();
});

it('renders the ViSAK statistics charts consistently across viewports and themes with crosshair and popover', function (): void {
    $page = loginAsAdmin(User::query()->firstWhere('email', DocsSeeder::CENTRAL_COORDINATOR_EMAIL), '/mano/dashboard/atstovavimas/statistika', 1440, 900);
    waitForInertiaRender($page, '[data-slot=tenant-type-grid]');

    expectNoRawVisakKeys($page);
    expectVisakPageFits($page, 'tenant-type-grid');

    // Focus a unit square to assert crosshair highlight and tooltip, then click to open the popover.
    $page->assertScript(<<<'JS'
        (async () => {
            const square = document.querySelector('[data-slot=tenant-type-grid] [data-unit]');
            if (!square) return false;
            square.focus({ preventScroll: true });
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const hasCrosshair = Boolean(
                document.querySelector('[data-slot=grid-row-highlight]')
                && document.querySelector('[data-slot=grid-column-highlight]')
                && document.querySelector('[data-slot=statistics-tooltip]')
            );
            square.dispatchEvent(new MouseEvent('click', { bubbles: true, clientX: 220, clientY: 220 }));
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const hasPopover = Boolean(document.querySelector('[data-slot=unit-square-popover]'));
            return hasCrosshair && hasPopover;
        })()
        JS);

    // A chapter link lands its chapter just under the chapter band, which stays stuck under the chrome.
    $page->resize(1440, 900);
    $page->script("document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))");
    $page->click('[data-chapter-link=posedziai]');
    $page->assertScript(<<<'JS'
        (() => {
            const area = document.querySelector('[data-slot=admin-scroll-area]');
            const chrome = area.getBoundingClientRect().top + parseFloat(getComputedStyle(area).getPropertyValue('--shell-chrome-height'));
            const band = document.querySelector('[data-slot=overview-chapter-nav]').getBoundingClientRect();
            const chapter = document.getElementById('posedziai').getBoundingClientRect();
            return Math.abs(band.top - chrome) <= 1 && chapter.top >= band.bottom && chapter.top - band.bottom < 48
                && document.querySelector('[data-chapter-link=posedziai]').getAttribute('aria-current') === 'location'
                && Boolean(document.querySelector('[data-testid=statistics-filters-reopen]'));
        })()
        JS);

    // „Kadencijos eiga“: the picture stays under the chrome while its steps change, on a phone and a desktop.
    $page->click('[data-testid=statistics-view-term]');
    waitForInertiaRender($page, '[data-testid=term-story] nav button');
    expectNoRawVisakKeys($page);
    foreach ([390, 1440] as $width) {
        $page->resize($width, 900);
        $page->assertScript(<<<'JS'
            (async () => {
                const settle = () => new Promise(resolve => setTimeout(resolve, 300));
                const area = document.querySelector('[data-slot=admin-scroll-area]');
                const story = document.querySelector('[data-testid=term-story]');
                const picture = story.firstElementChild;
                const seen = new Set();
                await settle();
                const chrome = area.getBoundingClientRect().top + parseFloat(getComputedStyle(picture).top);
                for (const step of story.querySelectorAll('[data-step]')) {
                    step.scrollIntoView({ block: 'start' });
                    await settle();
                    if (Math.abs(picture.getBoundingClientRect().top - chrome) > 2) return false;
                    seen.add(story.querySelector('nav [aria-current=step]').getAttribute('aria-label'));
                }
                return seen.size === story.querySelectorAll('[data-step]').length && area.scrollWidth <= area.clientWidth;
            })()
            JS);
    }

    $page->assertNoJavaScriptErrors();
});
