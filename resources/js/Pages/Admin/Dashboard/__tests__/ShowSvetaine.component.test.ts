import { mount } from '@vue/test-utils';
import { describe, expect, it, vi, beforeEach, afterEach } from 'vite-plus/test';
import { ref } from 'vue';

import ShareTiles from '@/Components/Statistics/charts/ShareTiles.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';
import type { AnalyticsOverviewData } from '@/Types/api.d';

import ShowSvetaine from '../ShowSvetaine.vue';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

const mockController = {
  data: ref<AnalyticsOverviewData | null>(null),
  isFetching: ref(false),
  error: ref<string | null>(null),
  isFinished: ref(true),
  isSuccess: ref(true),
  execute: vi.fn(),
  abort: vi.fn(),
};

vi.mock('@/Composables/useApi', () => ({
  useApi: vi.fn(() => mockController),
  useApiMutation: vi.fn(),
}));

beforeEach(() => {
  stubGlobal('route', (name?: string, params: Record<string, unknown> = {}) => {
    if (name === undefined) {
      return { current: () => false };
    }

    const query = Object.entries(params)
      .map(([key, value]) => `${key}=${encodeURIComponent(String(value))}`)
      .join('&');
    return `/mocked/${name}${query ? `?${query}` : ''}`;
  });
});

const providedTenant = {
  id: 1,
  shortname: 'VU SA MIF',
} as unknown as App.Entities.Tenant;

const availableOverview: AnalyticsOverviewData = {
  available: true,
  period: '30d',
  hostname: 'mif.vusa.lt',
  totals: { pageviews: 120, visitors: 45, visits: 60, bounces: 12, totaltime: 5400 },
  series: [
    { date: '2026-07-25 00:00:00', pageviews: 30, visitors: 10 },
    { date: '2026-07-26 00:00:00', pageviews: 90, visitors: 35 },
  ],
  topPages: [
    { path: '/lt', views: 80, kind: 'home', title: null, editUrl: null },
    {
      path: '/lt/naujiena/stovykla',
      views: 40,
      kind: 'news',
      title: 'Stovykla',
      editUrl: '/mano/news/7/edit',
    },
  ],
  sources: {
    channels: [
      { channel: 'organicSocial', visitors: 30 },
      { channel: 'direct', visitors: 15 },
    ],
    referrers: [{ domain: 'facebook.com', visitors: 28 }],
  },
};

const counts = { newsDrafts: 2, calendarDrafts: 0 };

const units = [
  { id: 1, shortname: 'VU SA MIF' },
  { id: 2, shortname: 'VU SA FF' },
] as unknown as App.Entities.Tenant[];

const mountPage = (
  overrides: Partial<{ counts: typeof counts; tenants: App.Entities.Tenant[] }> = {},
) =>
  mount(ShowSvetaine, {
    props: {
      tenants: units,
      providedTenant,
      counts,
      ...overrides,
    },
    global: { stubs: commonStubs },
  });

describe('ShowSvetaine traffic section', () => {
  beforeEach(() => {
    mockController.data.value = null;
    mockController.isFetching.value = false;
  });

  it('shows skeletons while the statistics are loading', () => {
    mockController.isFetching.value = true;

    const wrapper = mountPage();

    expect(wrapper.findAll('[data-slot="skeleton"], .animate-pulse').length).toBeGreaterThan(0);
  });

  it('renders a text summary of the chart and the top pages once data arrives', () => {
    mockController.data.value = availableOverview;

    const wrapper = mountPage();

    expect(wrapper.get('[data-testid="traffic-trend"]').text()).toContain(
      'svetaine.overview.traffic.summary',
    );
    expect(wrapper.get('[data-testid="traffic-trend"]').text()).toContain(
      'svetaine.overview.traffic.up',
    );
    expect(wrapper.text()).toContain('/lt');
    expect(wrapper.text()).toContain('80');
  });

  it('links a top page to its editor only when the server sent an edit url', async () => {
    mockController.data.value = availableOverview;
    const wrapper = mountPage();
    const list = wrapper
      .get('[data-testid="traffic-pages"]')
      .findAll('button')
      .find((button) => button.text() === 'analytics.views.list');
    await list?.trigger('click');

    const rows = wrapper.findAll('[data-slot="top-pages"] li');

    expect(rows[0]?.find('a').exists()).toBe(false);
    expect(rows[1]?.find('a').attributes('href')).toBe('/mano/news/7/edit');
    expect(rows[1]?.text()).toContain('Stovykla');
  });

  it('shows the derived visit figures and where visitors came from', () => {
    mockController.data.value = availableOverview;

    const wrapper = mountPage();

    // 5400 s over 60 visits; 12 of 60 visits ended on their first page.
    expect(wrapper.find('[data-figure="avg_visit"]').text()).toContain('1 min 30 s');
    expect(wrapper.find('[data-figure="one_page"]').text()).toContain('20%');
    expect(
      wrapper
        .getComponent('[data-testid="traffic-sources"]')
        .findComponent(ShareTiles)
        .props('parts')
        .map(({ key, value }) => [key, value]),
    ).toEqual([
      ['social', 30],
      ['direct', 15],
    ]);
    expect(wrapper.find('[data-slot="traffic-referrers"]').text()).toContain('facebook.com');
  });

  it('offers a calendar for days but not for a year of months', () => {
    const viewsFor = (period: AnalyticsOverviewData['period']) => {
      mockController.data.value = { ...availableOverview, period };

      return mountPage().get('[data-testid="traffic-trend"]').text();
    };

    expect(viewsFor('30d')).toContain('analytics.views.calendar');
    expect(viewsFor('12m')).not.toContain('analytics.views.calendar');
  });

  it('explains where the data comes from behind the hint, whatever the fetch state', () => {
    mockController.isFetching.value = true;
    expect(mountPage().find('#lankomumas [data-slot="info-hint"]').exists()).toBe(true);

    mockController.isFetching.value = false;
    mockController.data.value = availableOverview;
    expect(mountPage().find('#lankomumas [data-slot="info-hint"]').exists()).toBe(true);
  });

  it('shows an unavailable state instead of breaking when umami is unreachable', () => {
    mockController.data.value = {
      ...availableOverview,
      available: false,
      totals: null,
      series: [],
      topPages: [],
    };

    const wrapper = mountPage();

    expect(wrapper.text()).toContain('analytics.unavailable_title');
    // The rest of the page must still render.
    expect(wrapper.find('[data-slot="overview-alerts"]').exists()).toBe(true);
  });

  it('shows an empty state when the tenant has no page views yet', () => {
    mockController.data.value = {
      ...availableOverview,
      totals: { pageviews: 0, visitors: 0, visits: 0, bounces: 0, totaltime: 0 },
      series: [],
      topPages: [],
    };

    const wrapper = mountPage();

    expect(wrapper.text()).toContain('analytics.empty_title');
  });
});

describe('ShowSvetaine alerts', () => {
  beforeEach(() => {
    mockController.data.value = null;
    mockController.isFetching.value = false;
  });

  it('links each draft alert above zero to the list it counts, narrowed to the selected unit', () => {
    const wrapper = mountPage({ counts: { newsDrafts: 2, calendarDrafts: 1 } });
    const link = (key: string) =>
      decodeURIComponent(wrapper.find(`[data-alert="${key}"]`).attributes('href') ?? '');

    expect(link('news_drafts')).toContain('news.index');
    expect(link('news_drafts')).toContain('"draft":true');
    expect(link('news_drafts')).toContain('"tenant_id":1');
    expect(link('calendar_drafts')).toContain('calendar.index');
    expect(link('calendar_drafts')).toContain('"is_draft":true');
    expect(link('calendar_drafts')).toContain('"tenant_id":1');
  });

  it('hides draft alerts when the count is zero or the user may not open them', () => {
    expect(
      mountPage({ counts: { newsDrafts: 0, calendarDrafts: null } })
        .find('[data-slot="overview-alerts"]')
        .exists(),
    ).toBe(false);

    const wrapper = mountPage({ counts: { newsDrafts: null, calendarDrafts: 1 } });

    expect(wrapper.find('[data-alert="news_drafts"]').exists()).toBe(false);
    expect(wrapper.find('[data-alert="calendar_drafts"]').exists()).toBe(true);
  });
});

describe('ShowSvetaine tenant picker', () => {
  it('renders tenant options in native select', () => {
    const wrapper = mountPage();
    const select = wrapper.find('select');
    expect(select.exists()).toBe(true);
    expect(select.element.value).toBe('1');

    const options = select.findAll('option');
    expect(options).toHaveLength(3); // placeholder + 2 tenants
    expect(options[1].text()).toBe('VU SA MIF');
  });

  it('names the unit instead of a picker when there is only one', () => {
    const wrapper = mountPage({ tenants: units.slice(0, 1) });

    expect(wrapper.find('select').exists()).toBe(false);
    expect(wrapper.get('#lankomumas').text()).toContain('VU SA MIF');
  });
});
