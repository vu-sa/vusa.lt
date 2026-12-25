import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { calendarEvents, calendarMeeting } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import CalendarEvent from './CalendarEvent.vue';

const states = [...Object.keys(calendarEvents), 'meetingWithoutPage'] as Array<keyof typeof calendarEvents | 'meetingWithoutPage'>;
type State = typeof states[number];
const page = publicPage({ component: 'Public/CalendarEvent' });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Calendar/Event details',
  component: CalendarEvent as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'select', options: states } },
  args: { state: 'upcoming' },
  render: renderPage<{ state: State }>(CalendarEvent, {
    props: ({ state }) => {
      const { record, row } = calendarEvents[state === 'meetingWithoutPage' ? 'meetingLinked' : state];

      return {
        event: record,
        calendar: Object.values(calendarEvents).filter(event => event.record.id !== record.id).slice(0, 4).map(event => event.row),
        googleLink: row.googleLink,
        meeting: record.meeting_id ? { ...calendarMeeting, is_publicly_visible: state !== 'meetingWithoutPage' } : null,
      };
    },
  }),
});

export default meta;

export const UpcomingWithRegistration = meta.story();
export const LiveOnline = meta.story({ args: { state: 'live' } });
export const Past = meta.story({ args: { state: 'past' } });
export const MultiDay = meta.story({ args: { state: 'multiDay' } });
export const NoImage = meta.story({ args: { state: 'noImage' } });
export const MeetingLinked = meta.story({ args: { state: 'meetingLinked' } });
/** The meeting has no public page, so its decisions are shown on the event. */
export const MeetingWithoutPage = meta.story({ args: { state: 'meetingWithoutPage' } });
export const MeetingPhone = meta.story({ ...phoneStory, args: { state: 'meetingLinked' } });
export const Phone = meta.story({ ...phoneStory });
