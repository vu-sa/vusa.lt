import { ChartColumn } from '@lucide/vue';
import { ref } from 'vue';

import preview from '#storybook/preview';
import StatisticsFilterBar from '@/Features/Admin/VisakStatistics/StatisticsFilterBar.vue';
import { cadenceOptions, statisticsTypes, tenantOptions } from '@/mocks/statisticsFixtures';

import ChartLegend from './ChartLegend.vue';
import StatisticsModeSwitch from './StatisticsModeSwitch.vue';
import StatisticsPanel from './StatisticsPanel.vue';
import StatisticsTooltip from './StatisticsTooltip.vue';

const legend = [
  { key: 'met', label: 'Posėdžių buvo', tone: 'success' as const },
  { key: 'none', label: 'Posėdžių nebuvo', tone: 'info' as const },
  { key: 'unknown', label: 'Nesupildyta', tone: 'attention' as const },
];

/** The frame every chart shares: panel, view switch, legend, tooltip and the filters above them. */
const meta = preview.meta({
  title: 'Admin/Statistics/Building blocks',
  component: StatisticsPanel,
  subcomponents: { ChartLegend, StatisticsModeSwitch, StatisticsTooltip, StatisticsFilterBar },
  globals: { surface: 'admin' },
  args: { title: 'Posėdžių formatas' },
});

export default meta;

export const Panel = meta.story({
  args: { icon: ChartColumn, badge: 'Dabar', headline: '71%', summary: '45 iš 63 posėdžių užfiksuoti laiku.', footnote: 'Privatūs klausimai neįskaičiuojami.' },
  render: args => ({
    components: { StatisticsPanel, StatisticsModeSwitch, ChartLegend },
    setup() {
      const mode = ref('tenant');

      return { args, legend, mode };
    },
    template: `
      <div class="max-w-2xl p-6">
        <StatisticsPanel v-bind="args">
          <template #actions>
            <StatisticsModeSwitch
              label="Rodinys"
              :options="[{ id: 'tenant', label: 'Pagal padalinį', active: mode === 'tenant' }, { id: 'type', label: 'Pagal tipą', active: mode === 'type' }]"
              @toggle="id => mode = id"
            />
          </template>
          <ChartLegend :items="legend" />
          <div class="h-32 rounded-md border border-dashed border-border" />
        </StatisticsPanel>
      </div>`,
  }),
});

export const Collapsed = meta.story({
  args: { collapsible: true, startCollapsed: true, headline: '8 / 12', summary: '8 iš 12 posėdžiavo.' },
  render: args => ({ components: { StatisticsPanel }, setup: () => ({ args }), template: '<div class="max-w-2xl p-6"><StatisticsPanel v-bind="args">Turinys</StatisticsPanel></div>' }),
});

export const Tooltip = meta.story({
  render: () => ({
    components: { StatisticsTooltip },
    setup: () => ({ entries: legend.map((item, index) => ({ ...item, value: 12 - index * 4 })) }),
    template: '<div class="h-56"><StatisticsTooltip visible :x="24" :y="24" title="MIF" subtitle="24 institucijos" :entries note="Spustelėk, kad atidarytum" /></div>',
  }),
});

export const Filters = meta.story({
  render: () => ({
    components: { StatisticsFilterBar },
    setup: () => ({ cadenceOptions, tenantOptions, statisticsTypes }),
    template: `
      <div class="max-w-4xl p-6">
        <StatisticsFilterBar :cadences="cadenceOptions" cadence-id="cadence-2026" part="whole" :tenants="tenantOptions" :filtered-tenant-ids="[5, 12]" :types="statisticsTypes" :filtered-type-ids="[]" can-clear />
      </div>`,
  }),
});
