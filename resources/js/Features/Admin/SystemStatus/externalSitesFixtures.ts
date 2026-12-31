import type { ExternalSite, ExternalSitesOverview } from './ExternalSites.vue';

const dashboard = 'https://dashboard.uptimerobot.com/monitors';
const site = (id: number, name: string, address: string, rest: Partial<ExternalSite> = {}) => ({
  id,
  name,
  address,
  href: `${dashboard}/${id}`,
  status: 'up' as const,
  last_outage: null,
  uptime: 100,
  ...rest,
});

export const sitesUp: ExternalSitesOverview = {
  state: 'ok',
  checked_at: '2026-12-27T10:00:00Z',
  dashboard_url: dashboard,
  monitors: [
    site(1, 'vusa.lt', 'https://www.vusa.lt/up', {
      uptime: 99.98,
      last_outage: { started_at: '2026-12-20T03:10:00Z', seconds: 540 },
    }),
    site(2, 'Apklausos', 'https://apklausa.vusa.lt'),
    site(3, 'Analitika', 'https://analytics.vusa.lt', {
      uptime: 97.4,
      last_outage: { started_at: '2026-11-13T08:00:00Z', seconds: 19800 },
    }),
    site(4, 'Konferencijos', 'https://konf.vusa.lt', { uptime: null }),
  ],
};

export const siteDown: ExternalSitesOverview = {
  ...sitesUp,
  monitors: sitesUp.monitors.map((monitor) =>
    monitor.id === 2
      ? {
          ...monitor,
          status: 'down',
          uptime: 99.1,
          last_outage: { started_at: '2026-12-27T09:40:00Z', seconds: null },
        }
      : monitor.id === 4
        ? { ...monitor, status: 'paused' }
        : monitor,
  ),
};

export const unavailableSites: ExternalSitesOverview = {
  ...sitesUp,
  state: 'unavailable',
  monitors: sitesUp.monitors.map((monitor) => ({ ...monitor, status: 'unknown' })),
};
