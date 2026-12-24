import type { AdminSearchConfig } from '@/Search/core/types';
import type { ContentAnalyticsData } from '@/Types/api.d';

import type { ApiRoutes } from './emptyApi';

const dailyViews = [64, 118, 87, 52, 41, 36, 29, 33, 58, 47, 31, 26, 22, 19];
const sum = (values: number[]) => values.reduce((total, value) => total + value, 0);

export const contentAnalytics: ContentAnalyticsData = {
  available: true,
  paths: ['/lt/kalendorius/2026/pirmakursiu-stovykla'],
  totals: { pageviews: sum(dailyViews), visitors: 412, visits: 498, bounces: 173, totaltime: 21400 },
  firstWeek: sum(dailyViews.slice(0, 7)),
  series: dailyViews.map((pageviews, day) => ({
    date: `2026-09-${String(day + 2).padStart(2, '0')} 00:00:00`,
    pageviews,
    visitors: Math.round(pageviews * 0.62),
  })),
  sources: {
    channels: [{ channel: 'organicSocial', visitors: 196 }, { channel: 'direct', visitors: 124 }, { channel: 'organicSearch', visitors: 92 }],
    referrers: [],
  },
  since: '2026-09-02',
  dataSince: '2026-07-26',
  partial: false,
};

/** The statistics card of a saved news item, page or event. */
export const analyticsRoutes: ApiRoutes = { 'analytics.content': { data: contentAnalytics } };

/** A working admin search over `documents`: it matches the typed text against each title and institution. */
export function searchRoutes(collection: string, documents: Array<Record<string, unknown>>): ApiRoutes {
  const config: AdminSearchConfig = {
    collections: { [collection]: { key: 'story', name: collection, hasAccess: true, tenantIds: [], institutionIds: [] } } as unknown as AdminSearchConfig['collections'],
    headerKey: 'story',
    nodes: [{ host: 'localhost', port: 8108, protocol: 'http' }] as AdminSearchConfig['nodes'],
    expiresAt: Number.MAX_SAFE_INTEGER,
    isSuperAdmin: true,
  };

  return {
    'admin.search.config': { data: config },
    'multi_search': ({ searches }: { searches: Array<{ q: string }> }) => ({
      results: searches.map(({ q }) => {
        const hits = documents.filter(document => q === '*'
          || `${document.title} ${document.institution_name_lt}`.toLocaleLowerCase('lt').includes(q.toLocaleLowerCase('lt')));

        return { hits: hits.map(document => ({ document })), found: hits.length, page: 1, facet_counts: [] };
      }),
    }),
  };
}

const meeting = (id: string, institution: string, date: string, title = 'Posėdis', extra: Record<string, unknown> = {}) => ({
  id,
  title,
  start_time: Date.parse(`${date.replace(' ', 'T')}:00+03:00`) / 1000,
  start_time_formatted: date,
  type: 'in-person',
  institution_ids: [`institution-${id}`],
  institution_names: [institution],
  institution_name_lt: institution,
  tenant_shortname: 'VU SA',
  tenant_shortnames: ['VU SA'],
  governance_scope: 'vusa',
  ...extra,
});

export const meetingRoutes: ApiRoutes = {
  ...searchRoutes('meetings', [
    meeting('meeting-1', 'VU SA parlamentas', '2026-10-14 19:00'),
    meeting('meeting-2', 'VU SA taryba', '2026-10-07 17:30', 'Posėdis', { type: 'remote' }),
    meeting('meeting-3', 'VU SA prezidiumas', '2026-09-30 18:00'),
    meeting('meeting-4', 'VU SA konferencija', '2026-09-26 10:00', 'Konferencija'),
    meeting('meeting-5', 'VU SA revizijos komisija', '2026-09-16 16:00'),
  ]),
  'meetings.preview': {
    data: {
      agenda_items: [
        { id: 'item-1', title: 'Dėl posėdžio darbotvarkės tvirtinimo', decision: null, type: 'informational' },
        { id: 'item-2', title: 'Dėl VU SA biudžeto tvirtinimo', decision: null, type: 'voting' },
        { id: 'item-3', title: 'Dėl atstovų delegavimo į Senato komisijas', decision: null, type: 'voting' },
      ],
      representatives: [],
    },
  },
};
