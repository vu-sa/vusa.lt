import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';
import { siteAnalytics, tenantOptions } from '@/mocks/statisticsFixtures';

import ShowSvetaine from './ShowSvetaine.vue';

const mif = tenantOptions.find((tenant) => tenant.shortname === 'VU SA MIF');

/** Svetainė overview: what waits for the editor, then the site's traffic. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: { 'analytics.overview': { data: siteAnalytics } } }),
  title: 'Admin/Statistics/Website',
  component: ShowSvetaine,
  globals: { surface: 'admin' },
  args: {
    tenants: tenantOptions as never,
    providedTenant: mif as never,
    counts: { newsDrafts: 3, calendarDrafts: 1 },
  },
});

export default meta;

export const SeveralUnits = meta.story();

export const OneUnit = meta.story({ args: { tenants: [mif] as never } });

export const Unavailable = meta.story({
  parameters: {
    apiRoutes: {
      'analytics.overview': {
        data: { ...siteAnalytics, available: false, totals: null, series: [], topPages: [] },
      },
    },
  },
});

export const Phone = meta.story({ ...phoneStory });
