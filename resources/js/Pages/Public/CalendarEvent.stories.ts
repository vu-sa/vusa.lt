import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { calendarEvents, calendarMeeting, nextMeetingEvent, previousMeetingEvent } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import CalendarEvent from './CalendarEvent.vue';

type State = keyof typeof calendarEvents;
const page = publicPage({ component: 'Public/CalendarEvent' });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Calendar/Event details',
  component: CalendarEvent as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'select', options: Object.keys(calendarEvents) } },
  args: { state: 'upcoming' },
  render: renderPage<{ state: State }>(CalendarEvent, {
    props: ({ state }) => ({
      event: calendarEvents[state].record,
      calendar: Object.values(calendarEvents).filter(event => event.record.id !== calendarEvents[state].record.id).slice(0, 4).map(event => event.row),
      googleLink: calendarEvents[state].row.googleLink,
      meeting: state === 'meetingLinked' ? calendarMeeting : null,
      previousMeetingEvent: state === 'meetingLinked' ? previousMeetingEvent : null,
      nextMeetingEvent: state === 'meetingLinked' ? nextMeetingEvent : null,
    }),
  }),
});

export default meta;

export const UpcomingWithRegistration = meta.story();
export const LiveOnline = meta.story({ args: { state: 'live' } });
export const Past = meta.story({ args: { state: 'past' } });
export const MultiDay = meta.story({ args: { state: 'multiDay' } });
export const NoImage = meta.story({ args: { state: 'noImage' } });
export const MeetingLinked = meta.story({ args: { state: 'meetingLinked' } });
export const Phone = meta.story({ ...phoneStory });
