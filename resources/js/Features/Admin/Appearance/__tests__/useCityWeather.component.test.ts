import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, nextTick, ref } from 'vue';

import { useCityWeather } from '../weather/useCityWeather';

const REFRESH_MS = 10 * 60 * 1000;

function setVisibility(state: DocumentVisibilityState) {
  Object.defineProperty(document, 'visibilityState', { configurable: true, value: state });
}

function weatherResponse(city: string) {
  return new Response(
    JSON.stringify({
      success: true,
      data: { city, snow: 1, wind: 3, isDay: true, temperature: -2 },
    }),
  );
}

function mountConsumer(initiallyEnabled = true) {
  const enabled = ref(initiallyEnabled);
  let sky!: ReturnType<typeof useCityWeather>;
  const wrapper = mount(
    defineComponent({
      setup() {
        sky = useCityWeather(() => enabled.value);
        return () => h('div');
      },
    }),
  );

  return {
    enabled,
    sky,
    async teardown() {
      enabled.value = false;
      await nextTick();
      wrapper.unmount();
    },
  };
}

describe('useCityWeather', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-10T12:00:00Z'));
    setVisibility('visible');
    vi.mocked(fetch).mockReset();
    vi.mocked(fetch).mockImplementation(() => Promise.resolve(weatherResponse('vilnius')));
  });

  afterEach(() => {
    setVisibility('visible');
    vi.useRealTimers();
    vi.restoreAllMocks();
  });

  it('skips periodic refreshes while hidden and refreshes once on return only when stale', async () => {
    const consumer = mountConsumer();
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(1);

    // Hidden for 5 minutes: no fetch while hidden and no fetch on return while fresh.
    setVisibility('hidden');
    vi.advanceTimersByTime(5 * 60 * 1000);
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(1);

    setVisibility('visible');
    document.dispatchEvent(new Event('visibilitychange'));
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(1);

    // Hidden past REFRESH_MS: interval skips while hidden, then returning refreshes once.
    setVisibility('hidden');
    vi.advanceTimersByTime(REFRESH_MS + 60_000);
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(1);

    setVisibility('visible');
    document.dispatchEvent(new Event('visibilitychange'));
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(2);

    await consumer.teardown();
  });

  it('shares one visibilitychange listener across consumers and removes it with the last one', async () => {
    const addSpy = vi.spyOn(document, 'addEventListener');
    const removeSpy = vi.spyOn(document, 'removeEventListener');

    const first = mountConsumer();
    const second = mountConsumer();
    await flushPromises();

    const added = addSpy.mock.calls.filter(([event]) => event === 'visibilitychange');
    expect(added).toHaveLength(1);

    await first.teardown();
    expect(removeSpy.mock.calls.filter(([event]) => event === 'visibilitychange')).toHaveLength(0);

    await second.teardown();
    expect(removeSpy.mock.calls.filter(([event]) => event === 'visibilitychange')).toHaveLength(1);
  });

  it('always loads when the city changes, even while hidden', async () => {
    const consumer = mountConsumer();
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(1);

    setVisibility('hidden');
    consumer.sky.choose('kaunas');
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(2);
    expect(vi.mocked(fetch).mock.lastCall?.[0]).toContain('city=kaunas');

    // Reset city back to vilnius so subsequent tests start cleanly.
    consumer.sky.choose('vilnius');
    await flushPromises();
    await consumer.teardown();
  });

  it('clears the cache once the last consumer unmounts so the next mount fetches fresh weather', async () => {
    const first = mountConsumer();
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(1);
    await first.teardown();

    const second = mountConsumer();
    await flushPromises();
    expect(fetch).toHaveBeenCalledTimes(2);
    await second.teardown();
  });
});
