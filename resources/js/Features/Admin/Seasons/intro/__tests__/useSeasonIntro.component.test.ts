import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import type { DriveStep, PopoverDOM } from 'driver.js';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import { globalProgress, resetInitialization } from '@/Composables/useTutorialProgress';
import { createUIPreferencesProvider } from '@/Composables/useUIPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';

import { useSeasonIntro, WELCOME_TOUR_ID } from '../useSeasonIntro';

const tour = vi.hoisted(() => ({
  startTour: vi.fn(),
  closeTour: vi.fn(),
  options: null as { tourId: string; steps: () => DriveStep[] } | null,
}));
const sonner = vi.hoisted(() => {
  const fn = vi.fn();
  const dismiss = vi.fn();
  return { toast: Object.assign(fn, { dismiss }), fn, dismiss };
});

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('vue-sonner', () => ({ toast: sonner.toast }));
vi.mock('@/Composables/useProductTour', () => ({
  useProductTour: (options: { tourId: string; steps: () => DriveStep[] }) => {
    tour.options = options;
    return { startTour: tour.startTour, closeTour: tour.closeTour };
  },
}));

const ADVENT = { key: 'advent', year: 2026, treeLocked: false };

const WELCOMED = { [WELCOME_TOUR_ID]: '2026-11-01T00:00:00Z' };

function mountIntro(
  season: unknown = ADVENT,
  decorations = true,
  progress: Record<string, string> = WELCOMED,
) {
  vi.mocked(usePage).mockReturnValue(
    createMockPage({
      season,
      auth: {
        user: {
          tutorial_progress: progress,
          ui_preferences: { seasonal_decorations: decorations },
        },
      },
    }) as ReturnType<typeof usePage>,
  );

  return mount(
    defineComponent({
      setup() {
        createUIPreferencesProvider();
        return () =>
          h(
            defineComponent({
              setup() {
                useSeasonIntro();
                return () => h('div');
              },
            }),
          );
      },
    }),
  );
}

/** A popover shell like driver.js hands to `onPopoverRender`. */
function popover(): PopoverDOM {
  const wrapper = document.createElement('div');
  const description = document.createElement('div');
  wrapper.append(description);
  return { wrapper, description } as unknown as PopoverDOM;
}

describe('useSeasonIntro', () => {
  beforeEach(() => {
    vi.useFakeTimers();
    tour.startTour.mockReset();
    tour.closeTour.mockReset();
    tour.options = null;
    sonner.fn.mockReset();
    sonner.dismiss.mockReset();
    resetInitialization();
    document.body.innerHTML = '';
  });

  afterEach(() => vi.useRealTimers());

  it('shows a persistent dismissible toast in season and opens the tour when clicked', () => {
    mountIntro();
    vi.advanceTimersByTime(1000);

    expect(tour.options?.tourId).toBe('season-advent-2026');
    expect(tour.startTour).not.toHaveBeenCalled();
    expect(sonner.fn).toHaveBeenCalledTimes(1);

    const [, options] = sonner.fn.mock.calls[0] as [
      string,
      {
        duration: number;
        closeButton: boolean;
        action: { onClick: () => void };
        onDismiss: () => void;
      },
    ];
    expect(options.duration).toBe(Number.POSITIVE_INFINITY);
    expect(options.closeButton).toBe(true);

    options.action.onClick();
    expect(sonner.dismiss).toHaveBeenCalledWith('season-advent-2026');
    expect(tour.startTour).toHaveBeenCalledWith(true);
  });

  it('marks the intro completed when the user dismisses the toast', () => {
    vi.mocked(fetch).mockResolvedValue(new Response(null, { status: 204 }));
    mountIntro();
    vi.advanceTimersByTime(1000);

    const [, options] = sonner.fn.mock.calls[0] as [string, { onDismiss: () => void }];
    options.onDismiss();

    expect(globalProgress.value['season-advent-2026']).toBeTruthy();
  });

  it.each([
    ['out of season', () => mountIntro(null)],
    ['with the decorations switched off', () => mountIntro(ADVENT, false)],
    ['before the Pradžia welcome tour', () => mountIntro(ADVENT, true, {})],
    [
      'after it was seen',
      () => mountIntro(ADVENT, true, { ...WELCOMED, 'season-advent-2026': 'y' }),
    ],
    [
      'over a form page',
      () => {
        document.body.innerHTML = '<div data-slot="form-page"></div>';
        mountIntro();
      },
    ],
    [
      'over an open dialog (such as ActionWindow)',
      () => {
        document.body.innerHTML = '<div role="dialog"></div>';
        mountIntro();
      },
    ],
  ])('stays shut %s', (_, setup) => {
    setup();
    vi.advanceTimersByTime(1000);

    expect(sonner.fn).not.toHaveBeenCalled();
    expect(tour.startTour).not.toHaveBeenCalled();
  });

  it('omits the ornament hanging step once the tree is locked', () => {
    mountIntro({ ...ADVENT, treeLocked: true });

    expect(tour.options!.steps()).toHaveLength(4);
  });

  it('puts the decorations switch in the first dialog and saves a change', async () => {
    vi.mocked(fetch).mockResolvedValue(new Response(null, { status: 204 }));
    mountIntro();
    const dom = popover();
    tour.options!.steps()[0]!.popover!.onPopoverRender!(dom, {} as never);

    const boxes = dom.wrapper.querySelectorAll<HTMLInputElement>('input[type="checkbox"]');
    expect(
      [...dom.wrapper.querySelectorAll('[data-preference]')].map((row) =>
        row.getAttribute('data-preference'),
      ),
    ).toEqual(['seasonal-decorations']);
    expect([...boxes].map((box) => box.checked)).toEqual([true]);

    boxes[0]!.checked = false;
    boxes[0]!.dispatchEvent(new Event('change'));
    await vi.waitFor(() => expect(fetch).toHaveBeenCalled());

    const [, init] = vi.mocked(fetch).mock.calls.at(-1)!;
    expect(JSON.parse(String(init?.body))).toEqual({ seasonal_decorations: false });
  });

  it.each([
    [1, 'season-tree'],
    [2, 'ornament-box'],
    [3, 'advent-house'],
  ])('draws step %i above its title', async (index) => {
    mountIntro();
    const dom = popover();
    const title = document.createElement('header');
    dom.wrapper.prepend(title);
    (dom as unknown as { title: HTMLElement }).title = title;
    tour.options!.steps()[index]!.popover!.onPopoverRender!(dom, {} as never);
    document.body.append(dom.wrapper);
    await vi.dynamicImportSettled();
    await vi.waitFor(() =>
      expect(dom.wrapper.querySelector('.season-intro-art')?.children.length).toBeGreaterThan(0),
    );

    expect(dom.wrapper.firstElementChild?.className).toBe('season-intro-art');
  });

  it('ends with a tree link that closes the tour and navigates via Inertia', () => {
    const visitSpy = vi.spyOn(router, 'visit').mockImplementation(() => {});
    mountIntro();
    const last = tour.options!.steps().at(-1)!;
    const dom = popover();
    last.popover!.onPopoverRender!(dom, {} as never);

    expect(last.element).toBeUndefined();
    const link = dom.wrapper.querySelector('a')!;
    expect(link.getAttribute('href')).toContain('seasonTree.show');

    link.dispatchEvent(new MouseEvent('click', { cancelable: true }));
    expect(tour.closeTour).toHaveBeenCalledTimes(1);
    expect(visitSpy).toHaveBeenCalledWith(link.getAttribute('href'));
  });

  it('points the last dialog at the fir button when it is on screen', () => {
    const fir = document.createElement('button');
    fir.dataset.slot = 'season-settings-open';
    fir.getClientRects = () => [{}] as unknown as DOMRectList;
    document.body.append(fir);
    mountIntro();

    expect(tour.options!.steps().at(-1)!.element).toBe('[data-slot="season-settings-open"]');
  });
});
