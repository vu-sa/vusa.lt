import { trans as $t } from 'laravel-vue-i18n';

import type { OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';

import { filledDuties } from './statisticsLayout';
import { voteRate, votesTotal, type VoteCounts } from './statisticsViews';
import type { StatisticsComparison, StatisticsTotals } from './types';

function changeOf(now: number | null, before: number | null | undefined, unit: '%' | 'points' = 'points'): OverviewNumberItem['change'] {
  if (now === null || before === null || before === undefined || (unit === '%' && before === 0)) {
    return undefined;
  }

  return { by: Math.round(unit === '%' ? ((now - before) / before) * 100 : now - before), unit };
}

/** The counts behind the rates, for the hint beside them. */
export function statisticsCounts(totals: StatisticsTotals, votes: VoteCounts): Array<{ key: string; label: string; value: string }> {
  const filled = filledDuties(totals.duties_total, totals.duties_vacant);

  return [
    { key: 'institutions', value: `${totals.met} / ${totals.institutions_total}` },
    { key: 'aligned', value: `${votes.good} / ${votesTotal(votes)}` },
    { key: 'coverage', value: `${filled} / ${totals.duties_total}` },
  ].map(count => ({ ...count, label: $t(`visak.statistics.numbers.${count.key}`) }));
}

/** The selected units' headline figures, each beside the same day of the last term. */
export function statisticsNumbers(totals: StatisticsTotals, { rates, previous }: StatisticsComparison, votes: VoteCounts, links: { meetings: string; institutions: string; duties: string }): OverviewNumberItem[] {
  const aligned = voteRate(votes);
  const allVotes = votesTotal(votes);
  const percent = (rate: number | null) => (rate === null ? '–' : `${Math.round(rate)}%`);

  return [
    {
      key: 'meetings',
      label: $t('visak.statistics.numbers.meetings'),
      value: totals.meetings_count,
      change: changeOf(totals.meetings_count, previous?.meetings_count, '%'),
      href: links.meetings,
    },
    {
      key: 'institutions',
      label: $t('visak.statistics.numbers.institutions'),
      value: percent(rates.met),
      change: changeOf(rates.met, previous?.rates.met),
      href: links.institutions,
    },
    {
      key: 'aligned',
      label: $t('visak.statistics.numbers.aligned'),
      value: aligned === null && allVotes > 0 ? `${votes.good} / ${allVotes}` : percent(aligned),
      change: changeOf(aligned, previous?.rates.aligned),
      href: links.meetings,
    },
    {
      key: 'coverage',
      label: $t('visak.statistics.numbers.coverage'),
      value: percent(rates.filled),
      change: changeOf(rates.filled, previous?.rates.filled),
      href: links.duties,
    },
  ];
}
