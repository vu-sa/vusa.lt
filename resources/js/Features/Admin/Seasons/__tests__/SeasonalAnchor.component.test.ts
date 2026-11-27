import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { usePage } from '@inertiajs/vue3';
import { defineComponent, h } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';

import { createMockPage } from '@/tests/helpers/createMockPage';

import SeasonalAnchor from '../SeasonalAnchor.vue';
import { useSeasonSnow } from '../useSeasonSnow';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const advent = { key: 'advent', year: 2026, treeLocked: false };

const mountAnchor = async (
  season: typeof advent | null,
  preferences: { seasonal_decorations?: boolean; seasonal_weather?: boolean } = {},
  name: 'context-bar' | 'winter-sky' = 'context-bar',
) => {
  vi.mocked(usePage).mockReturnValue(createMockPage({
    season,
    auth: { user: { ui_preferences: preferences } },
  }));
  // The provider reads the person's saved switch, as AdminLayout does.
  const Host = defineComponent({
    setup: () => {
      createUIPreferencesProvider();
      return () => h(SeasonalAnchor, { name });
    },
  });
  const wrapper = mount(Host);
  await flushPromises();
  return wrapper;
};

describe('SeasonalAnchor', () => {
  it('renders nothing out of season', async () => {
    expect((await mountAnchor(null)).find('[data-seasonal-anchor]').exists()).toBe(false);
  });

  it('renders nothing when the person switched decorations off', async () => {
    expect((await mountAnchor(advent, { seasonal_decorations: false })).find('[data-seasonal-anchor]').exists()).toBe(false);
  });

  it('keeps the winter sky when only the decorations are off', async () => {
    const wrapper = await mountAnchor(advent, { seasonal_decorations: false }, 'winter-sky');

    expect(wrapper.find('[data-anchor="winter-sky"]').exists()).toBe(true);
  });

  it('drops the winter sky when the winter background switch is off', async () => {
    const wrapper = await mountAnchor(advent, { seasonal_decorations: true, seasonal_weather: false }, 'winter-sky');

    expect(wrapper.find('[data-seasonal-anchor]').exists()).toBe(false);
  });

  it('loads the visual-only mobile garland for context-bar in season', async () => {
    const wrapper = await mountAnchor(advent);

    // The piece is a lazy chunk; under a parallel run its import can take over the default second.
    await vi.waitFor(() => expect(wrapper.find('[data-slot="context-bar-ornament"]').exists()).toBe(true), { timeout: 3000 });
    expect(wrapper.find('[data-anchor="context-bar"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="snow-egg"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('toggles the snowfall from the hero ornament and updates its label', async () => {
    const snow = useSeasonSnow();
    snow.stop();
    vi.mocked(usePage).mockReturnValue(createMockPage({
      season: advent,
      auth: { user: { ui_preferences: {} } },
    }));
    const Host = defineComponent({
      setup: () => {
        createUIPreferencesProvider();
        return () => h(SeasonalAnchor, { name: 'home-hero' });
      },
    });
    const wrapper = mount(Host);
    await flushPromises();
    await vi.waitFor(() => expect(wrapper.find('[data-slot="snow-egg"]').exists()).toBe(true), { timeout: 3000 });
    const egg = wrapper.get('[data-slot="snow-egg"]');
    try {
      await egg.trigger('click');
      expect(snow.gusting.value).toBe(true);
      expect(egg.attributes('aria-pressed')).toBe('true');
      expect(egg.attributes('aria-label')).toBe('season.snow_easter_egg_stop');

      await egg.trigger('click');
      expect(snow.gusting.value).toBe(false);
      expect(egg.attributes('aria-pressed')).toBe('false');
      expect(egg.attributes('aria-label')).toBe('season.snow_easter_egg');
    }
    finally {
      snow.stop();
      wrapper.unmount();
    }
  });
});
