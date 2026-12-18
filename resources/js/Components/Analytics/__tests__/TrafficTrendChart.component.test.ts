import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { nextTick } from 'vue';

import type { AnalyticsSeriesPoint } from '@/Types/api.d';

import TrafficTrendChart from '../TrafficTrendChart.vue';

const series: AnalyticsSeriesPoint[] = [
  { date: '2026-12-01 00:00:00', pageviews: 30, visitors: 10 },
  { date: '2026-12-02 00:00:00', pageviews: 90, visitors: 35 },
  { date: '2026-12-03 00:00:00', pageviews: 60, visitors: 20 },
];

const drawnPaths = (wrapper: ReturnType<typeof mount>) => wrapper.find('[data-testid="traffic-trend-svg"]').findAll('path[d]').length;

describe('TrafficTrendChart', () => {
  it('draws when the data arrives after the chart mounted', async () => {
    // The old Svetainė plot drew from a watcher before its container existed and stayed empty.
    const wrapper = mount(TrafficTrendChart, { props: { series: [], summary: '' } });

    expect(drawnPaths(wrapper)).toBe(0);

    await wrapper.setProps({ series, summary: 'Summary' });
    await nextTick();

    // Views area + views line + visitors line.
    expect(drawnPaths(wrapper)).toBeGreaterThanOrEqual(3);
  });

  it('carries its message in words for screen readers', () => {
    const wrapper = mount(TrafficTrendChart, { props: { series, summary: '180 views' } });

    expect(wrapper.find('[data-testid="chart-summary"]').text()).toBe('180 views');
  });

  it('shows the hovered or tapped day in a tooltip', async () => {
    const wrapper = mount(TrafficTrendChart, { props: { series, summary: '' }, attachTo: document.body });

    wrapper.find('[data-testid="traffic-trend-svg"] rect').element.dispatchEvent(new PointerEvent('pointerdown', { clientX: 300, clientY: 50 }));
    await nextTick();

    const tooltip = document.body.querySelector('[data-slot="statistics-tooltip"]');
    expect(tooltip?.textContent).toContain('analytics.pageviews');

    wrapper.unmount();
  });

  it('leaves out axes, legend and visitors in the compact sparkline', () => {
    const wrapper = mount(TrafficTrendChart, { props: { series, summary: '', compact: true } });

    expect(wrapper.find('[data-slot="chart-legend"]').exists()).toBe(false);
    expect(wrapper.findAll('.tick').length).toBe(0);
    expect(drawnPaths(wrapper)).toBe(2);
  });
});
