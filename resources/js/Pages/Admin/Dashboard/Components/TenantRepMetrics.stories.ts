import preview from '#storybook/preview';
import { repMetrics } from '@/mocks/statisticsFixtures';

import TenantRepMetrics from './TenantRepMetrics.vue';

/** ViSAK → Padaliniai: representation metrics of this term beside the last one. */
const meta = preview.meta({
  title: 'Admin/Statistics/Representation metrics',
  component: TenantRepMetrics,
  globals: { surface: 'admin' },
  args: { data: repMetrics, loading: false },
  decorators: [() => ({ template: '<div class="max-w-xl p-6"><story /></div>' })],
});

export default meta;

export const WithTrend = meta.story();

export const NoEarlierTerm = meta.story({
  args: {
    data: {
      ...repMetrics,
      baselinePeriod: null,
      trendSince: null,
      metrics: repMetrics.metrics.map((metric) => ({
        ...metric,
        baseline: null,
        baselinePart: 0,
        baselineWhole: 0,
        previous: null,
      })),
    },
  },
});

export const Empty = meta.story({ args: { data: null } });

export const Loading = meta.story({ args: { data: null, loading: true } });
