import { Scale } from '@lucide/vue';
import { computed, ref } from 'vue';

import preview from '#storybook/preview';
import StatisticsFilterBar from '@/Features/Admin/VisakStatistics/StatisticsFilterBar.vue';
import { cadenceOptions, statisticsTypes, tenantOptions } from '@/mocks/statisticsFixtures';

import ChartLegend from './ChartLegend.vue';
import type { MarkState } from './charts/plotTones';
import StateClusters from './charts/StateClusters.vue';
import StateKey from './charts/StateKey.vue';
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
  title: 'Admin UI/Charts/Building blocks',
  component: StatisticsPanel,
  subcomponents: { ChartLegend, StatisticsModeSwitch, StatisticsTooltip, StatisticsFilterBar },
  globals: { surface: 'admin' },
  args: { title: 'Balsavimai' },
});

export default meta;

/** One block per vote: aligned, mixed, against, not filled in. */
const votes = (label: string, counts: [number, number, number, number]) => ({
  key: label,
  label,
  figure: `${counts[0]} / ${counts[0] + counts[1] + counts[2]}`,
  marks: (['good', 'mid', 'bad', 'open'] as MarkState[]).flatMap((state, index) =>
    Array.from({ length: counts[index]! }, () => ({ state, title: label })),
  ),
});
const voteGroups = {
  tenant: [votes('MIF', [14, 2, 1, 3]), votes('FF', [9, 3, 2, 0]), votes('KnF', [12, 1, 1, 2])],
  type: [
    votes('Taryba', [16, 3, 3, 1]),
    votes('Dekanatas', [8, 1, 0, 2]),
    votes('SPK', [11, 2, 1, 2]),
  ],
};

export const Panel = meta.story({
  args: {
    icon: Scale,
    badge: 'Dabar',
    headline: '78%',
    summary: '35 iš 45 balsavimų sutapo su studentų pozicija.',
    footnote: 'Be privačių klausimų',
  },
  render: (args) => ({
    components: { StateClusters, StateKey, StatisticsModeSwitch, StatisticsPanel },
    setup() {
      const mode = ref<keyof typeof voteGroups>('tenant');
      const states = [
        { state: 'good', label: 'Sutapo' },
        { state: 'mid', label: 'Mišru' },
        { state: 'bad', label: 'Nesutapo' },
        { state: 'open', label: 'Neužpildyta' },
      ];

      return { args, groups: computed(() => voteGroups[mode.value]), mode, states };
    },
    template: `
      <div class="max-w-2xl p-6">
        <StatisticsPanel v-bind="args">
          <template #info>Neužpildyti balsavimai į procentą neįskaičiuojami.</template>
          <template #actions>
            <StatisticsModeSwitch
              label="Rodinys"
              :options="[{ id: 'tenant', label: 'Pagal padalinį', active: mode === 'tenant' }, { id: 'type', label: 'Pagal tipą', active: mode === 'type' }]"
              @toggle="id => mode = id"
            />
          </template>
          <StateKey :items="states" square />
          <StateClusters :groups square :size="18" label="Balsavimai" />
        </StatisticsPanel>
      </div>`,
  }),
});

export const Legend = meta.story({
  render: () => ({
    components: { ChartLegend },
    setup: () => ({ legend }),
    template: '<div class="p-6"><ChartLegend :items="legend" /></div>',
  }),
});

export const Collapsed = meta.story({
  args: { collapsible: true, startCollapsed: true, headline: '8 / 12', summary: 'Posėdžiavo' },
  render: (args) => ({
    components: { StatisticsPanel },
    setup: () => ({ args }),
    template:
      '<div class="max-w-2xl p-6"><StatisticsPanel v-bind="args">Turinys</StatisticsPanel></div>',
  }),
});

/** Placed against the window, so Docs gives it a frame of its own. */
export const Tooltip = meta.story({
  parameters: { docs: { story: { inline: false, height: '260px' } } },
  render: () => ({
    components: { StatisticsTooltip },
    setup: () => ({ entries: legend.map((item, index) => ({ ...item, value: 12 - index * 4 })) }),
    template:
      '<div class="h-56"><StatisticsTooltip visible :x="24" :y="24" title="MIF" subtitle="24 institucijos" :entries note="Spustelėk, kad atidarytum" /></div>',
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
