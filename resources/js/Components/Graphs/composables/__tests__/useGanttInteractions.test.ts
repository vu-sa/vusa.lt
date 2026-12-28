import * as d3 from 'd3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, ref } from 'vue';

import { useGanttInteractions } from '../useGanttInteractions';

function setup(dayWidth: number, viewportWidth = 1000) {
  const rightScroll = ref<HTMLElement | null>(document.createElement('div'));
  Object.defineProperty(rightScroll.value!, 'clientWidth', { value: viewportWidth });
  const dayWidthPx = ref(dayWidth);
  const afterRender = vi.fn((callback: () => void) => callback());

  const interactions = useGanttInteractions(
    {
      daysBefore: 60,
      daysAfter: 60,
      infiniteScroll: true,
      extendThresholdPx: 200,
      extendStepDays: 30,
    },
    { rightScroll, leftLabels: ref(null), curX: ref(null), dayWidthPx },
    { afterRender },
  );

  return { interactions, dayWidthPx, rightScroll };
}

const spanDays = (interactions: ReturnType<typeof useGanttInteractions>) =>
  d3.timeDay.count(interactions.minTime.value, interactions.maxTime.value);

describe('useGanttInteractions', () => {
  beforeEach(() => vi.useFakeTimers({ now: new Date(2026, 9, 18) }));
  afterEach(() => vi.useRealTimers());

  it('covers a viewport on each side of the screen from the start, however far out it is zoomed', () => {
    const { interactions } = setup(1);

    interactions.applyInitialExtension();

    // 1000 days on screen at 1px/day; the range reaches one more viewport each way.
    expect(spanDays(interactions)).toBeGreaterThanOrEqual(3000);
  });

  it('widens the range when zooming out, instead of stretching the scale', () => {
    const { interactions, dayWidthPx } = setup(9);
    interactions.applyInitialExtension();
    const before = spanDays(interactions);

    interactions.onScaleChange(1);

    expect(dayWidthPx.value).toBe(1);
    expect(spanDays(interactions)).toBeGreaterThan(before * 5);
  });

  it('extends a whole viewport per step near an edge at low zoom', () => {
    const { interactions, rightScroll } = setup(1);
    const el = rightScroll.value!;
    Object.defineProperty(el, 'scrollWidth', { value: 5000 });
    el.scrollLeft = 0;

    const before = interactions.extraBefore.value;
    interactions.onScroll();

    expect(interactions.extraBefore.value - before).toBe(1000);
  });

  it('stops at fixed minBound and maxBound without extending on init, zoom out, or edge scroll', () => {
    const rightScroll = ref<HTMLElement | null>(document.createElement('div'));
    Object.defineProperty(rightScroll.value!, 'clientWidth', { value: 1000 });
    Object.defineProperty(rightScroll.value!, 'scrollWidth', { value: 5000 });
    const dayWidthPx = ref(3);
    const minBound = computed(() => new Date(2024, 0, 1));
    const maxBound = computed(() => new Date(2027, 11, 31));

    const interactions = useGanttInteractions(
      {
        daysBefore: 60,
        daysAfter: 60,
        infiniteScroll: true,
        extendThresholdPx: 200,
        extendStepDays: 30,
        minBound,
        maxBound,
      },
      { rightScroll, leftLabels: ref(null), curX: ref(null), dayWidthPx },
      { afterRender: (callback) => callback() },
    );

    interactions.applyInitialExtension();
    interactions.onScaleChange(1);
    rightScroll.value!.scrollLeft = 0;
    interactions.onScroll();
    rightScroll.value!.scrollLeft = 4000;
    interactions.onScroll();

    expect(interactions.minTime.value).toEqual(minBound.value);
    expect(interactions.maxTime.value).toEqual(maxBound.value);
    expect(interactions.extraBefore.value).toBe(0);
    expect(interactions.extraAfter.value).toBe(0);
  });

  it('centres today inside the chart margin and follows labels only while in focus mode', () => {
    const el = document.createElement('div');
    const labels = document.createElement('div');
    Object.defineProperty(el, 'clientWidth', { value: 200 });
    const x = d3
      .scaleTime()
      .domain([new Date(2026, 9, 8), new Date(2026, 9, 28)])
      .range([0, 2000]);
    let focused = false;
    const interactions = useGanttInteractions(
      {
        daysBefore: 60,
        daysAfter: 60,
        infiniteScroll: false,
        extendThresholdPx: 200,
        extendStepDays: 30,
        marginLeft: 40,
      },
      {
        rightScroll: ref<HTMLElement | null>(el),
        leftLabels: ref<HTMLElement | null>(labels),
        curX: ref(x),
        dayWidthPx: ref(100),
      },
      { afterRender: (callback) => callback() },
    );

    interactions.applyInitialScrollPosition(x);
    expect(el.scrollLeft).toBe(x(new Date()) + 40 - 100);

    interactions.setupVerticalScrollSync(() => focused);
    labels.scrollTop = 30;
    labels.dispatchEvent(new Event('scroll'));
    expect(el.scrollTop).toBe(0);
    focused = true;
    labels.dispatchEvent(new Event('scroll'));
    expect(el.scrollTop).toBe(30);
  });
});
