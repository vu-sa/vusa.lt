import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  meeting,
  meetingDocuments,
  meetingInstitution,
  meetingRepresentatives,
  nextMeeting,
  previousMeeting,
  publishedMeetingEvent,
} from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowMeeting from './ShowMeeting.vue';

const states = ['agenda', 'documents', 'noAgenda', 'internalBody', 'upcoming'] as const;
type State = (typeof states)[number];
const page = publicPage({ component: 'Public/Meetings/ShowMeeting' });
const internalInstitution = { id: 'mif-valdyba', name: 'VU SA MIF valdyba' };
const internalMeetingId = 'mif-valdybos-posedis';
const internalVote = {
  id: 'konsultaciju-balsavimas',
  is_main: true,
  is_consensus: true,
  decision: 'positive',
  student_vote: null,
  student_benefit: null,
};
const internalMeeting = {
  id: internalMeetingId,
  title: 'VU SA MIF valdybos posėdis',
  description: null,
  type: meeting.type,
  start_time: meeting.start_time,
  end_time: meeting.end_time,
  requires_student_perspective: false,
  agenda_items: [
    {
      id: 'konsultaciju-laikas',
      meeting_id: internalMeetingId,
      order: 1,
      title: 'Pirmakursių konsultacijų laikas',
      type: 'voting',
      description: 'Sutarta rugsėjį rengti konsultacijas ketvirtadieniais.',
      student_position: null,
      brought_by_students: false,
      is_private: false,
      main_vote: internalVote,
      votes: [internalVote],
    },
  ],
};
const variants = {
  agenda: {},
  documents: { documents: meetingDocuments },
  noAgenda: { meeting: { ...meeting, agenda_items: [] } },
  internalBody: {
    meeting: internalMeeting,
    institution: internalInstitution,
    representatives: [],
    previousMeeting: null,
    nextMeeting: null,
    requiresStudentPerspective: false,
    calendarEvent: null,
  },
  upcoming: {
    meeting: { ...meeting, ...nextMeeting, description: null, end_time: null, agenda_items: [] },
    previousMeeting: { id: meeting.id, start_time: meeting.start_time, type: meeting.type },
    nextMeeting: null,
    calendarEvent: null,
  },
};

/**
 * Visitors open this public meeting page to read its agenda, published outcomes and documents.
 * Representatives use the admin meeting record to prepare the agenda or enter votes.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Meetings/Meeting',
  component: ShowMeeting as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'select', options: states } },
  args: { state: 'agenda' },
  render: renderPage<{ state: State }>(ShowMeeting, {
    props: ({ state }) => ({
      meeting,
      institution: meetingInstitution,
      representatives: meetingRepresentatives,
      previousMeeting,
      nextMeeting,
      documents: [],
      requiresStudentPerspective: true,
      calendarEvent: publishedMeetingEvent,
      ...variants[state],
    }),
  }),
});

export default meta;

export const AgendaWithOutcomes = meta.story();
export const Documents = meta.story({ args: { state: 'documents' } });
export const NoAgenda = meta.story({ args: { state: 'noAgenda' } });
export const InternalBody = meta.story({ args: { state: 'internalBody' } });
export const Upcoming = meta.story({ args: { state: 'upcoming' } });
export const VotingExplainer = meta.story({
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const title = 'Apie balsavimo skaidrumą';
    await userEvent.click(await canvas.findByRole('button', { name: title }));
    const dialog = await screen.findByRole('dialog', { name: title });
    await waitFor(() => expect(dialog).toBeVisible());
  },
});
export const Phone = meta.story({ ...phoneStory, args: { state: 'documents' } });
