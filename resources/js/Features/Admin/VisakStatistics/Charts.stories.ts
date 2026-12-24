import type { Component } from 'vue';

import preview from '#storybook/preview';
import { allUnitIds, oneUnitId, statisticsFor, statusHistoryFor } from '@/mocks/statisticsFixtures';
import { sheetForm } from '@/mocks/formStory';

import InstitutionCoveragePanels from './InstitutionCoveragePanels.vue';
import InstitutionStatusTrendChart from './InstitutionStatusTrendChart.vue';
import MeetingFormatsPanel from './MeetingFormatsPanel.vue';
import MeetingOutcomesPanel from './MeetingOutcomesPanel.vue';
import MeetingQualityPanel from './MeetingQualityPanel.vue';
import MeetingsByTypePanel from './MeetingsByTypePanel.vue';
import RepresentativeActivityPanel from './RepresentativeActivityPanel.vue';
import RepresentativeSeatsPanel from './RepresentativeSeatsPanel.vue';
import SegmentedBarChart from './SegmentedBarChart.vue';

const selections = { 'All units': allUnitIds, 'Three units': [5, 6, 12], 'One unit': [oneUnitId] };
type Units = keyof typeof selections;

/** Every ViSAK statistics chart in its panel. Switch `units` to see it for all units, three or one. */
const meta = preview.type<{ args: { units: Units } }>().meta({
  ...sheetForm(),
  title: 'Admin/Statistics/Charts',
  globals: { surface: 'admin' },
  args: { units: 'All units' },
  argTypes: { units: { control: 'inline-radio', options: Object.keys(selections) } },
});

export default meta;

const panel = (component: Component, group: 'overview' | 'coverage' | 'meetings') => ({
  render: (args: { units: Units }) => ({
    components: { ChartPanel: component },
    setup: () => ({ args, statistics: (units: Units) => statisticsFor(selections[units])[group] }),
    template: '<div class="max-w-5xl p-6"><ChartPanel :key="args.units" :statistics="statistics(args.units)" /></div>',
  }),
});

export const Coverage = meta.story(panel(InstitutionCoveragePanels, 'coverage'));
export const CoverageOneUnit = Coverage.extend({ args: { units: 'One unit' } });
export const MeetingsByType = meta.story(panel(MeetingsByTypePanel, 'meetings'));
export const Formats = meta.story(panel(MeetingFormatsPanel, 'meetings'));
export const Outcomes = meta.story(panel(MeetingOutcomesPanel, 'meetings'));
export const OutcomesOneUnit = Outcomes.extend({ args: { units: 'One unit' } });
export const Quality = meta.story(panel(MeetingQualityPanel, 'meetings'));
export const QualityOneUnit = Quality.extend({ args: { units: 'One unit' } });
export const Seats = meta.story(panel(RepresentativeSeatsPanel, 'overview'));
export const Activity = meta.story(panel(RepresentativeActivityPanel, 'overview'));

export const StatusTrend = meta.story({
  render: args => ({
    components: { InstitutionStatusTrendChart },
    setup: () => ({ args, points: (units: Units) => statusHistoryFor(selections[units]).points }),
    template: '<div class="max-w-5xl p-6"><InstitutionStatusTrendChart :key="args.units" :data="points(args.units)" :days="90" hide-range-controls /></div>',
  }),
});

/** Names longer than their column, a row of zeros and one dominant row. */
export const LongNamesAndZeros = meta.story({
  render: () => ({
    components: { SegmentedBarChart },
    setup: () => ({
      series: [{ key: 'a', label: 'Užpildyti', tone: 'success' }, { key: 'b', label: 'Neužbaigti', tone: 'attention' }],
      rows: [
        { key: '1', label: 'Matematikos ir informatikos mokymo studijų programos komitetas', values: { a: 140, b: 12 } },
        { key: '2', label: 'Taryba', values: { a: 0, b: 0 } },
        { key: '3', label: 'Dekanatas', values: { a: 1, b: 1 } },
      ],
    }),
    template: '<div class="max-w-2xl p-6"><SegmentedBarChart :rows :series label="Posėdžiai" /></div>',
  }),
});
