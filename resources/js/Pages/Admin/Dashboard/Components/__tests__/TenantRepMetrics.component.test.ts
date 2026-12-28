import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RateProfile from '@/Components/Statistics/charts/RateProfile.vue';

import type { TenantRepMetrics as TenantRepMetricsData } from '../../types';
import TenantRepMetrics from '../TenantRepMetrics.vue';

const data: TenantRepMetricsData = {
  currentPeriod: {
    cadenceId: 'current',
    label: '2026–2027',
    from: '2026-07-01',
    until: '2026-10-20',
  },
  baselinePeriod: {
    cadenceId: 'previous',
    label: '2025–2026',
    from: '2025-07-01',
    until: '2026-06-30',
  },
  metrics: [
    {
      key: 'recorded_within_week',
      now: 96,
      part: 24,
      whole: 25,
      baseline: 91.9,
      baselinePart: 23,
      baselineWhole: 25,
    },
    {
      key: 'task_completion',
      now: 60,
      part: 6,
      whole: 10,
      baseline: 67.2,
      baselinePart: 67,
      baselineWhole: 100,
    },
    {
      key: 'agenda_completion',
      now: null,
      part: 0,
      whole: 0,
      baseline: 27,
      baselinePart: 27,
      baselineWhole: 100,
    },
  ],
};

describe('TenantRepMetrics', () => {
  const rates = (wrapper: ReturnType<typeof mount>) =>
    wrapper.getComponent(RateProfile).props('rates');

  it('puts each metric beside the comparison term with the counted figures', () => {
    const wrapper = mount(TenantRepMetrics, { props: { data, loading: false } });

    expect(
      rates(wrapper).map(({ key, value, before, average, counts }) => [
        key,
        value,
        before,
        average,
        counts,
      ]),
    ).toEqual([
      ['recorded_within_week', 96, 91.9, null, '24 / 25'],
      ['task_completion', 60, 67.2, null, '6 / 10'],
      ['agenda_completion', null, 27, null, undefined],
    ]);
    expect(wrapper.get('details').attributes('open')).toBeUndefined();
    expect(wrapper.get('[data-slot=tenant-rep-metrics-periods]').text()).toContain('2025–2026');
    expect(wrapper.text()).not.toContain('charts.unit_average');
  });

  it('shows a skeleton while loading and a message when nothing arrived', async () => {
    const wrapper = mount(TenantRepMetrics, { props: { data: null, loading: true } });
    expect(wrapper.find('[data-slot="tenant-rep-metrics-loading"]').exists()).toBe(true);

    await wrapper.setProps({ loading: false });

    expect(wrapper.text()).toContain('visak.tenant_overview.rep_metrics_empty');
  });

  it('shows the 14-day change against the same cadence on the reference day, and none without one', () => {
    const withTrend: TenantRepMetricsData = {
      ...data,
      trendSince: '2026-10-06',
      metrics: [
        { ...data.metrics[0], now: 96, previous: 90 },
        { ...data.metrics[1], now: 60, previous: 66.5 },
        { ...data.metrics[2], now: 40, previous: 39.8 },
      ],
    };
    const wrapper = mount(TenantRepMetrics, { props: { data: withTrend, loading: false } });

    expect(rates(wrapper).map((rate) => rate.change?.by)).toEqual([6, -6.5, undefined]);

    const young = mount(TenantRepMetrics, {
      props: { data: { ...withTrend, trendSince: null }, loading: false },
    });
    expect(rates(young)[0]?.change).toBeNull();
  });
});
