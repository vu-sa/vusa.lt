<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

use App\Actions\Media\AddImageMedia;
use App\Actions\Media\SyncPersonPhoto;
use App\Enums\ResponsibilityPurpose;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Duty;
use App\Models\Institution;
use App\Models\PendingUpload;
use App\Models\Pivots\Dutiable;
use App\Models\ResponsibilityGrant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Providers\TestingServiceProvider;
use Database\Factories\RoleFactory;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Pest\Browser\Playwright\Page as PlaywrightPage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;
use Typesense\Client;

$worktreeDirs = glob(dirname(__DIR__).'/.worktrees/*/tests/{Feature,Unit,Browser}', GLOB_BRACE) ?: [];
pest()->extend(TestCase::class)->in('Feature', 'Unit', 'Browser', ...$worktreeDirs);

// Browser-test configuration has to live here, not in tests/Browser/Pest.php: BootFiles only ever
// includes Pest.php at the tests/ root (Pest\Bootstrappers\BootFiles::STRUCTURE), so a nested
// Pest.php is silently ignored. Governs both the assertion retry budget
// (Pest\Browser\Execution::waitForExpectation) and Playwright's default action timeout; the plugin
// defaults to 5s, which a cold CI runner overshoots on the first client-side render.
pest()->browser()->timeout(15_000);

/*
|--------------------------------------------------------------------------
| Test Impact Analysis
|--------------------------------------------------------------------------
|
| Tia reruns only the tests affected by your changes and replays cached results for the rest.
| `locally()` enables it for local runs only; ci.yml passes `--ci`, so every CI run is a full,
| sharded run.
|
| Escape hatches: `--no-tia` (one full run), `--fresh` (discard the graph and re-record).
|
*/

pest()->tia()->locally();

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

// Translatable-model expectations (Spatie HasTranslations).
expect()->extend('toHaveTranslations', function (string $field, array $locales = ['lt', 'en']) {
    $translations = $this->value->getTranslations($field);

    expect($translations)->toBeArray();

    foreach ($locales as $locale) {
        expect($translations)->toHaveKey($locale);
    }

    return $this;
});

expect()->extend('toHaveTranslation', function (string $field, string $locale) {
    $value = $this->value->getTranslation($field, $locale);

    expect($value)->toBeString()->not->toBeEmpty();

    return $this;
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Visit a public page, as a given tenant subdomain, inside a Pest browser test.
 *
 * Handles the plumbing every public-page browser test on this app needs, none of which is
 * obvious from the plugin's own docs:
 *
 * - `Route::domain('{subdomain}.<apex>')` (routes/web.php) only matches when the request's Host
 *   header is `<subdomain>.<apex>`, but the plugin's ephemeral HTTP server always binds to
 *   127.0.0.1 — so the Host header has to be pinned explicitly via `pest()->browser()->withHost()`
 *   or every public route 404s.
 * - The plugin also overwrites `config('app.url')` to that same ephemeral 127.0.0.1 address.
 *   `SmartLink.vue` (used for most in-app public navigation) compares `window.location` against
 *   the shared `app.url` prop to decide whether a link is same-tenant (renders an Inertia `<Link>`)
 *   or external (renders a plain `<a target="_blank">`); left unfixed, every internal link opens
 *   a background tab that this test never sees instead of navigating client-side. Re-anchoring
 *   `app.url` to the real host — deliberately **without** a port, since `SmartLink.vue`'s
 *   `hostname.endsWith(...)` check assumes there isn't one (true in every real deployment) —
 *   fixes the comparison.
 * - The ephemeral port isn't known ahead of time, so a throwaway warm-up visit is required
 *   first to discover it before the real (correctly-anchored) visit can be made.
 *
 * Requires the target tenant to already exist (`Tenant::firstOrCreate(['alias' => $subdomain === 'www' ? 'vusa' : $subdomain], …)`)
 * — like every public controller, the warm-up visit 500s otherwise.
 *
 * The returned page has already navigated *and* mounted (see `waitForInertiaRender()`), so any
 * per-page configuration that must precede the visit — `pest()->browser()->...()`,
 * `inDarkMode()` and friends — has to be applied before calling this, not chained onto the
 * result.
 */
function visitPublicSubdomain(string $subdomain, string $path): PendingAwaitablePage
{
    // Not derived from config('app.url') — merely calling visit() anywhere in a browser test
    // file triggers the plugin's server bootstrap (which overwrites that config key) before
    // this helper's own body runs, same as everywhere else in this app assumes the
    // 'vusa.test' apex from APP_URL=https://www.vusa.test (.env).
    $host = "{$subdomain}.vusa.test";

    // Always render against the built manifest, never the Vite dev server. If the developer has
    // `sail npx vp run dev` running, public/hot exists and @vite serves from localhost:5173 — a
    // completely different code path from CI, which has no hot file. That divergence is what let a
    // CORS-blocked Vite entry pass locally and fail in CI. Requires `sail npx vp run build` first.
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));

    pest()->browser()->withHost($host);

    // Bootstraps the plugin's server and reveals its port; this first response (served under
    // the wrong 127.0.0.1 origin) is otherwise discarded. Deliberately visits '/', not $path —
    // visiting $path twice in a row (once pre-, once post-anchoring) leaves the Inertia/Vue
    // app unmounted on the second load for reasons not fully root-caused; '/' as a distinct
    // throwaway warm-up path avoids it.
    $port = visit('/')->script('location.port');

    config(['app.url' => "http://{$host}"]);

    // Re-anchor the asset origin too, or nothing on the page ever runs. LaravelHttpServer::bootstrap()
    // points it at 127.0.0.1:$port while the page itself loads from $host:$port — and a
    // `<script type="module">` is always fetched in CORS mode, whatever its crossorigin attribute.
    // The plugin serves files under public/ by short-circuiting *before* the HTTP kernel, so
    // HandleCors never runs and the response carries no Access-Control-Allow-Origin: Chromium
    // blocks the Vite entry outright (resource status 0), `#app` stays empty forever, and neither
    // consoleLogs() nor javaScriptErrors() reports anything. Same origin => no CORS to fail.
    app('url')->useAssetOrigin("http://{$host}:{$port}");

    $page = visit("http://{$host}:{$port}{$path}");

    // The returned page is guaranteed mounted, not merely loaded — see waitForInertiaRender().
    waitForInertiaRender($page);

    return $page;
}

/**
 * Sign a user into the Chromium session and land on an admin page, already mounted.
 *
 * `actingAs()` is not enough: it authenticates this PHP process's test client, not Chromium's
 * cookie jar. A test-only route logs in and redirects, skipping the login page and the dashboard
 * — each a full page load through the plugin's single-threaded server. loginThroughForm() keeps
 * the real form covered. Pass the page under test as `$path`, and a viewport the page must mount
 * in, rather than navigating afterwards.
 *
 * The hot-file override renders against `public/build`, as CI does: a developer's running
 * `sail npx vp run dev` once let a CORS bug pass locally.
 */
function loginAsAdmin(User $user, string $path = '/mano', ?int $width = null, ?int $height = null): PendingAwaitablePage
{
    if (! str_starts_with($path, '/mano')) {
        throw new InvalidArgumentException("loginAsAdmin() takes a relative /mano path, got [{$path}]; pass route(…, absolute: false).");
    }

    $page = startAdminBrowserSession($user);

    if ($width !== null) {
        $page->resize($width, $height ?? 900);
    }

    // Under /mano because SetLocale prefixes any other path with a locale. Exists only in this
    // test's application instance, which the plugin's in-process server answers from.
    Route::middleware('web')->get('/mano/_test/login', function (Request $request) use ($user, $path) {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect($path);
    });

    $page->navigate('/mano/_test/login');
    waitForInertiaRender($page, '[data-slot="admin-shell"]');

    return $page;
}

/**
 * Log in through the real login form and land on the dashboard.
 *
 * The email/password form sits behind a toggle — Microsoft SSO is the default. The user must
 * have been created with the default factory password ('password').
 */
function loginThroughForm(User $user, string $password = 'password'): PendingAwaitablePage
{
    $page = startAdminBrowserSession($user);

    $page->navigate('/login');
    waitForInertiaRender($page);

    $page->click('button:has-text("Prisijungti el. paštu")');
    $page->page()->waitForSelector('#email', ['timeout' => 15_000]);

    $page->fill('#email', $user->email);
    $page->fill('#password', $password);
    $page->click('button[type="submit"]');

    // The dashboard is a different code-split chunk; without this the next visit() races it.
    waitForInertiaRender($page, '[data-slot="admin-shell"]');

    return $page;
}

/**
 * Open a browser context on a static file, ready for an admin login.
 *
 * `/robots.txt` is served from public/ without booting Laravel (`/up` ran every health probe
 * per login) and loads no admin.ts, so the service-worker stub lands before any registration.
 */
function startAdminBrowserSession(User $user): PendingAwaitablePage
{
    // Public subdomains persist across tests; loopback keeps secure browser APIs available.
    pest()->browser()->withHost(null);
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));
    logSlowBrowserRequests();

    // An auto-started tour overlays the page and swallows clicks (and would land in docs frames).
    $user->forceFill(['tutorial_progress' => array_fill_keys(productTourIds(), now()->toISOString())])->save();

    // Intl and toLocale* formatting as a Lithuanian user sees it. Native date inputs still follow
    // the pre-launched Chromium's own language, which the plugin offers no way to set.
    $page = visit('/robots.txt')->withLocale('lt-LT');
    disableServiceWorker($page);
    ignoreResizeObserverLoopErrors($page);

    return $page;
}

/**
 * Log requests slower than a second, so a page that never mounts names what blocked it.
 *
 * The plugin serves every request, chunks included, one at a time in this process: one slow
 * Laravel request stalls every pending chunk behind it. CI uploads storage/logs on failure.
 */
function logSlowBrowserRequests(): void
{
    Event::listen(RequestHandled::class, function (RequestHandled $event): void {
        $milliseconds = (microtime(true) - (float) $event->request->server('REQUEST_TIME_FLOAT')) * 1000;

        if ($milliseconds > 1000) {
            Log::warning(sprintf('Slow browser-test request: %s %s took %dms', $event->request->method(), $event->request->getRequestUri(), $milliseconds));
        }
    });
}

/**
 * Every product tour and feature spotlight id in the frontend, in `tutorial_progress` key form.
 *
 * @return list<string>
 */
function productTourIds(): array
{
    static $ids = null;

    if ($ids !== null) {
        return $ids;
    }

    $ids = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('js'), FilesystemIterator::SKIP_DOTS)) as $file) {
        if (! preg_match('/\.(vue|ts)$/', $file->getFilename()) || str_contains($file->getPathname(), '__tests__')) {
            continue;
        }

        $source = file_get_contents($file->getPathname());
        preg_match_all("/tourId:\s*['\"]([\w-]+)['\"]/", $source, $tours);
        preg_match_all("/useFeatureSpotlight\(\s*['\"]([\w-]+)['\"]/", $source, $spotlights);

        array_push($ids, ...$tours[1], ...array_map(fn (string $id): string => "spotlight-{$id}", $spotlights[1]));
    }

    return $ids = array_values(array_unique($ids));
}

/**
 * Save the docs' reference frame of the current page: light theme, at the page's current width.
 *
 * Only runs with DOCS_SCREENSHOTS set (CI's browser job). The name is the contract with
 * `<DocScreenshot name="…">` in docs/ — see tests/Browser/README.md "Docs screenshots".
 *
 * @param  list<string|array{selector: string, label?: string}>  $highlights  boxed and numbered 1, 2, … in order
 */
function docsScreenshot(PendingAwaitablePage|AwaitableWebpage $page, string $name, string $locale = 'lt', ?string $selector = null, array $highlights = []): void
{
    if (! env('DOCS_SCREENSHOTS')) {
        return;
    }

    // A frame of loading skeletons documents nothing; wait out the deferred props.
    $page->script(<<<'JS'
        new Promise(resolve => {
            const started = Date.now();
            const poll = setInterval(() => {
                if (!document.querySelector('[data-slot=collection-skeleton]') || Date.now() - started > 10000) {
                    clearInterval(poll);
                    resolve(true);
                }
            }, 100);
        })
        JS);

    // Public links are built from the test server's address; readers should see the real site.
    $page->script(<<<'JS'
        (() => {
            const loopback = /127\.0\.0\.1:\d+/g;
            const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
            while (walker.nextNode()) {
                walker.currentNode.nodeValue = walker.currentNode.nodeValue.replace(loopback, 'vusa.lt');
            }
            document.querySelectorAll('input').forEach(input => { input.value = input.value.replace(loopback, 'vusa.lt'); });
        })()
        JS);

    $wasDark = $page->script('document.documentElement.classList.contains("dark")');
    $page->script('document.documentElement.classList.remove("dark")');

    if ($highlights !== []) {
        annotateDocsScreenshot($page, $highlights);
    }

    @mkdir(base_path("tests/Browser/Screenshots/docs/{$locale}"), 0755, true);
    $filename = "docs/{$locale}/{$name}";

    $selector === null
        ? $page->screenshot(fullPage: false, filename: $filename)
        : $page->screenshotElement($selector, $filename);

    $page->script('document.querySelectorAll("[data-docs-annotation]").forEach(node => node.remove())');

    if ($wasDark) {
        $page->script('document.documentElement.classList.add("dark")');
    }
}

/**
 * One step of a walkthrough: the label the guide tells the reader to look for is on screen, and gets its picture.
 *
 * The guide page owns the steps, so pass `$process`, `$step` and `$shows` as plain strings:
 * `tests/Feature/Docs/DocProcessContractTest.php` reads them from the source. An `…` in `$shows` stands for changing text.
 */
function walkthroughStep(PendingAwaitablePage|AwaitableWebpage $page, string $process, string $step, string $shows): void
{
    $parts = array_values(array_filter(array_map(trim(...), explode('…', $shows))));

    foreach ($parts as $part) {
        $page->assertSee($part);
    }

    // The shell scrolls inside itself, so the picture is of the viewport around the label.
    $page->script(sprintf(<<<'JS'
        (() => {
            const text = %s;
            const nodes = [...document.querySelectorAll('body *')].filter(node => node.checkVisibility()
                && [...node.childNodes].some(child => child.nodeType === Node.TEXT_NODE && child.data.includes(text)));
            const node = nodes.find(node => node.closest('[role=dialog]')) ?? nodes[0];
            const box = node?.getBoundingClientRect();
            if (box && (box.top < 80 || box.bottom > innerHeight - 80)) { node.scrollIntoView({ block: 'center' }); }
            // Deferred props and enter transitions settle before the picture.
            return new Promise(resolve => setTimeout(() => resolve(true), 600));
        })()
        JS, json_encode($parts[0], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));

    docsScreenshot($page, "{$process}-{$step}");
}

/**
 * Draw a red box and a numbered badge over each highlighted element, in viewport coordinates so
 * full-page and element captures both include it. A selector matching nothing on screen throws:
 * a renamed hook must fail the test, not ship a frame with no box.
 *
 * @param  list<string|array{selector: string, label?: string}>  $highlights
 */
function annotateDocsScreenshot(PendingAwaitablePage|AwaitableWebpage $page, array $highlights): void
{
    $marks = array_map(
        fn (string|array $highlight, int $index): array => is_string($highlight)
            ? ['selector' => $highlight, 'label' => (string) ($index + 1)]
            : ['selector' => $highlight['selector'], 'label' => $highlight['label'] ?? (string) ($index + 1)],
        $highlights,
        array_keys($highlights),
    );

    $missing = $page->script(sprintf(<<<'JS'
        (() => {
            const missing = [];
            // Many admin actions render twice (desktop and phone bar); box the one on screen.
            // Scrolling here would push earlier marks out of frame, so the test positions the page.
            const visible = selector => [...document.querySelectorAll(selector)].find(node => {
                const box = node.getBoundingClientRect();
                return box.width > 0 && box.height > 0 && getComputedStyle(node).visibility !== 'hidden'
                    && box.bottom > 0 && box.right > 0 && box.top < innerHeight && box.left < innerWidth;
            });
            const marks = %s;
            for (const { selector, label } of marks) {
                const node = visible(selector);
                if (!node) { missing.push(selector); continue; }
                const box = node.getBoundingClientRect();
                // Kept inside the viewport, or a bar pinned to an edge loses three of its sides.
                const left = Math.max(box.left - 4, 1), top = Math.max(box.top - 4, 1);
                const right = Math.min(box.right + 4, innerWidth - 1), bottom = Math.min(box.bottom + 4, innerHeight - 1);
                const frame = document.createElement('div');
                frame.dataset.docsAnnotation = '';
                Object.assign(frame.style, {
                    position: 'fixed', zIndex: 2147483647, pointerEvents: 'none', boxSizing: 'border-box',
                    left: `${left}px`, top: `${top}px`, width: `${right - left}px`, height: `${bottom - top}px`,
                    border: '3px solid #e0162b', boxShadow: '0 0 0 1px rgba(255,255,255,.85)',
                });
                const badge = document.createElement('div');
                badge.dataset.docsAnnotation = '';
                badge.textContent = label;
                Object.assign(badge.style, {
                    position: 'fixed', zIndex: 2147483647, pointerEvents: 'none',
                    left: `${Math.min(Math.max(left - 11, 2), innerWidth - 26)}px`, top: `${Math.min(Math.max(top - 11, 2), innerHeight - 26)}px`,
                    width: '24px', height: '24px', borderRadius: '50%%', background: '#e0162b', color: '#fff',
                    font: '700 13px/24px system-ui, sans-serif', textAlign: 'center', boxShadow: '0 0 0 2px #fff',
                });
                document.body.append(frame, badge);
            }
            return missing;
        })()
        JS, json_encode($marks, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)));

    if ($missing !== []) {
        throw new RuntimeException('Docs screenshot highlights matched nothing on screen: '.implode(', ', (array) $missing));
    }
}

/**
 * Keep the PWA service worker out of the browser test for the rest of its Chromium context.
 *
 * `resources/js/admin.ts` registers the workbox service worker (`scope: '/mano'`) on every
 * admin page boot. Its install precaches ~40 assets through the plugin's in-process test
 * server — slow enough that on a CI runner the *activation* can land in the middle of a later
 * `navigate()`. Chromium then restarts the navigation so the now-active worker can handle it,
 * and Playwright's `goto` fails with `Navigation to "…" is interrupted by another navigation
 * to "…"` — to the very same URL. (Locally the install finishes before the next goto, which is
 * exactly why this only ever failed in CI.) Its NetworkFirst cache of `/mano*` documents is a
 * second hazard: stale pages served across `RefreshDatabase` test boundaries.
 *
 * Two layers, because Inertia "navigations" don't create documents: a stub in the currently
 * loaded document (the dashboard SPA-mounts inside the login document) and a context init
 * script covering every document loaded afterwards. Both also unregister anything the page
 * managed to register before the stub arrived — the login page boots `admin.ts` too.
 */
function disableServiceWorker(PendingAwaitablePage|AwaitableWebpage $page): void
{
    $stub = <<<'JS'
        navigator.serviceWorker.register = () =>
            Promise.reject(new Error('service workers are disabled in browser tests'));
        JS;

    // Awaits the unregistrations, so no install is left in flight once this returns.
    $page->script(<<<JS
        (async () => {
            if (!('serviceWorker' in navigator)) {
                return 0;
            }
            {$stub}
            const registrations = await navigator.serviceWorker.getRegistrations();
            await Promise.all(registrations.map((registration) => registration.unregister()));
            return (await navigator.serviceWorker.getRegistrations()).length;
        })()
        JS);

    $page->page()->context()->addInitScript(<<<JS
        (() => {
            if (!('serviceWorker' in navigator)) {
                return;
            }
            {$stub}
            navigator.serviceWorker.getRegistrations()
                .then((registrations) => Promise.all(registrations.map((registration) => registration.unregister())))
                .catch(() => {});
        })()
        JS);
}

/**
 * Keep Chromium's "ResizeObserver loop completed with undelivered notifications" out of
 * assertNoJavaScriptErrors(): a benign layout-timing warning users never see. The plugin hands
 * each error to PHP through a binding it looks up per call, so the binding itself drops this one.
 */
function ignoreResizeObserverLoopErrors(PendingAwaitablePage|AwaitableWebpage $page): void
{
    $filter = <<<'JS'
        const report = window.__pestBrowserReport;
        if (typeof report === 'function' && !report.ignoresResizeObserverLoops) {
            const filtered = (entry) => entry?.message?.startsWith('ResizeObserver loop') ? undefined : report(entry);
            filtered.ignoresResizeObserverLoops = true;
            window.__pestBrowserReport = filtered;
        }
        JS;

    $page->script("(() => { {$filter} })()");
    $page->page()->context()->addInitScript("(() => { {$filter} })()");
}

/**
 * Block until an Inertia page has actually rendered into `#app`.
 *
 * Every public page is client-rendered — public.ts code-splits
 * `import.meta.glob('./Pages/Public/**\/*.vue')` lazily (no `eager: true`) — and the plugin's
 * navigation only waits for the `load` event, which by spec does not wait for a dynamically
 * `import()`ed chunk. So immediately after a visit, and again after any Inertia SPA navigation,
 * `#app` is still the empty div Inertia renders server-side.
 *
 * The plugin's assertion retry (`Execution::waitForExpectation`) looks like it papers over this,
 * and does locally — but it's a PHP-side hot spin (`Amp\delay(0)`, no backoff) sharing a process
 * with the Laravel HTTP server that has to serve the page chunk (`LaravelHttpServer` runs the
 * app in-process). `waitForSelector()` hands the waiting to Playwright instead: one blocking round
 * trip that suspends this fiber, so the in-process HTTP server keeps serving.
 *
 * Do NOT reach for `waitForURL()` or `waitForLoadState()`: in pestphp/pest-plugin-browser 5.3 both
 * build a `Client::execute()` Generator, never iterate it, and return instantly.
 *
 * The timeout is passed explicitly rather than left to `pest()->browser()->timeout()` — a wait
 * that silently runs on the plugin's 5s default is exactly how this failed in CI before.
 */
function waitForInertiaRender(
    PendingAwaitablePage|AwaitableWebpage $page,
    string $selector = '#app > *:first-child',
    int $timeoutMs = 15_000,
): void {
    try {
        // Unstrict: waitForSelector() follows with an elementHandle() querySelector that throws on a
        // multi-match selector, a pointless failure mode for a readiness check.
        $page->page()->unstrict(
            fn (PlaywrightPage $playwrightPage) => $playwrightPage->waitForSelector($selector, ['timeout' => $timeoutMs])
        );
    } catch (Throwable $e) {
        throw new RuntimeException(
            sprintf("Waiting %dms for [%s] failed: %s\n\n%s", $timeoutMs, $selector, $e->getMessage(), captureBrowserDiagnostics($page)),
            previous: $e,
        );
    }
}

/**
 * Best-effort page state for a failed browser wait: screenshot, HTML, console logs.
 *
 * Distinguishes "still rendering" from "Laravel error page" / "404" / "JS blew up on boot", which
 * is otherwise unknowable from a bare timeout — CI uploads the screenshots as an artifact.
 * Every capture is individually guarded: a dead page must not mask the original failure.
 */
function captureBrowserDiagnostics(PendingAwaitablePage|AwaitableWebpage $page): string
{
    $lines = [];

    foreach ([
        'Screenshot' => fn (PlaywrightPage $p): string => base_path('tests/Browser/Screenshots/'.$p->screenshot(filename: 'wait-for-inertia-render-failure').'.png'),
        // The one that matters most: a blocked asset reports status 0 here, and shows up nowhere
        // else — consoleLogs() only hooks console.log, and javaScriptErrors() uses a non-capture
        // window 'error' listener, which sees neither resource failures nor unhandled rejections.
        'Requests' => fn (PlaywrightPage $p): string => (string) json_encode($p->evaluate(
            'performance.getEntriesByType("resource").map(e => e.name.split("/").pop() + " -> " + e.responseStatus)'
        )),
        'Console' => fn (PlaywrightPage $p): string => json_encode($p->consoleLogs()) ?: '[]',
        // Title + `#app`, not content(): 4000 chars of this app's <head> is PWA splash-screen
        // boilerplate that never reaches the part saying whether the page mounted. Falling back to
        // <body> covers the case where there is no `#app` at all — i.e. a Laravel error page.
        'Page' => fn (PlaywrightPage $p): string => mb_substr(
            (string) $p->evaluate("document.title + '\\n' + (document.querySelector('#app')?.innerHTML ?? document.body.innerHTML)"),
            0,
            4000,
        ),
    ] as $label => $capture) {
        try {
            $lines[] = "{$label}: ".(string) $page->page()->unstrict($capture);
        } catch (Throwable $e) {
            $lines[] = "{$label}: (capture failed: {$e->getMessage()})";
        }
    }

    return implode("\n\n", $lines);
}

/**
 * Restore the real Typesense engine for the current test.
 *
 * The suite runs against Scout's NullEngine by default (see `TestingServiceProvider`):
 * ~14 models hard-code the Typesense engine in `searchableUsing()`, and with `scout.queue`
 * on the sync connection every factory `create()` was paying a synchronous HTTP round trip
 * — measured at ~29ms of the ~35ms it took to build one `makeUser()` fixture.
 *
 * Call this in `beforeEach()` when the test asserts on search results or index state.
 * Requires a running Typesense (Sail provides one locally; CI starts one).
 */
function usesTypesense(): void
{
    app()->getProvider(TestingServiceProvider::class)->enableRealTypesense();
}

/**
 * `usesTypesense()` for a page that searches Typesense from the browser (admin collections).
 *
 * The test browser runs inside the Sail network, where Typesense is `typesense`, not the
 * host-published `localhost` the app hands browsers. And a search key bakes in its collection
 * list, so the dev key cannot read the test's prefixed collections: this mints a throwaway
 * search-only parent key for them and deletes it when the test ends.
 */
function usesTypesenseInBrowser(): void
{
    usesTypesense();

    config(['scout.typesense.public-node' => ['host' => 'typesense', 'port' => 8108, 'protocol' => 'http']]);

    $keys = app(Client::class)->keys;
    $key = $keys->create([
        'description' => 'browser test '.config('scout.prefix'),
        'actions' => ['documents:search'],
        'collections' => [config('scout.prefix').'.*'],
        'expires_at' => now()->addHour()->timestamp,
    ]);

    // The search config endpoint answers 503 without a search-only key, and CI's .env has none.
    config([
        'scout.typesense.client-settings.admin_search_key' => $key['value'],
        'scout.typesense.client-settings.search_only_key' => $key['value'],
    ]);

    test()->beforeApplicationDestroyed(fn () => $keys[$key['id']]->delete());
}

/**
 * An image the user uploaded from a form but has not saved yet. Fake the media disk first.
 */
function stageImage(User $user, string $name = 'photo.png'): Media
{
    $upload = PendingUpload::create(['user_id' => $user->id]);

    return app(AddImageMedia::class)->execute($upload, UploadedFile::fake()->image($name, 800, 400), PendingUpload::COLLECTION);
}

function setPersonPhoto(User|Dutiable $owner, string $slot, array $properties = []): Media
{
    $person = $owner instanceof User ? $owner : User::withTrashed()->findOrFail($owner->dutiable_id);
    $media = stageImage($person);
    app(SyncPersonPhoto::class)->execute($owner, $slot, ['id' => $media->id, ...$properties], $person);

    return $media->refresh();
}

function makeUser(Tenant $tenant): User
{
    $user = User::factory()->hasAttached(Duty::factory()->for(Institution::factory()->for($tenant)),
        ['start_date' => now()->subDay()]
    )->create();

    return $user;
}

function asUser(User $user): TestCase
{
    return test()->actingAs($user)->withoutHeader('X-Inertia')->withoutHeader('X-Inertia-Version');
}

function asUserWithInertia(User $user): TestCase
{
    return test()->actingAs($user)->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
    ]);
}

function makeTenantUser(?string $role = null, ?Tenant $tenant = null): User
{
    $tenant ??= Tenant::query()->first();

    if (! $tenant) {
        throw new RuntimeException('No tenants found in database. Ensure test database is properly seeded.');
    }

    $user = makeUser($tenant);

    if ($role) {
        // Get the duty and assign role to it
        $duty = $user->duties()->first();

        // Ensure the duty is current (no end_date)
        $duty->pivot->end_date = null;
        $duty->pivot->save();

        // Assign role to duty (not user directly) - this is the correct pattern
        $duty->assignRole($role);
    }

    return $user;
}

function makeTenantUserWithRole(string $role, ?Tenant $tenant = null): User
{
    return makeTenantUser($role, $tenant);
}

/**
 * For access no seeded responsibility gives on its own.
 *
 * @param  list<string>  $permissions
 */
function makeTenantUserWithPermissions(array $permissions, ?Tenant $tenant = null): User
{
    $role = Role::factory()->create();
    $role->givePermissionTo($permissions);

    return makeTenantUser($role->name, $tenant);
}

/**
 * Leaves the purpose's responsibility without permissions, to test what the purpose allows by itself.
 */
function stripPurposePermissions(ResponsibilityPurpose $purpose): void
{
    RoleFactory::forPurpose($purpose)->syncPermissions([]);
}

/**
 * Gives the duty the responsibility carrying the purpose, scoped to its padalinys when the purpose has scopes.
 */
function grantPurpose(Duty $duty, ResponsibilityPurpose $purpose, ?Tenant $tenant = null): ResponsibilityGrant
{
    $grant = ResponsibilityGrant::factory()->forDuty($duty)->purpose($purpose);

    return ($purpose->isScoped() ? $grant->forTenant($tenant ?? $duty->institution->tenant) : $grant)->create();
}

function makeAdminUser(?Tenant $tenant = null): User
{
    $user = makeTenantUser(null, $tenant);
    $user->assignRole(config('permission.super_admin_role_name'));

    return $user;
}

// Controller test data providers (focused on commonly used controllers only)
function getControllerTestData(string $controller): array
{
    return match ($controller) {
        'Page' => [
            'valid' => [
                'title' => 'Test puslapis',
                'content' => [
                    'parts' => [
                        [
                            'type' => 'tiptap',
                            'json_content' => [
                                'type' => 'doc',
                                'content' => [
                                    [
                                        'type' => 'paragraph',
                                        'content' => [
                                            ['type' => 'text', 'text' => 'Test turinys'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                'lang' => 'lt',
                'is_active' => true,
            ],
            'invalid' => [
                'title' => '', // Required field empty
                'content' => ['parts' => []],
                'lang' => 'invalid',
            ],
        ],
        'Banner' => [
            'valid' => [
                'title' => 'Test baneris',
                'link_url' => 'https://example.com',
                'is_active' => true,
            ],
            'invalid' => [
                'title' => '', // Required field empty
            ],
        ],
        'Navigation' => [
            'valid' => [
                'name' => 'Test Navigation',
                'url' => '/test-nav',
                'parent_id' => 0,
                'order' => 1,
                'lang' => 'lt',
            ],
            'invalid' => [
                'name' => '', // Required field empty
                'url' => '',
            ],
        ],
        default => [
            'valid' => ['name' => 'Test'],
            'invalid' => ['name' => ''],
        ],
    };
}

function getControllerValidationErrors(string $controller): array
{
    return match ($controller) {
        'Page' => ['title', 'content.parts', 'lang'],
        'Banner' => ['title'],
        'Navigation' => ['name', 'url'],
        default => ['name'],
    };
}
