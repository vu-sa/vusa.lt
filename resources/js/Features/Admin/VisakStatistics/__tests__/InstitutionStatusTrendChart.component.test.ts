import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vite-plus/test';

import InstitutionStatusTrendChart from '../InstitutionStatusTrendChart.vue';
import type { InstitutionStatusHistoryPoint } from '../types';

function point(
  date: string,
  overrides: Partial<InstitutionStatusHistoryPoint> = {},
): InstitutionStatusHistoryPoint {
  return {
    date,
    all: 4,
    needs_attention: 1,
    overdue: 1,
    approaching: 0,
    no_activity: 0,
    recent_check_in: 0,
    current: 3,
    ...overrides,
  };
}

describe('InstitutionStatusTrendChart', () => {
  let wrapper: ReturnType<typeof mount>;
  afterEach(() => {
    wrapper?.unmount();
    vi.restoreAllMocks();
  });

  it('shows the empty state when there is no data and it is not loading', () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: { data: [], loading: false },
    });

    expect(wrapper.text()).toContain('visak.institution_summary.trend_empty');
    expect(wrapper.find('[data-testid="trend-chart-svg"]').exists()).toBe(false);
  });

  it('shows a loading indicator instead of the empty state while the first fetch is pending', () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: { data: [], loading: true },
    });

    expect(wrapper.text()).not.toContain('visak.institution_summary.trend_empty');
    expect(wrapper.find('[data-slot="institution-trend-skeleton"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="trend-chart-svg"]').exists()).toBe(false);
  });

  it('renders the chart once data arrives on an already-mounted (initially empty) instance', async () => {
    // Regression test: on first Trend-tab activation the chart mounts with
    // data=[] before the fetch resolves, then data arrives while the component
    // stays mounted (no remount) — the <svg> only enters the DOM at that point
    // (see template v-else), so the data watcher must wait a tick for Vue to
    // patch the DOM before it can find the ref.
    wrapper = mount(InstitutionStatusTrendChart, {
      props: { data: [], loading: true },
    });
    expect(wrapper.find('[data-testid="trend-chart-svg"]').exists()).toBe(false);

    await wrapper.setProps({ data: [point('2026-05-01'), point('2026-05-02')], loading: false });

    expect(wrapper.find('[data-testid="trend-chart-svg"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="institution-trend-skeleton"]').exists()).toBe(false);
  });

  it('renders the chart with the shared inline legend once data arrives', () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: {
        data: [point('2026-05-01'), point('2026-05-02'), point('2026-05-03')],
        loading: false,
      },
    });

    expect(wrapper.find('[data-testid="trend-chart-svg"]').exists()).toBe(true);
    expect(wrapper.find('[data-slot="chart-legend"]').exists()).toBe(true);
  });

  it('keeps flow information out of a separate legend', async () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: { data: [point('2026-05-01'), point('2026-05-02')], loading: false },
    });
    expect(wrapper.find('[data-slot="trend-flow-legend"]').exists()).toBe(false);

    await wrapper.setProps({
      data: [
        point('2026-05-01', { entered_attention: 1, left_attention: 0 }),
        point('2026-05-02', { entered_attention: 0, left_attention: 2 }),
      ],
    });

    expect(wrapper.find('[data-slot="trend-flow-legend"]').exists()).toBe(false);
  });

  it('marks the baseline day only when it falls inside the range', async () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: {
        data: [point('2026-05-01'), point('2026-05-02'), point('2026-05-03')],
        loading: false,
        baselineDate: '2026-05-02',
      },
    });
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="trend-baseline-marker"]').exists()).toBe(true);

    await wrapper.setProps({ baselineDate: '2026-01-01' });
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="trend-baseline-marker"]').exists()).toBe(false);
  });

  it('marks the flow of each day and offers keyboard inspection of daily counts', async () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: {
        data: [
          point('2026-05-04', { left_attention: 2, entered_attention: 1, reconstructed: true }),
          point('2026-05-05', { left_attention: 3, entered_attention: 2, reconstructed: true }),
        ],
      },
    });
    expect(
      wrapper.findAll('rect[data-direction="1"]').map((bar) => bar.attributes('data-count')),
    ).toEqual(['2', '3']);
    expect(
      wrapper.findAll('rect[data-direction="-1"]').map((bar) => bar.attributes('data-count')),
    ).toEqual(['1', '2']);
    expect(wrapper.find('mask').exists()).toBe(false);
    expect(
      wrapper.findAll('path[class^=fill-]').map((path) => path.attributes('class')?.split(' ')[0]),
    ).toEqual([
      'fill-plot-good',
      'fill-plot-b',
      'fill-plot-mid',
      'fill-plot-bad',
      'fill-secondary',
    ]);
    expect(wrapper.find('[data-testid="trend-count-axis"]').exists()).toBe(true);
    const inspector = wrapper.get('[data-testid="trend-inspector"]');
    await inspector.trigger('focus');
    expect(document.querySelector('[data-slot=trend-tooltip]')?.textContent).toContain(
      '2026-05-04',
    );
    await inspector.trigger('keydown', { key: 'ArrowRight' });
    expect(document.querySelector('[data-slot=trend-tooltip]')?.textContent).toContain(
      '2026-05-05',
    );
  });
  it('portals inspection outside the chart and dismisses it on scroll', async () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: { data: [point('2026-05-01'), point('2026-05-02')] },
      attachTo: document.body,
    });
    await wrapper.get('[data-testid="trend-inspector"]').trigger('focus');
    expect(document.body.querySelector('[data-slot="trend-tooltip"]')?.textContent).toContain(
      '2026-05-01',
    );
    expect(wrapper.find('[data-slot="trend-tooltip"]').exists()).toBe(false);
    window.dispatchEvent(new Event('scroll'));
    await wrapper.vm.$nextTick();
    expect(document.body.querySelector('[data-slot="trend-tooltip"]')).toBeNull();
  });

  it('places the reference label on the left at the right boundary', async () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: { data: [point('2026-05-01'), point('2026-05-02')], baselineDate: '2026-05-02' },
    });
    await wrapper.vm.$nextTick();
    const label = wrapper
      .findAll('text')
      .find((element) => element.text() === 'metrics.history.baseline_end');
    expect(label?.attributes('text-anchor')).toBe('end');
    expect(Number(label?.attributes('y'))).toBeLessThan(
      Number(wrapper.get('[data-testid=trend-baseline-marker]').attributes('y1')),
    );
  });

  it('starts keyboard inspection on available data and skips missing days', async () => {
    wrapper = mount(InstitutionStatusTrendChart, {
      props: {
        data: [point('2026-05-01'), point('2026-05-03')],
        missingDates: ['2026-04-30', '2026-05-02'],
      },
    });
    const inspector = wrapper.get('[data-testid="trend-inspector"]');
    await inspector.trigger('focus');
    expect(document.querySelector('[data-slot=trend-tooltip]')?.textContent).toContain(
      '2026-05-01',
    );
    await inspector.trigger('keydown', { key: 'ArrowRight' });
    expect(document.querySelector('[data-slot=trend-tooltip]')?.textContent).toContain(
      '2026-05-03',
    );
  });

  it('groups the flow of a long period into bars of the same width', () => {
    const start = new Date('2026-01-01T12:00:00Z');
    const data = Array.from({ length: 180 }, (_, day) =>
      point(new Date(start.getTime() + day * 86_400_000).toISOString().slice(0, 10), {
        left_attention: 1,
      }),
    );
    wrapper = mount(InstitutionStatusTrendChart, { props: { data } });

    const bars = wrapper.findAll('rect[data-direction="1"]');
    expect(bars).toHaveLength(90);
    expect(new Set(bars.map((bar) => bar.attributes('data-count')))).toEqual(new Set(['2']));
    expect(new Set(bars.map((bar) => bar.attributes('width')))).toEqual(new Set(['4']));
  });

  it('keeps the last bar apart when its group of days is cut short', () => {
    const start = new Date('2026-01-01T12:00:00Z');
    const data = Array.from({ length: 181 }, (_, day) =>
      point(new Date(start.getTime() + day * 86_400_000).toISOString().slice(0, 10), {
        left_attention: 1,
      }),
    );
    wrapper = mount(InstitutionStatusTrendChart, { props: { data } });

    const edges = wrapper
      .findAll('rect[data-direction="1"]')
      .map((bar) => Number(bar.attributes('x')));
    expect(edges.every((x, index) => index === 0 || x - edges[index - 1]! > 4)).toBe(true);
  });
});
