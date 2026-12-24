import { trans as $t } from 'laravel-vue-i18n';

import type { OverviewNumberChange, OverviewNumberItem } from '@/Components/Overview/OverviewNumbers.vue';

import { filledDuties } from './statisticsLayout';
import { voteRate, votesTotal, type VoteCounts } from './statisticsViews';
import type { StatisticsComparison, StatisticsTotals } from './types';

function changeOf(now: number | null, before: number | null | undefined, unit: 'percent' | 'points'): OverviewNumberChange | undefined {
  if (now === null || before === null || before === undefined || (unit === 'percent' && before === 0)) {
    return undefined;
  }
  const change = unit === 'percent' ? Math.round(((now - before) / before) * 100) : Math.round(now - before);
  if (change === 0) {
    return { direction: 'flat', text: $t('charts.unchanged') };
  }
  const direction = change > 0 ? 'up' : 'down';

  return { direction, text: $t(`visak.statistics.numbers.${unit}_${direction}`, { count: String(Math.abs(change)) }) };
}

/** The selected units' headline figures, each beside the same day of the last term. */
export function statisticsNumbers(totals: StatisticsTotals, { rates, previous }: StatisticsComparison, votes: VoteCounts, links: { meetings: string; institutions: string; duties: string }): OverviewNumberItem[] {
  const aligned = voteRate(votes);
  const allVotes = votesTotal(votes);
  const ofTotal = (count: number, total: number) => $t('visak.statistics.numbers.of_total', { count: String(count), total: String(total) });
  const percent = (rate: number | null) => (rate === null ? '–' : `${Math.round(rate)}%`);

  return [
    {
      key: 'meetings',
      label: $t('visak.statistics.numbers.meetings'),
      value: totals.meetings_count,
      change: changeOf(totals.meetings_count, previous?.meetings_count, 'percent'),
      href: links.meetings,
    },
    {
      key: 'institutions',
      label: $t('visak.statistics.numbers.institutions_met'),
      detail: ofTotal(totals.met, totals.institutions_total),
      value: percent(rates.met),
      change: changeOf(rates.met, previous?.rates.met, 'points'),
      href: links.institutions,
    },
    {
      key: 'aligned',
      label: $t('visak.statistics.numbers.aligned'),
      detail: aligned === null ? undefined : ofTotal(votes.good, allVotes),
      value: aligned === null && allVotes > 0 ? `${votes.good} / ${allVotes}` : percent(aligned),
      change: changeOf(aligned, previous?.rates.aligned, 'points'),
      href: links.meetings,
    },
    {
      key: 'coverage',
      label: $t('visak.statistics.numbers.filled'),
      detail: ofTotal(filledDuties(totals.duties_total, totals.duties_vacant), totals.duties_total),
      value: percent(rates.filled),
      change: changeOf(rates.filled, previous?.rates.filled, 'points'),
      href: links.duties,
    },
  ];
}
