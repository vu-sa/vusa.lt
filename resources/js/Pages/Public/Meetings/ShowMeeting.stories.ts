import { expect, screen, userEvent, waitFor, within } from 'storybook/test';
import type { Component } from 'vue';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import { meeting, meetingDocuments, meetingInstitution, meetingRepresentatives, nextMeeting, previousMeeting, publishedMeetingEvent } from '@/mocks/publicDirectoryFixtures';
import { publicPage } from '@/mocks/publicPageStory';
import { renderPage } from '@/mocks/renderPage';

import ShowMeeting from './ShowMeeting.vue';

type State = 'agenda' | 'documents' | 'noAgenda';
const page = publicPage({ component: 'Public/Meetings/ShowMeeting' });

const meta = preview.type<{ args: { state: State } }>().meta({
  ...page,
  title: 'Public/Meetings/Meeting',
  component: ShowMeeting as Component,
  globals: { surface: 'public' },
  parameters: { ...page.parameters, controls: { include: ['state'] } },
  argTypes: { state: { control: 'inline-radio', options: ['agenda', 'documents', 'noAgenda'] } },
  args: { state: 'agenda' },
  render: renderPage<{ state: State }>(ShowMeeting, {
    props: ({ state }) => ({
      meeting: state === 'noAgenda' ? { ...meeting, agenda_items: [] } : meeting,
      institution: meetingInstitution,
      representatives: meetingRepresentatives,
      previousMeeting,
      nextMeeting,
      documents: state === 'documents' ? meetingDocuments : [],
      requiresStudentPerspective: true,
      calendarEvent: publishedMeetingEvent,
    }),
  }),
});

export default meta;

export const AgendaWithOutcomes = meta.story();
export const Documents = meta.story({ args: { state: 'documents' } });
export const NoAgenda = meta.story({ args: { state: 'noAgenda' } });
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
