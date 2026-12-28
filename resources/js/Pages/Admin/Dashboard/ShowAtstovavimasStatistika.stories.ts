import preview from '#storybook/preview';
import { pageForm } from '@/mocks/formStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  oneUnitId,
  statisticsPageProps,
  statisticsRoutes,
  templatedTypeId,
} from '@/mocks/statisticsFixtures';

import ShowAtstovavimasStatistika from './ShowAtstovavimasStatistika.vue';

const stage = pageForm({ apiRoutes: statisticsRoutes() });
const forUnits = (selected: number[], visible?: number[]) => ({
  args: statisticsPageProps(selected, visible),
  parameters: { apiRoutes: statisticsRoutes(selected) },
});

/** `AdminShell`'s scroll area, chrome and page spacing. It has no ground of its own, so the winter background shows. */
const insideShell = () => ({
  template: `
    <div data-slot="admin-scroll-area" tabindex="0" class="fixed inset-0 overflow-auto [--shell-chrome-height:64px]">
      <div class="u-shell-chrome fixed inset-x-0 top-0 z-40 h-16 border-b border-(--border-opaque)" />
      <div class="pt-(--shell-chrome-height)">
        <div class="mx-auto w-full max-w-7xl px-5 pt-4 pb-24 sm:px-8 md:pt-6 md:pb-32 lg:px-12"><story /></div>
      </div>
    </div>`,
});

const pagePath = '/mano/dashboard/atstovavimas/statistika';

/** ViSAK → Statistika, as seen by a central coordinator and by the coordinator of one unit. */
const meta = preview.meta({
  ...stage,
  title: 'Admin/Statistics/ViSAK',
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

/** Picking a type that offers an agenda template adds that template's own chart to the overview. */
export const TemplatedType = meta.story({
  args: { ...statisticsPageProps(), selectedTypeIds: [templatedTypeId] },
  parameters: { apiRoutes: statisticsRoutes(undefined, [templatedTypeId]) },
});

export const TemplatedTypeOneUnitPhone = meta.story({
  ...phoneStory,
  tags: ['variant'],
  args: { ...statisticsPageProps([oneUnitId], [oneUnitId]), selectedTypeIds: [templatedTypeId] },
  parameters: {
    ...phoneStory.parameters,
    apiRoutes: statisticsRoutes([oneUnitId], [templatedTypeId]),
  },
});

export const EmptyPeriod = meta.story({ parameters: { apiRoutes: statisticsRoutes([]) } });

export const NoAccess = meta.story({
  args: { ...statisticsPageProps([], []), canViewStatistics: false },
});

export const FailedToLoad = meta.story({
  parameters: {
    apiRoutes: {
      'visak.statistics?group=coverage': 'failed',
      'visak.statistics?group=meetings': 'failed',
    },
  },
});

export const OneUnitPhone = meta.story({
  ...phoneStory,
  args: statisticsPageProps([oneUnitId], [oneUnitId]),
  parameters: { ...phoneStory.parameters, apiRoutes: statisticsRoutes([oneUnitId]) },
});

const meetings = { pageUrl: `${pagePath}?view=posedziai` };
const people = { pageUrl: `${pagePath}?view=atstovai` };
const story = { pageUrl: `${pagePath}?view=eiga` };

export const Meetings = meta.story({ parameters: meetings });
export const MeetingsOneUnit = meta.story({
  tags: ['variant'],
  args: statisticsPageProps([oneUnitId], [oneUnitId]),
  parameters: { ...meetings, apiRoutes: statisticsRoutes([oneUnitId]) },
});
export const People = meta.story({ parameters: people });

/** The „Kadencijos eiga“ tab: the same data, read step by step while scrolling. */
export const TermAllUnits = meta.story({ parameters: story });

export const TermOneUnit = meta.story({
  args: statisticsPageProps([oneUnitId], [oneUnitId]),
  parameters: { ...story, apiRoutes: statisticsRoutes([oneUnitId]) },
});

export const TermOneUnitPhone = meta.story({
  ...phoneStory,
  tags: ['variant'],
  args: statisticsPageProps([oneUnitId], [oneUnitId]),
  parameters: { ...phoneStory.parameters, ...story, apiRoutes: statisticsRoutes([oneUnitId]) },
});

export const DarkCheck = meta.story({ tags: ['dark-check'], globals: { theme: 'dark' } });
