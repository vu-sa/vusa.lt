import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import SeasonSettingsButton from '../SeasonSettingsButton.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const advent = { key: 'advent', year: 2026, treeLocked: false };

/** The button sits inside the dialog root, which `commonStubs` hides until it opens. */
const passThrough = { template: '<div><slot /></div>' };

const mountButton = async (season: typeof advent | null) => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({ season, auth: { user: { ui_preferences: {} } } }),
  );
  const Host = defineComponent({
    setup: () => {
      createUIPreferencesProvider();
      return () => h(SeasonSettingsButton);
    },
  });
  const wrapper = mount(Host, {
    global: { stubs: { ...commonStubs, Dialog: passThrough, DialogTrigger: passThrough } },
  });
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
    expect((await mountButton(null)).find('[data-slot="season-settings-open"]').exists()).toBe(
      false,
    );
  });

  it('switches only the decorations and leads to the appearance page for the rest', async () => {
    const fetchSpy = vi.fn().mockResolvedValue(new Response(null, { status: 204 }));
    vi.stubGlobal('fetch', fetchSpy);
    vi.stubGlobal('route', (name: string) => `/mocked/${name}`);
    const wrapper = await mountButton(advent);

    expect(wrapper.find('[data-slot="season-settings-open"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-preference]')).toHaveLength(1);
    expect(
      wrapper.get('[data-slot="season-settings-appearance-link"]').attributes('href'),
    ).toContain('profile.appearance');
    await wrapper.get('[data-preference="seasonal-decorations"]').trigger('click');
    await flushPromises();

    expect(sentBodies(fetchSpy)).toEqual([{ seasonal_decorations: false }]);
  });
});
