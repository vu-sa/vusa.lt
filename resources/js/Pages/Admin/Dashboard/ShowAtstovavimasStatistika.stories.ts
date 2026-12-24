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

/** The admin shell scrolls inside itself under its chrome, which the sticky filters and the story depend on. */
const insideShell = () => ({
  template: '<div data-slot="admin-scroll-area" tabindex="0" class="fixed inset-0 overflow-auto bg-background px-4 [--shell-chrome-height:64px] sm:px-6"><div class="fixed inset-x-0 top-0 z-40 h-16 border-b border-border bg-background" /><div class="pt-16"><story /></div></div>',
});

const pagePath = '/mano/dashboard/atstovavimas/statistika';

/** ViSAK → Statistika, as seen by a central coordinator and by the coordinator of one unit. */
const meta = preview.meta({
  ...stage,
  title: 'Admin/Statistics/Pages/ViSAK',
  component: ShowAtstovavimasStatistika,
  globals: { surface: 'admin' },
  args: statisticsPageProps(),
  decorators: [insideShell, ...stage.decorators],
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

const meetings = { pageUrl: `${pagePath}?view=posedziai` };
const people = { pageUrl: `${pagePath}?view=atstovai` };
const story = { pageUrl: `${pagePath}?view=eiga` };

export const Meetings = meta.story({ parameters: meetings });
export const MeetingsOneUnit = meta.story({ args: statisticsPageProps([oneUnitId], [oneUnitId]), parameters: { ...meetings, apiRoutes: statisticsRoutes([oneUnitId]) } });
export const People = meta.story({ parameters: people });

/** The „Kadencijos eiga“ tab: the same data, read step by step while scrolling. */
export const TermAllUnits = meta.story({ parameters: story });

export const TermOneUnit = meta.story({ args: statisticsPageProps([oneUnitId], [oneUnitId]), parameters: { ...story, apiRoutes: statisticsRoutes([oneUnitId]) } });

export const TermOneUnitOnPhone = meta.story({
  ...phoneStory,
  args: statisticsPageProps([oneUnitId], [oneUnitId]),
  parameters: { ...phoneStory.parameters, ...story, apiRoutes: statisticsRoutes([oneUnitId]) },
});

export const DarkCheck = meta.story({ tags: ['dark-check'], globals: { theme: 'dark' } });
