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

const mountWeather = async (weatherOn: boolean, body: unknown = { success: true, data: null }) => {
  vi.stubGlobal('fetch', vi.fn().mockImplementation(async () => new Response(JSON.stringify(body))));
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
    const enabled = await mountWeather(true);
    expect(enabled.find('[data-slot="hero-weather"]').exists()).toBe(true);
    enabled.unmount();

    const disabled = await mountWeather(false);
    expect(disabled.find('[data-slot="hero-weather"]').exists()).toBe(false);
    disabled.unmount();
  });

  it('changes the city the whole season follows', async () => {
    const wrapper = await mountWeather(true);

    wrapper.findComponent(WeatherNote).vm.$emit('choose', 'kaunas');
    await flushPromises();

    expect(wrapper.findComponent(WeatherNote).props('city')).toBe('kaunas');
    wrapper.unmount();
  });

  it('clears the previous weather when the next city request fails', async () => {
    const weather = { temperature: -2, snow: 1, wind: 2, isDay: true };
    const wrapper = await mountWeather(true, { success: true, data: weather });
    const note = wrapper.getComponent(WeatherNote);
    note.vm.$emit('choose', note.props('city') === 'vilnius' ? 'kaunas' : 'vilnius');
    await flushPromises();
    expect(note.props('weather')).toEqual(weather);

    vi.mocked(globalThis.fetch).mockResolvedValueOnce(new Response(null, { status: 503 }));
    note.vm.$emit('choose', 'siauliai');
    await flushPromises();
    expect(note.props('weather')).toBeNull();
    wrapper.unmount();
  });
});
