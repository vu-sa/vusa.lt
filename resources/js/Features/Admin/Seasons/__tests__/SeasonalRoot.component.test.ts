import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, nextTick, reactive } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';

import SeasonalRoot from '../SeasonalRoot.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const ADVENT = { key: 'advent', year: 2026, treeLocked: false };

/** The shell provides the preferences; the root reads them, as in AdminShell. */
function mountRoot() {
  let preferences!: ReturnType<typeof createUIPreferencesProvider>;
  const Shell = defineComponent({
    components: { SeasonalRoot },
    setup() {
      preferences = createUIPreferencesProvider();
    },
    template: '<SeasonalRoot />',
  });
  mount(Shell, { global: { stubs: { SeasonalAnchor: true } } });
  return preferences;
}

const marked = () => document.documentElement.getAttribute('data-season');

afterEach(() => {
  document.documentElement.removeAttribute('data-season');
  document.documentElement.removeAttribute('data-season-loader');
});

describe('SeasonalRoot', () => {
  it('marks the page in season and follows the decorations switch', async () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ season: ADVENT }));
    const preferences = mountRoot();

    expect(marked()).toBe('advent');
    expect(document.documentElement.getAttribute('data-season-loader')).toBe('advent');

    preferences.setSeasonalDecorations(false);
    await nextTick();
    expect(marked()).toBeNull();

    preferences.setSeasonalDecorations(true);
    await nextTick();
    expect(marked()).toBe('advent');
  });

  it('leaves the page unmarked for an account that opted out, or out of season', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({
        season: ADVENT,
        auth: { user: { ui_preferences: { seasonal_decorations: false } } },
      }),
    );
    mountRoot();
    expect(marked()).toBeNull();

    vi.mocked(usePage).mockReturnValue(createMockPage({ season: null }));
    mountRoot();
    expect(marked()).toBeNull();
  });

  it('clears the mark when navigation leaves the season', async () => {
    const page = reactive(createMockPage({ season: ADVENT }));
    vi.mocked(usePage).mockReturnValue(page);
    mountRoot();
    expect(marked()).toBe('advent');

    page.props.season = null;
    await nextTick();

    expect(marked()).toBeNull();
  });
});
