---
paths:
  - 'resources/js/**/*.test.ts'
  - 'vitest.config.ts'
  - 'tests/setup.ts'
---

# Js

## Mock shared modules through one shared factory
A per-file factory bakes that file's state into the module. Use the shared one (linted for Inertia) plus per-test state:
  vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
  vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));

## Specs must run under pool: 'vmThreads'
Each file gets its own VM context over the real jsdom window, which keeps mocks isolated and the suite about three times faster.
- Never redefine or stub `window.location`; jsdom's is non-configurable. Set the URL with `jsdom.reconfigure({ url })`, and return the URL from a function to test navigation (`tenantSwitchUrl` in useTenantOptions).
- Don't construct a second `new JSDOM()`; use the environment's `document`.
- Polyfill missing Node globals in tests/setup.ts, not per file.
- Keep `vi.dynamicImportSettled()` in tests/setup.ts: pending async imports otherwise reject with "Vite module runner has been closed".
