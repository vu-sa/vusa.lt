<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Vite;

pest()->use(RefreshDatabase::class);

it('passes the accessibility audit on public pages', function (string $path, string $selector): void {
    $page = visitPublicSubdomain('www', $path);

    disableServiceWorker($page);
    waitForInertiaRender($page, $selector);

    // Axe measures effective colors, including the consent card's entrance opacity.
    $page->page()->waitForFunction(<<<'JS'
        () => {
            const consent = document.querySelector('[data-slot="cookie-consent"]');
            return consent && !consent.parentElement.classList.contains('fade-enter-active');
        }
        JS);

    $page->assertNoJavaScriptErrors()->assertNoAccessibilityIssues();
})->with([
    'home' => ['/lt', 'main h1'],
    'contacts' => ['/lt/kontaktai', '.contacts-page h1'],
]);

it('passes the accessibility audit on the guest login page', function (): void {
    pest()->browser()->withHost(null);
    app(Vite::class)->useHotFile(storage_path('framework/testing/vite-hot-disabled'));

    $page = visit('/robots.txt');
    disableServiceWorker($page);
    $page->navigate('/login');
    waitForInertiaRender($page, 'main h1');

    $page->assertNoJavaScriptErrors()->assertNoAccessibilityIssues();
});
