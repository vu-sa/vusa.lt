import { config } from '@vue/test-utils';
import { afterAll, vi } from 'vite-plus/test';

import { defaultMockPage } from '../resources/js/mocks/defaultPageProps';

// Note: Icon auto-imports now handled by unplugin-icons in vitest.config.ts
// No need to manually mock individual icons anymore

// Node 26 defines `localStorage`/`sessionStorage` as native globals whose getter returns
// undefined unless the process was started with --localstorage-file. Because that property
// already exists on globalThis (which *is* the jsdom window), jsdom never installs its own —
// leaving both undefined. Provide a fresh in-memory Storage per test file instead.
const createStorage = (): Storage => {
  const entries = new Map<string, string>();

  return {
    get length() {
      return entries.size;
    },
    key: (index: number) => [...entries.keys()][index] ?? null,
    getItem: (key: string) => entries.get(String(key)) ?? null,
    setItem: (key: string, value: string) => void entries.set(String(key), String(value)),
    removeItem: (key: string) => void entries.delete(String(key)),
    clear: () => entries.clear(),
  } as Storage;
};

for (const key of ['localStorage', 'sessionStorage'] as const) {
  Object.defineProperty(globalThis, key, {
    value: createStorage(),
    configurable: true,
    writable: true,
  });
}

// Under `pool: 'vmThreads'` the window's `performance` is jsdom's, which lacks the timeline API
// that @inertiajs/core reads on import to detect back/forward navigation.
if (typeof performance.getEntriesByType !== 'function') {
  performance.getEntriesByType = () => [];
}

// jsdom has no Range geometry; editor focus may ask for it while scrolling a selection.
if (typeof Range !== 'undefined' && typeof Range.prototype.getClientRects !== 'function') {
  Range.prototype.getClientRects = () => [] as unknown as DOMRectList;
  Range.prototype.getBoundingClientRect = () => new DOMRect();
}

// jsdom cannot observe layout changes.
if (typeof ResizeObserver === 'undefined') {
  globalThis.ResizeObserver = class {
    observe() {}
    unobserve() {}
    disconnect() {}
  };
}

// Async components start loading on mount; under `vmThreads` any import still pending when the
// file ends rejects with "Vite module runner has been closed" and fails the run.
afterAll(() => vi.dynamicImportSettled());

const { mockRoute } = vi.hoisted(() => {
  // Ziggy's no-argument route() returns the router; the shell asks it which page is current.
  const routeRouter = { current: () => false };

  const mockRoute = (name?: string, params?: unknown) => {
    if (name === undefined) return routeRouter;
    const paramEntries =
      params && typeof params === 'object'
        ? Object.entries(params).filter(([, v]) => v !== undefined)
        : [];
    const queryString =
      paramEntries.length > 0
        ? `?${paramEntries.map(([k, v]) => `${k}=${encodeURIComponent(String(v))}`).join('&')}`
        : '';
    return `/mocked-route/${name}${queryString}`;
  };

  return { mockRoute };
});

// Mock route function from Ziggy
vi.mock('ziggy-js', () => ({
  default: mockRoute,
  route: mockRoute,
}));

// Stub global route() for composable unit tests (not covered by config.global.mocks)
vi.stubGlobal('route', mockRoute);

// Mock InertiaJS using centralized mock
vi.mock('@inertiajs/vue3', async () => {
  const inertiaMock = await import('../resources/js/mocks/inertia.mock.ts');
  return {
    Link: inertiaMock.Link,
    Head: inertiaMock.Head,
    Deferred: inertiaMock.Deferred,
    WhenVisible: inertiaMock.WhenVisible,
    useRemember: inertiaMock.useRemember,
    usePage: inertiaMock.usePage,
    router: inertiaMock.router,
    useForm: inertiaMock.useForm,
    useHttp: inertiaMock.useHttp,
  };
});

// Helper function for translations - used by both imports and template globals
const translateFn = (key: string, params?: unknown) => key;

// Mock i18n functions
vi.mock('laravel-vue-i18n', () => ({
  trans: translateFn,
  transChoice: vi.fn((key: string, count: number, params?: unknown) => key),
  createI18nInstance: vi.fn(),
  loadLanguageAsync: vi.fn(),
  // Components that pick between lt/en label maps read this at render time.
  getActiveLanguage: vi.fn(() => 'lt'),
}));

// Keys stay verbatim in specs, so keep the entity in the text: 'entity_actions.edit:duty'.
vi.mock('@/Utils/entityText', () => ({
  entityText: (action: string, entity: string) => `entity_actions.${action}:${entity}`,
}));

// Add global properties to Vue component instances for testing

config.global.mocks = {
  // Mock $t template global property
  $t: translateFn,
  // Mock $tChoice template global property
  $tChoice: (key: string, count: number, params?: unknown) => key,
  // Add route helper as a global property if used in templates
  route: mockRoute,
  // Add $page using centralized mock data
  $page: defaultMockPage(),
};

// Mock fetch for any remaining network calls
Object.defineProperty(global, 'fetch', {
  writable: true,
  value: vi.fn().mockResolvedValue({
    ok: true,
    status: 200,
    json: vi.fn().mockResolvedValue({ hits: [], found: 0, facet_counts: [] }),
    text: vi.fn().mockResolvedValue(''),
  }),
});

// Add global provide/inject mocks for commonly used dependencies
config.global.provide = {
  // Add any app-level dependencies that might be injected
  'app-config': {
    locale: 'lt',
    debug: false,
  },
};
