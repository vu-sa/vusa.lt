import { router, usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { globalProgress } from '@/Composables/useTutorialProgress';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';

import ShowAppearance from '../ShowAppearance.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const photo = (key: string) => ({
  key,
  url: `/${key}.jpg`,
  thumb: `/${key}.jpg`,
  srcset: null,
  focalPoint: null,
  label: key,
});
const fetchSpy = vi.fn();

const mountPage = async (
  preferences: Record<string, unknown> = {},
  season: Record<string, unknown> | null = null,
) => {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({ season, auth: { user: { ui_preferences: preferences } } }),
  );
  const wrapper = mount(
    defineComponent({
      setup: () => {
        createUIPreferencesProvider();
        return () =>
          h(ShowAppearance, {
            ownPhoto: null,
            tenantPhotos: [photo('tenant:1')],
            communityPhotos: [photo('community:camp')],
          });
      },
    }),
  );
  await flushPromises();
  return wrapper;
};

const saved = () =>
  fetchSpy.mock.calls
    .filter(([, init]) => (init as RequestInit)?.method === 'PATCH')
    .map(([, init]) => JSON.parse(String((init as RequestInit).body)));

describe('ShowAppearance', () => {
  beforeEach(() => {
    fetchSpy.mockReset().mockImplementation(async () => new Response(null, { status: 204 }));
    vi.stubGlobal('fetch', fetchSpy);
    vi.stubGlobal('route', (name: string) => `/mocked/${name}`);
  });
  afterEach(() => vi.unstubAllGlobals());

  it('saves a chosen background and only then offers snow and rain', async () => {
    const wrapper = await mountPage();
    expect(wrapper.find('[data-section="precipitation"]').exists()).toBe(false);

    await wrapper.get('input[name="app-background"][value="winter"]').setValue();
    await flushPromises();
    await wrapper.get('[data-testid="precipitation-snow"]').trigger('click');
    await flushPromises();

    expect(saved()).toEqual([{ background: 'winter' }, { precipitation: 'snow' }]);
    wrapper.unmount();
  });

  it('saves the hero photo and falls back to the automatic one when the chosen photo is gone', async () => {
    const wrapper = await mountPage({ hero_photo: 'tenant:99' });
    const checked = () =>
      (
        wrapper
          .findAll('input[name="hero-photo"]')
          .find((input) => (input.element as HTMLInputElement).checked)?.element as HTMLInputElement
      ).value;
    expect(checked()).toBe('auto');

    await wrapper.get('input[value="tenant:1"]').setValue();
    await flushPromises();

    expect(checked()).toBe('tenant:1');
    expect(saved()).toEqual([{ hero_photo: 'tenant:1' }]);
    expect(router.flushAll).toHaveBeenCalled();
    wrapper.unmount();
  });

  it('clears the "New" tag from the menus when opened', async () => {
    globalProgress.value = {};
    fetchSpy.mockImplementation(async () => Response.json({ success: true, data: {} }));
    const wrapper = await mountPage();

    expect(globalProgress.value).toHaveProperty('spotlight-appearance-page-v2');
    globalProgress.value = {};
    wrapper.unmount();
  });

  it('saves smooth animations, also without a background', async () => {
    const wrapper = await mountPage({ background: 'plain' });
    await wrapper.get('[data-testid="animations-smooth"]').trigger('click');
    await flushPromises();

    expect(saved()).toEqual([{ animations: 'smooth' }]);
    wrapper.unmount();
  });

  it('saves the photo height', async () => {
    const wrapper = await mountPage();
    await wrapper.get('[data-testid="hero-height-high"]').trigger('click');
    await flushPromises();

    expect(saved()).toEqual([{ hero_height: 'high' }]);
    wrapper.unmount();
  });

  it('sends the newest choice after a lost response, even when it equals the last saved one', async () => {
    let loseResponse!: () => void;
    fetchSpy.mockImplementationOnce(
      () =>
        new Promise((_, reject) => {
          loseResponse = () => reject(new TypeError('Failed to fetch'));
        }),
    );
    const wrapper = await mountPage({ background: 'plain', hero_weather: false });

    await wrapper.get('input[name="app-background"][value="winter"]').setValue();
    await wrapper.get('input[name="app-background"][value="plain"]').setValue();
    loseResponse();
    await flushPromises();

    expect(saved()).toEqual([{ background: 'winter' }, { background: 'plain' }]);
    wrapper.unmount();
  });

  it('keeps the city row inside the weather panel when only the background uses weather', async () => {
    const wrapper = await mountPage({ background: 'winter', hero_weather: false });

    const weatherSection = wrapper.get('[data-section="weather"]');
    expect(weatherSection.find('[data-slot="weather-city-row"]').exists()).toBe(true);
    expect(weatherSection.get('[data-slot="weather-city-row"]').text()).toContain(
      'appearance.weather.city',
    );
    wrapper.unmount();
  });

  it('renders seasonal decorations in season and saves toggling them', async () => {
    const wrapper = await mountPage(
      { seasonal_decorations: true },
      { key: 'advent', year: 2026, treeLocked: false },
    );

    const seasonSection = wrapper.get('[data-section="season"]');
    await seasonSection.get('[role="switch"]').trigger('click');
    await flushPromises();

    expect(saved()).toEqual([{ seasonal_decorations: false }]);
    wrapper.unmount();
  });

  it('returns to the last saved choice when saving fails', async () => {
    fetchSpy.mockImplementation(async () => new Response(null, { status: 500 }));
    const wrapper = await mountPage();

    await wrapper.get('input[name="app-background"][value="winter"]').setValue();
    await flushPromises();

    expect(
      (wrapper.get('input[name="app-background"][value="auto"]').element as HTMLInputElement)
        .checked,
    ).toBe(true);
    wrapper.unmount();
  });
});
