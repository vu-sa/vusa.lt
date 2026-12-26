import preview from '#storybook/preview';
import OverviewPage from '@/Components/Layouts/OverviewPage.vue';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import InstitutionStatusTrendChart from '@/Features/Admin/VisakStatistics/InstitutionStatusTrendChart.vue';
import { oneUnitId, statusHistoryFor } from '@/mocks/statisticsFixtures';

import OverviewChart from './OverviewChart.vue';
import OverviewNumbers from './OverviewNumbers.vue';

const numbers = [
  { key: 'overdue', label: 'Vėluoja', value: 2, href: '/mano/institutions', tone: 'danger' },
  { key: 'approaching', label: 'Artėja terminas', value: 3, href: '/mano/institutions', tone: 'attention' },
  { key: 'incomplete', label: 'Neužpildyti posėdžiai', value: 0, href: '/mano/meetings', tone: 'attention' },
  { key: 'tasks', label: 'Atviros užduotys', value: 5, href: '/mano/tasks/summary' },
];

const statusHistory = statusHistoryFor([oneUnitId], [], 30).points;

/** Workspace overview layout (`OverviewPage`), KPI strip (`OverviewNumbers`), and section charts. */
const meta = preview.meta({
  title: 'Admin UI/Page layouts/Overview page',
  component: OverviewPage,
  subcomponents: { OverviewNumbers, OverviewChart, OverviewSection },
  globals: { surface: 'admin' },
  parameters: { layout: 'fullscreen' },
});

export default meta;

export const NumbersAsLinks = meta.story({
  render: () => ({
    components: { OverviewNumbers },
    setup: () => ({ numbers }),
    template: '<div class="max-w-3xl bg-background p-6 text-foreground"><OverviewNumbers :numbers="numbers" /></div>',
  }),
});

export const FullPage = meta.story({
  render: () => ({
    components: { InstitutionStatusTrendChart, OverviewPage, OverviewNumbers, OverviewChart, OverviewSection },
    setup: () => ({ numbers, statusHistory }),
    template: `
      <div class="max-w-4xl bg-background p-6 text-foreground">
        <OverviewPage eyebrow="ViSAK" title="Apžvalga" lead="Stebėk savo institucijų atstovavimo veiklą.">
          <OverviewNumbers :numbers="numbers" />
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
