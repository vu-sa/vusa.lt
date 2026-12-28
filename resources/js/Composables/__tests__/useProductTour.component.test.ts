import { mount, flushPromises } from '@vue/test-utils';
import { driver, type Config } from 'driver.js';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent } from 'vue';

import { useAccessibilityPreferences } from '../useAccessibilityPreferences';
import { useProductTour } from '../useProductTour';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('driver.js', () => ({
  driver: vi.fn((config: Config = {}) => {
    let current = config;
    return {
      drive: vi.fn(),
      destroy: vi.fn(),
      getConfig: () => current,
      setConfig: vi.fn((next: Config) => {
        current = next;
      }),
    };
  }),
}));
vi.mock('../useApi', () => ({
  useApiMutation: vi.fn(() => ({ execute: vi.fn().mockResolvedValue(undefined) })),
}));

// jsdom lays nothing out; a rendered element is one that reports a box.
function anchor(name: string, rendered: boolean): HTMLElement {
  const el = document.createElement('div');
  el.dataset.tour = name;
  el.getClientRects = () => (rendered ? [{}] : []) as unknown as DOMRectList;
  document.body.appendChild(el);
  return el;
}

async function startWith(steps: Config['steps']) {
  const Host = defineComponent({
    setup() {
      const tour = useProductTour({ tourId: 'test-tour-v1', steps: steps! });
      tour.startTour(true);
      return () => null;
    },
  });
  mount(Host);
  await vi.dynamicImportSettled();
  await flushPromises();

  return vi.mocked(driver).mock.calls.at(-1)?.[0]?.steps ?? [];
}

afterEach(() => {
  document.body.innerHTML = '';
  vi.mocked(driver).mockClear();
});

describe('useProductTour anchors', () => {
  it('disables JavaScript animation and scrolling on a live preference change', async () => {
    const preferences = useAccessibilityPreferences();
    preferences.reset();
    await startWith([{ popover: { title: 'Welcome' } }]);
    const instance = vi.mocked(driver).mock.results.at(-1)!.value;
    try {
      expect(instance.getConfig()).toMatchObject({ animate: true, smoothScroll: true });
      preferences.reduceMotion.value = true;
      await flushPromises();
      expect(instance.getConfig()).toMatchObject({ animate: false, smoothScroll: false });
    } finally {
      preferences.reset();
      await flushPromises();
    }
  });

  it('highlights the rendered copy of an anchor that exists in both the phone and desktop chrome', async () => {
    anchor('search', false);
    const shown = anchor('search', true);

    const steps = await startWith([
      { element: '[data-tour="search"]', popover: { title: 'Search' } },
    ]);

    expect(steps.map((step) => step.element)).toEqual([shown]);
  });

  it('skips a step whose anchor is missing or hidden, and keeps one without an anchor', async () => {
    anchor('hidden', false);

    const steps = await startWith([
      { popover: { title: 'Welcome' } },
      { element: '[data-tour="hidden"]', popover: { title: 'Hidden' } },
      { element: '[data-tour="missing"]', popover: { title: 'Missing' } },
    ]);

    expect(steps.map((step) => step.popover?.title)).toEqual(['Welcome']);
  });
});
