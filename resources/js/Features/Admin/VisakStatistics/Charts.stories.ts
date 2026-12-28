import type { Component } from 'vue';

import preview from '#storybook/preview';
import { sheetForm } from '@/mocks/formStory';
import {
  allUnitIds,
  comparisonFor,
  oneUnitId,
  recordsFor,
  statisticsFor,
  statisticsRoutes,
} from '@/mocks/statisticsFixtures';

import InstitutionCoveragePanels from './InstitutionCoveragePanels.vue';
import InstitutionStatusTrendPanel from './InstitutionStatusTrendPanel.vue';
import MeetingRhythmPanel from './MeetingRhythmPanel.vue';
import SeatsPanel from './SeatsPanel.vue';
import { statisticsRows, voteCounts } from './statisticsViews';
import UnitProfilePanel from './UnitProfilePanel.vue';
import VotesPanel from './VotesPanel.vue';

const selections = { 'All units': allUnitIds, 'Three units': [5, 6, 12], 'One unit': [oneUnitId] };
type Units = keyof typeof selections;

/** Every ViSAK statistics chart in its panel. Switch `units` to see it for all units, three or one. */
const meta = preview.type<{ args: { units: Units } }>().meta({
  ...sheetForm(),
  title: 'Admin UI/Charts/Charts',
  component: UnitProfilePanel as Component,
  subcomponents: {
    VotesPanel,
    MeetingRhythmPanel,
    SeatsPanel,
    InstitutionCoveragePanels,
    InstitutionStatusTrendPanel,
  },
  globals: { surface: 'admin' },
  args: { units: 'All units' },
  argTypes: { units: { control: 'inline-radio', options: Object.keys(selections) } },
});

export default meta;

/** Each panel with what the page gives it for the picked units. */
const panel = (component: Component, propsOf: (units: number[]) => Record<string, unknown>) => ({
  render: (args: { units: Units }) => ({
    components: { StatisticsChart: component },
    setup: () => ({ args, propsFor: (units: Units) => propsOf(selections[units]) }),
    template:
      '<div class="max-w-5xl p-6"><StatisticsChart :key="args.units" v-bind="propsFor(args.units)" /></div>',
  }),
});

function shared(units: number[]) {
  const { coverage, meetings: statistics } = statisticsFor(units);
  const { period, meetings: records } = recordsFor(units);

  return {
    rows: statisticsRows(coverage, records),
    records,
    types: coverage.types,
    single: units.length === 1,
    period,
    statistics,
  };
}

export const Profile = meta.story({
  ...panel(UnitProfilePanel, (units) => ({
    comparison: comparisonFor(units),
    votes: voteCounts(recordsFor(units).meetings),
  })),
  args: { units: 'One unit' },
});

export const Votes = meta.story(
  panel(VotesPanel, (units) => {
    const { rows, records, single, period } = shared(units);
    const { averages, previous } = comparisonFor(units);

    return {
      rows,
      records,
      single,
      period: period.label,
      average: averages.rates.aligned,
      previous,
      fillHref: '#',
    };
  }),
);
export const VotesOneUnit = Votes.extend({ args: { units: 'One unit' } });

export const Rhythm = meta.story(panel(MeetingRhythmPanel, shared));
export const RhythmOneUnit = Rhythm.extend({ args: { units: 'One unit' } });

export const Seats = meta.story(
  panel(SeatsPanel, (units) => {
    const { rows, single } = shared(units);

    return { rows, single };
  }),
);
export const SeatsOneUnit = Seats.extend({ args: { units: 'One unit' } });

export const Coverage = meta.story(
  panel(InstitutionCoveragePanels, (units) => ({ statistics: statisticsFor(units).coverage })),
);
export const CoverageOneUnit = Coverage.extend({ args: { units: 'One unit' } });

export const StatusTrend = meta.story({
  ...panel(InstitutionStatusTrendPanel, (units) => {
    const { from, to } = recordsFor(units).period;

    return {
      tenantIds: units.map(String),
      typeIds: [],
      from,
      to,
      canScopeStatusHistoryByType: true,
    };
  }),
  parameters: { apiRoutes: statisticsRoutes() },
});
