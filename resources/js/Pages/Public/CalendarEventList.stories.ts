import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { calendarEvents, calendarTypes, directorySearchRoutes, directoryTenants, withDirectorySettings } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';
import { CALENDAR_COLLECTION } from '@/Search/public/calendar';

import CalendarEventList from './CalendarEventList.vue';

type State = 'upcoming' | 'past' | 'remote' | 'loading' | 'empty';
const page = publicPage({ component: 'Public/CalendarEventList', pageProps: { tenantSwitchTarget: 'same-page' } });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Calendar/Event list',
  component: CalendarEventList as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['upcoming', 'past', 'remote', 'loading', 'empty'] } },
  args: { state: 'upcoming' },
  render: withDirectorySettings(
    renderPage<{ state: State }>(CalendarEventList, {
      props: ({ state }) => {
        const rows = {
          past: [calendarEvents.meetingLinked.row, calendarEvents.past.row],
          remote: [calendarEvents.live.row],
          empty: [],
          upcoming: [calendarEvents.live.row, calendarEvents.upcoming.row, calendarEvents.noImage.row, calendarEvents.multiDay.row],
        };
        const data = rows[state === 'loading' ? 'upcoming' : state];
        return {
          activeTab: state === 'past' ? 'past' : 'upcoming',
          allEventTypes: calendarTypes,
          allTenants: directoryTenants,
          events: { data, total: data.length, current_page: 1, last_page: 1, per_page: 18, path: '/lt/renginiai', links: [] },
        };
      },
      apiRoutes: ({ state }) => directorySearchRoutes(CALENDAR_COLLECTION, state === 'loading'),
    }),
    ({ state }) => ({
      query: { q: state === 'empty' ? 'Povandeniniai šachmatai' : '', tab: '', remote: state === 'remote' ? '1' : '' },
      storage: { 'vusa-show-filters-expanded': state === 'remote' },
    }),
  ),
});

export default meta;

export const Upcoming = meta.story();
export const Past = meta.story({ args: { state: 'past' } });
export const RemoteOnly = meta.story({ args: { state: 'remote' } });
export const Loading = meta.story({ args: { state: 'loading' } });
export const NoMatch = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
