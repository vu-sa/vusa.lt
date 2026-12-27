---
paths:
  - 'tests/Browser/**'
---

# Browser

## A browser test must prove something only a real browser can
Each test pays for Chromium, a login and chunk loads, and breaks on copy and layout churn. Write one only for client-side navigation and `<head>` swaps, computed layout (no sideways scroll at 390px, sticky or overlapping parts), CSS cascade results, pointer, drag and keyboard interaction, a real save through the UI, or "mounts against the built bundle without JS errors".
An element or text being present, an active tab, a badge role or props wiring goes in Vitest or a feature test. Check that neither already covers it.

## Computed CSS: cascade results, never pixels
- Fine: what only the cascade resolves, such as a surface's tokens, a reader preference taking effect, or overflow and stacking.
- Never: an exact height, width or radius, or a value one Tailwind utility already guarantees (`textTransform`, `textAlign`, `webkitLineClamp`). Test the variant or token class in Vitest.

## Keep the suite small and green
- One test per behaviour; check several viewports inside it with `$page->resize()`.
- Navigate with `$page->navigate($url)`, which uses the timeout from tests/Pest.php.
- Land on the page with `loginAsAdmin($user, $path, $width, $height)`; never log in and then navigate. One single-threaded PHP server serves each worker.
- Never commit a debugging test. Reproduce, fix, then keep a Vitest regression test.
- Update or delete a test that fails because the UI intentionally changed, in the same change.

## Selectors: data-testid / data-slot / role, not visible copy
`button:has-text("…")` only for copy unique on the page; never a localized placeholder. Many admin actions render twice (`form-page-save` / `form-page-mobile-save`), and Playwright's strict mode fails on the second match. Add a `data-testid` when a stable handle is missing.

## Browser tests must keep the PWA service worker disabled
Its activation can land mid-navigation on CI and fail with "interrupted by another navigation". `loginAsAdmin()` calls `disableServiceWorker()`. Details: tests/Browser/README.md.

## Subdomain-routed public pages need visitPublicSubdomain(), never visit()
The plugin's server binds 127.0.0.1, so subdomain routes 404 without `visitPublicSubdomain($subdomain, $path)` (tests/Pest.php). Add a new subdomain to `extra_hosts` in docker-compose.yml.
