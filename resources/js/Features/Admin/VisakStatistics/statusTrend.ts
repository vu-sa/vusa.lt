import type { InstitutionStatusHistoryPoint } from './types';

export interface StatusTrendSummary {
  direction: 'down' | 'up' | 'flat';
  from: number;
  to: number;
}

/** First vs last day of overdue institutions; null when there is no history to compare. */
export function summarizeStatusTrend(
  points: readonly InstitutionStatusHistoryPoint[],
): StatusTrendSummary | null {
  const first = points[0];
  const last = points.at(-1);
  if (!first || !last) {
    return null;
  }

  const from = first.overdue;
  const to = last.overdue;

  return { direction: to < from ? 'down' : to > from ? 'up' : 'flat', from, to };
}
