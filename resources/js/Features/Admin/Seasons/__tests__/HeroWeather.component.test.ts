import { afterEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { usePage } from '@inertiajs/vue3';
import { defineComponent, h } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';

import { createMockPage } from '@/tests/helpers/createMockPage';

import HeroWeather from '../weather/HeroWeather.vue';
import WeatherNote from '../weather/WeatherNote.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const advent = { key: 'advent', year: 2026, treeLocked: false };

const mountWeather = async (weatherOn: boolean) => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({ success: true, data: null }))));
  vi.stubGlobal('route', (name: string) => `/mocked/${name}`);
  vi.mocked(usePage).mockReturnValue(createMockPage({ season: advent, auth: { user: { ui_preferences: { seasonal_weather: weatherOn } } } }));
  const Host = defineComponent({
    setup: () => {
      createUIPreferencesProvider();
      return () => h(HeroWeather);
    },
  });
  const wrapper = mount(Host);
  await flushPromises();
  return wrapper;
};

describe('HeroWeather', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('shows only while the winter background is on', async () => {
    expect((await mountWeather(true)).find('[data-slot="hero-weather"]').exists()).toBe(true);
    expect((await mountWeather(false)).find('[data-slot="hero-weather"]').exists()).toBe(false);
  });

  it('changes the city the whole season follows', async () => {
    const wrapper = await mountWeather(true);

    wrapper.findComponent(WeatherNote).vm.$emit('choose', 'kaunas');
    await flushPromises();

    expect(wrapper.findComponent(WeatherNote).props('city')).toBe('kaunas');
  });
});
