import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { directorySearchRoutes, withDirectorySettings } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { MEETING_COLLECTION } from '@/Search/public/meetings';

import ShowMeetings from './ShowMeetings.vue';

type State = 'results' | 'loading' | 'empty';
const page = publicPage({
  component: 'Public/Meetings/ShowMeetings',
  pageProps: { tenantSwitchTarget: 'same-page' },
});

/**
 * Visitors use this public directory to find meetings across institutions by search and filters.
 * Open a meeting to read its agenda and outcomes.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Meetings/Directory',
  component: ShowMeetings as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['results', 'loading', 'empty'] } },
  args: { state: 'results' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(ShowMeetings, {
      props: () => ({}),
      apiRoutes: ({ state }) => directorySearchRoutes(MEETING_COLLECTION, state === 'loading'),
    }),
    ({ state }) => ({
      query: { q: state === 'empty' ? 'Povandeniniai šachmatai' : '' },
      storage: { 'meeting-search-state': null, 'meeting-search-preferences': null },
    }),
  ),
});

export default meta;

export const Results = meta.story();
export const Loading = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
