import type { PlotTone } from '@/Components/Statistics/charts/plotTones';
import type { AnalyticsSources, AnalyticsTotals } from '@/Types/api.d';

export type TrafficChannelGroup = 'direct' | 'social' | 'search' | 'referral' | 'email' | 'other';

export interface TrafficChannelShare {
  group: TrafficChannelGroup;
  visitors: number;
  /** 0..100, rounded for display. */
  share: number;
  tone: PlotTone;
}

/** Fixed order so a source reads the same on every site and every record. */
const GROUP_ORDER: TrafficChannelGroup[] = [
  'social',
  'search',
  'direct',
  'referral',
  'email',
  'other',
];

const GROUP_TONES: Record<TrafficChannelGroup, PlotTone> = {
  social: 'a',
  search: 'b',
  direct: 'c',
  referral: 'd',
  // Both are slivers in practice, and every tile carries its name.
  email: 'e',
  other: 'e',
};

/**
 * Umami's channel names (organicSocial, paidSearch, llm, …) grouped into what a
 * communications coordinator acts on: posting on social, search titles, links from partners.
 */
export function channelGroup(channel: string): TrafficChannelGroup {
  if (channel === 'direct') {
    return 'direct';
  }

  if (channel.endsWith('Social')) {
    return 'social';
  }

  if (channel.endsWith('Search')) {
    return 'search';
  }

  if (channel === 'referral') {
    return 'referral';
  }

  if (channel === 'email') {
    return 'email';
  }

  return 'other';
}

export function groupChannels(channels: AnalyticsSources['channels']): TrafficChannelShare[] {
  const totals = new Map<TrafficChannelGroup, number>();

  for (const { channel, visitors } of channels) {
    const group = channelGroup(channel);
    totals.set(group, (totals.get(group) ?? 0) + visitors);
  }

  const all = [...totals.values()].reduce((sum, value) => sum + value, 0);

  if (all === 0) {
    return [];
  }

  return GROUP_ORDER.filter((group) => (totals.get(group) ?? 0) > 0).map((group) => ({
    group,
    visitors: totals.get(group) ?? 0,
    share: Math.round(((totals.get(group) ?? 0) / all) * 100),
    tone: GROUP_TONES[group],
  }));
}

/** The largest group, for the sentence that carries the bar's message. */
export function leadingChannel(shares: TrafficChannelShare[]): TrafficChannelShare | null {
  return shares.reduce<TrafficChannelShare | null>(
    (best, share) => (best === null || share.visitors > best.visitors ? share : best),
    null,
  );
}

/** Seconds per visit, or null when there were no visits to average over. */
export function averageVisitSeconds(totals: AnalyticsTotals): number | null {
  return totals.visits > 0 ? Math.round(totals.totaltime / totals.visits) : null;
}

/** Share of visits that ended on their first page, 0..100. */
export function oneTimeVisitShare(totals: AnalyticsTotals): number | null {
  return totals.visits > 0 ? Math.round((totals.bounces / totals.visits) * 100) : null;
}

/** "1 min 05 s" / "42 s": short enough for an overview number. */
export function formatDuration(seconds: number): string {
  if (seconds < 60) {
    return `${seconds} s`;
  }

  const minutes = Math.floor(seconds / 60);
  const rest = seconds % 60;

  return `${minutes} min ${String(rest).padStart(2, '0')} s`;
}
