import preview from '#storybook/preview';
import { contentAnalytics } from '@/mocks/apiFixtures';
import { sheetForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';

import ContentAnalyticsCard from './ContentAnalyticsCard.vue';

const answer = (overrides: Partial<typeof contentAnalytics>) => ({
  apiRoutes: { 'analytics.content': { data: { ...contentAnalytics, ...overrides } } },
});

/** Page views since publishing, in the aside of a saved event, news item or page. */
const meta = preview.meta({
  ...sheetForm(),
  // Each story answers `fetch` its own way, and a Docs page has one `fetch`: framed, or the last story answers for all.
  parameters: { ...sheetForm().parameters, docs: { story: { inline: false, height: '320px' } } },
  title: 'Admin UI/Charts/Content statistics',
  component: ContentAnalyticsCard,
  globals: { surface: 'admin' },
  args: { type: 'calendar', id: 1 },
  decorators: [
    ...sheetForm().decorators,
    () => ({ template: '<div class="w-full max-w-sm p-4"><story /></div>' }),
  ],
});

export default meta;

export const CalendarEvent = meta.story();

export const NewsItem = meta.story({
  tags: ['variant'],
  args: { type: 'news' },
  parameters: answer({
    sources: {
      channels: [
        { channel: 'organicSocial', visitors: 240 },
        { channel: 'referral', visitors: 96 },
        { channel: 'direct', visitors: 76 },
      ],
      referrers: [
        { domain: 'facebook.com', visitors: 188 },
        { domain: 'naujienos.vu.lt', visitors: 71 },
      ],
    },
  }),
});

/** Published before tracking began: the total is a floor. */
export const PublishedBeforeTracking = meta.story({
  args: { type: 'page' },
  parameters: answer({ partial: true, since: '2026-07-26' }),
});

export const NoViewsYet = meta.story({
  parameters: answer({
    totals: { pageviews: 0, visitors: 0, visits: 0, bounces: 0, totaltime: 0 },
    series: [],
    sources: { channels: [], referrers: [] },
  }),
});

export const Unavailable = meta.story({
  parameters: answer({ available: false, totals: null, series: [] }),
});

export const Loading = meta.story({
  parameters: { apiRoutes: { 'analytics.content': 'pending' } },
});

export const Phone = meta.story({ ...phoneStory, tags: ['variant'] });

export const DarkCheck = meta.story({ tags: ['dark-check'], globals: { theme: 'dark' } });
