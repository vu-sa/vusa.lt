import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';

import { useBackgroundWeather } from '../useAppearance';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const advent = { key: 'advent', year: 2026, treeLocked: false };
const outside = { condition: 'rain', snow: 1, rain: 3, wind: 6, isDay: true, temperature: 2 };

const mountWith = async (
  preferences: Record<string, unknown>,
  season: typeof advent | null = null,
) => {
  const fetchSpy = vi
    .fn()
    .mockImplementation(async () => new Response(JSON.stringify({ success: true, data: outside })));
  vi.stubGlobal('fetch', fetchSpy);
  vi.stubGlobal('route', (name: string) => `/mocked/${name}`);
  vi.mocked(usePage).mockReturnValue(
    createMockPage({ season, auth: { user: { ui_preferences: preferences } } }),
  );
  let appearance!: ReturnType<typeof useBackgroundWeather>;
  const Inner = defineComponent({
    setup: () => {
      appearance = useBackgroundWeather();
      return () => h('i');
    },
  });
  const wrapper = mount(
    defineComponent({
      setup: () => {
        createUIPreferencesProvider();
        return () => h(Inner);
      },
    }),
  );
  await flushPromises();
  const { background, snow, rain, precipitation } = appearance;
  const seen = {
    background: background.value.key,
    precipitation: precipitation.value,
    snow: snow.value,
    rain: rain.value,
    requests: fetchSpy.mock.calls.length,
  };
  wrapper.unmount();
  return seen;
};

describe('the background and what falls over it', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it('is winter in season and plain after it for someone who chose nothing', async () => {
    expect(await mountWith({}, advent)).toMatchObject({
      background: 'winter',
      precipitation: 'weather',
    });
    expect(await mountWith({})).toMatchObject({ background: 'plain' });
  });

  it('keeps a chosen background whatever the season', async () => {
    expect(await mountWith({ background: 'winter' })).toMatchObject({ background: 'winter' });
    expect(await mountWith({ background: 'plain' }, advent)).toMatchObject({ background: 'plain' });
  });

  it('follows the real rain and snow, never stops snowing, or stays clear, as chosen', async () => {
    expect(await mountWith({ background: 'winter' })).toMatchObject({ snow: 1, rain: 3 });
    expect(await mountWith({ background: 'winter', precipitation: 'snow' })).toMatchObject({
      snow: 2,
      rain: 0,
    });
    expect(await mountWith({ background: 'winter', precipitation: 'off' })).toMatchObject({
      snow: 0,
      rain: 0,
    });
  });

  it('lets nothing fall on plain paper and does not ask for the weather', async () => {
    expect(await mountWith({ background: 'plain', precipitation: 'snow' })).toMatchObject({
      precipitation: 'off',
      snow: 0,
      rain: 0,
      requests: 0,
    });
  });
});
