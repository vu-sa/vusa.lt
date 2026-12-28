import { mount } from '@vue/test-utils';
import { describe, expect, it, vi, beforeEach } from 'vite-plus/test';
import { ref } from 'vue';

import ViewsLine from '@/Components/Statistics/charts/ViewsLine.vue';
import { commonStubs } from '@/tests/stubs';
import type { ContentAnalyticsData } from '@/Types/api.d';

import ContentAnalyticsCard from '../ContentAnalyticsCard.vue';

const mockController = {
  data: ref<ContentAnalyticsData | null>(null),
  isFetching: ref(false),
  error: ref<string | null>(null),
  isFinished: ref(true),
  isSuccess: ref(true),
  execute: vi.fn(),
  abort: vi.fn(),
};

vi.mock('@/Composables/useApi', () => ({
  useApi: vi.fn(() => mockController),
  useApiMutation: vi.fn(),
}));

const withViews: ContentAnalyticsData = {
  available: true,
  paths: ['/lt/naujiena/testine'],
  totals: { pageviews: 340, visitors: 210, visits: 260, bounces: 100, totaltime: 9000 },
  series: [
    { date: '2026-08-01 00:00:00', pageviews: 150, visitors: 90 },
    { date: '2026-08-02 00:00:00', pageviews: 190, visitors: 120 },
  ],
  sources: {
    channels: [
      { channel: 'organicSocial', visitors: 150 },
      { channel: 'direct', visitors: 60 },
    ],
    referrers: [],
  },
  since: '2026-08-01',
  dataSince: '2026-07-26',
  partial: false,
};

const mountCard = (props: Record<string, unknown> = {}) =>
  mount(ContentAnalyticsCard, {
    props: { type: 'news', id: 1, ...props },
    global: { stubs: commonStubs },
  });

describe('ContentAnalyticsCard', () => {
  beforeEach(() => {
    mockController.data.value = null;
    mockController.isFetching.value = false;
  });

  it('says one number, draws its line and names the leading source', () => {
    mockController.data.value = withViews;

    const wrapper = mountCard();

    expect(wrapper.findAll('[data-figure]')).toHaveLength(1);
    expect(wrapper.get('[data-figure="pageviews"]').text()).toContain('340');
    expect(wrapper.getComponent(ViewsLine).props('series')).toHaveLength(2);
    expect(wrapper.get('[data-testid="sources-summary"]').text()).toContain(
      'analytics.sources.leading',
    );
  });

  it('leaves out the line and the source when nobody has looked yet', () => {
    mockController.data.value = {
      ...withViews,
      totals: { pageviews: 0, visitors: 0, visits: 0, bounces: 0, totaltime: 0 },
      sources: { channels: [], referrers: [] },
    };

    const wrapper = mountCard();

    expect(wrapper.get('[data-figure="pageviews"]').text()).toContain('0');
    expect(wrapper.findComponent(ViewsLine).exists()).toBe(false);
    expect(wrapper.find('[data-testid="sources-summary"]').exists()).toBe(false);
  });

  it('warns when the content predates the start of tracking', () => {
    mockController.data.value = { ...withViews, partial: true };

    const wrapper = mountCard();

    expect(wrapper.text()).toContain('analytics.partial_tooltip');
  });

  it('does not warn for content published after tracking began', () => {
    mockController.data.value = withViews;

    expect(mountCard().text()).not.toContain('analytics.partial_tooltip');
  });

  it('shows a skeleton while loading', () => {
    mockController.isFetching.value = true;

    const wrapper = mountCard();

    expect(wrapper.findAll('[data-slot="skeleton"], .animate-pulse').length).toBeGreaterThan(0);
  });

  it('degrades quietly when umami is unreachable', () => {
    mockController.data.value = { ...withViews, available: false, totals: null, series: [] };

    expect(mountCard().text()).toContain('analytics.unavailable_title');
  });
});
