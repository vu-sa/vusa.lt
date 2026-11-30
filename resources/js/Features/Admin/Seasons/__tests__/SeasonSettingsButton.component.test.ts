import { afterEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { usePage } from '@inertiajs/vue3';
import { defineComponent, h } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import SeasonSettingsButton from '../SeasonSettingsButton.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const advent = { key: 'advent', year: 2026, treeLocked: false };

const mountButton = async (season: typeof advent | null) => {
  vi.mocked(usePage).mockReturnValue(createMockPage({ season, auth: { user: { ui_preferences: {} } } }));
  const Host = defineComponent({
    setup: () => {
      createUIPreferencesProvider();
      return () => h(SeasonSettingsButton);
    },
  });
  const wrapper = mount(Host, { global: { stubs: commonStubs } });
  await flushPromises();
  return wrapper;
};

const sentBodies = (fetchSpy: ReturnType<typeof vi.fn>) =>
  fetchSpy.mock.calls.map(([, init]) => JSON.parse((init as RequestInit).body as string));

describe('SeasonSettingsButton', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('is absent out of season', async () => {
    expect((await mountButton(null)).find('[data-slot="season-settings-open"]').exists()).toBe(false);
  });

  it.each([
    ['seasonal-decorations', { seasonal_decorations: false }],
    ['seasonal-weather', { seasonal_weather: false }],
  ])('switching %s off saves only that switch', async (preference, body) => {
    const fetchSpy = vi.fn().mockResolvedValue(new Response(null, { status: 204 }));
    vi.stubGlobal('fetch', fetchSpy);
    vi.stubGlobal('route', (name: string) => `/mocked/${name}`);
    const wrapper = await mountButton(advent);

    await wrapper.get('[data-slot="season-settings-open"]').trigger('click');
    await wrapper.get(`[data-preference="${preference}"]`).trigger('click');
    await flushPromises();

    expect(sentBodies(fetchSpy)).toEqual([body]);
  });
});
