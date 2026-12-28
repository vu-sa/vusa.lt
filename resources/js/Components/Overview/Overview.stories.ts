import preview from '#storybook/preview';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import InstitutionStatusTrendChart from '@/Features/Admin/VisakStatistics/InstitutionStatusTrendChart.vue';
import { oneUnitId, statusHistoryFor } from '@/mocks/statisticsFixtures';

import OverviewAlerts from './OverviewAlerts.vue';
import OverviewChart from './OverviewChart.vue';

const statusHistory = statusHistoryFor([oneUnitId], [], 30).points;

const alerts = [
  { key: 'news_drafts', label: 'Naujienų juodraščiai', count: 4, href: '/mano/news' },
  {
    key: 'future_duty_holders',
    label: 'Nariai su būsimomis pareigomis',
    count: 12,
    href: '/mano/users',
    quiet: true,
  },
];

/** Workspace overview layout (`OverviewPage`), alert rows (`OverviewAlerts`) and section charts. */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Overview page',
  component: OverviewPage,
  subcomponents: { OverviewChart, OverviewSection },
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
});

export default meta;

export const FullPage = meta.story({
  render: () => ({
    components: {
      InstitutionStatusTrendChart,
      OverviewAlerts,
      OverviewPage,
      OverviewChart,
      OverviewSection,
    },
    setup: () => ({ alerts, statusHistory }),
    template: `
      <div class="max-w-4xl bg-background p-6 text-foreground">
        <OverviewPage eyebrow="ViSAK" title="Apžvalga" lead="Stebėk savo institucijų atstovavimo veiklą.">
          <template #attention><OverviewAlerts :alerts /></template>
          <OverviewSection title="Būklės pokyčiai">
            <OverviewChart summary="Per 30 d. vėluojančių institucijų sumažėjo nuo 5 iki 2.">
              <InstitutionStatusTrendChart :data="statusHistory" />
            </OverviewChart>
          </OverviewSection>
          <OverviewSection title="Artimiausi posėdžiai" empty empty-text="artimiausiu metu nieko nesuplanuota" />
        </OverviewPage>
      </div>`,
  }),
});

export const FullPageDarkCheck = FullPage.extend({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
});
