import type { Component } from 'vue';

import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';
import { calendarEvents, calendarMeeting } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import CalendarEvent from './CalendarEvent.vue';

const states = [...Object.keys(calendarEvents), 'meetingWithoutPage'] as Array<
  keyof typeof calendarEvents | 'meetingWithoutPage'
>;
type State = (typeof states)[number];
const page = publicPage({ component: 'Public/CalendarEvent' });

/**
 * Visitors open this page from the public calendar to check an event's time, location and registration options.
 * For a linked meeting, follow the meeting page when available to read its full record.
 */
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
      const { record, row } =
        calendarEvents[state === 'meetingWithoutPage' ? 'meetingLinked' : state];

      return {
        event: record,
        calendar: Object.values(calendarEvents)
          .filter((event) => event.record.id !== record.id)
          .slice(0, 4)
          .map((event) => event.row),
        googleLink: row.googleLink,
        meeting: record.meeting_id
          ? { ...calendarMeeting, is_publicly_visible: state !== 'meetingWithoutPage' }
          : null,
      };
    },
  }),
});

export default meta;

export const UpcomingWithRegistration = meta.story();
export const LiveOnline = meta.story({ args: { state: 'live' } });
export const Past = meta.story({ args: { state: 'past' } });
export const MultiDay = meta.story({ args: { state: 'multiDay' } });
/** Runs until midnight, so registration stays open after its stored hours. */
export const AllDayToday = meta.story({ args: { state: 'allDayToday' } });
export const NoImage = meta.story({ args: { state: 'noImage' } });
export const MeetingLinked = meta.story({ args: { state: 'meetingLinked' } });
/** The meeting has no public page, so its decisions are shown on the event. */
export const MeetingWithoutPage = meta.story({ args: { state: 'meetingWithoutPage' } });
export const MeetingPhone = meta.story({
  ...phoneStory,
  args: { state: 'meetingLinked' },
  tags: ['variant'],
});
export const Phone = meta.story({ ...phoneStory });
