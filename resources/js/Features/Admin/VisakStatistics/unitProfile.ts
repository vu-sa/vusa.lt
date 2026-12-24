import { CircleCheck, Puzzle, UserRoundCheck, UsersRound } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import type { Rate } from '@/Components/Statistics/charts/RateProfile.vue';

import { MIN_VOTES, votesTotal, type VoteCounts } from './statisticsViews';
import type { StatisticsComparison } from './types';

const icons = { met: UsersRound, aligned: CircleCheck, filled: Puzzle, active: UserRoundCheck };

/** One unit's rates beside the average of all and its own last term. */
export function unitProfile({ rates, averages, previous }: StatisticsComparison, votes: VoteCounts): Rate[] {
  const total = votesTotal(votes);

  return (['met', 'aligned', 'filled', 'active'] as const).map((key) => {
    const few = key === 'aligned' && total > 0 && total < MIN_VOTES;

    return {
      key,
      label: $t(`visak.statistics.panels.profile.${key}`),
      hint: $t(`visak.statistics.panels.profile.${key}_hint`),
      icon: icons[key],
      value: few ? null : rates[key],
      // Login history isn't kept, so there is no past value to show.
      before: key === 'active' ? null : previous?.rates[key] ?? null,
      average: averages.rates[key],
      note: few ? $t('visak.statistics.panels.profile.few_votes', { good: String(votes.good), total: String(total) }) : undefined,
    };
  });
}
