import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';
import { oneUnitId, statisticsPageProps, statisticsRoutes } from '@/mocks/statisticsFixtures';

import ShowAtstovavimasStatistika from './ShowAtstovavimasStatistika.vue';

const stage = pageForm({ apiRoutes: statisticsRoutes() });
const forUnits = (selected: number[], visible?: number[]) => ({
  args: statisticsPageProps(selected, visible),
  parameters: { apiRoutes: statisticsRoutes(selected) },
});

/** ViSAK → Statistika, as seen by a central coordinator and by the coordinator of one unit. */
const meta = preview.meta({
  ...stage,
  title: 'Admin/Statistics/Pages/ViSAK',
  component: ShowAtstovavimasStatistika,
  globals: { surface: 'admin' },
  args: statisticsPageProps(),
});

export default meta;

export const AllUnits = meta.story();

export const ThreeUnits = meta.story(forUnits([5, 6, 12]));

/** Most coordinators: one unit is all they may see. */
export const OneUnit = meta.story(forUnits([oneUnitId], [oneUnitId]));

export const EmptyPeriod = meta.story({ parameters: { apiRoutes: statisticsRoutes([]) } });

export const NoAccess = meta.story({ args: { ...statisticsPageProps([], []), canViewStatistics: false } });

export const FailedToLoad = meta.story({
  parameters: { apiRoutes: { 'visak.statistics?group=overview': 'failed', 'visak.statistics?group=coverage': 'failed', 'visak.statistics?group=meetings': 'failed' } },
});

export const OneUnitOnPhone = meta.story({
  ...phoneStory,
  args: statisticsPageProps([oneUnitId], [oneUnitId]),
  parameters: { ...phoneStory.parameters, apiRoutes: statisticsRoutes([oneUnitId]) },
});

export const DarkCheck = meta.story({ tags: ['dark-check'], globals: { theme: 'dark' } });
