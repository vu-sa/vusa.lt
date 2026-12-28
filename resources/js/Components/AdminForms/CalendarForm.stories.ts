import { expect, screen, waitFor } from 'storybook/test';

import preview from '#storybook/preview';
import { eventAddressHistory, eventHistory, meetingEventHistory } from '@/mocks/activityFixtures';
import { meetingRoutes } from '@/mocks/apiFixtures';
import { eventTypes, tags, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import CalendarForm from './CalendarForm.vue';

const event = {
  id: 1,
  title: text('Pirmakursių stovykla', 'Freshers camp'),
  description: text(
    '<p>Trys dienos su būsimais kursiokais.</p>',
    '<p>Three days with your future course mates.</p>',
  ),
  location: text('Molėtai', 'Molėtai'),
  organizer: text('VU SA', 'VU SR'),
  cto_url: text('https://www.vusa.lt/stovykla', ''),
  permalink: text('pirmakursiu-stovykla', 'freshers-camp'),
  date: '2026-08-25 10:00:00',
  end_date: '2026-08-27 15:00:00',
  tenant_id: 1,
  event_type_id: 1,
  facebook_url: '',
  is_draft: false,
  is_all_day: false,
  is_international: false,
  is_remote: false,
  hero_style: 'card',
  tags: [2],
  ...timestamps,
};

/** Calendar event: rarely changed settings are collapsed panels in the aside. */
const meta = preview.meta({
  ...pageForm({ apiRoutes: { ...meetingRoutes, ...eventHistory } }),
  title: 'Admin/Content/Calendar event form',
  component: CalendarForm,
  globals: { surface: 'admin' },
  args: {
    calendar: event as never,
    eventTypes: eventTypes as never,
    availableTags: tags as never,
    assignableTenants: tenants as never,
    submitUrl: '/mano/calendar/1',
    submitMethod: 'patch',
    enableDelete: true,
  },
});

export default meta;

const emptyEvent = {
  title: text(),
  description: text(),
  location: text(),
  organizer: text(),
  cto_url: text(),
  permalink: text(),
  date: null,
  end_date: null,
  tenant_id: null,
  event_type_id: null,
  facebook_url: '',
  is_draft: true,
  is_all_day: false,
  is_international: false,
  is_remote: false,
  hero_style: 'card',
  tags: [],
};

export const Create = meta.story({
  args: {
    calendar: emptyEvent as never,
    rememberKey: 'CreateCalendar',
    submitUrl: '/mano/calendar',
    submitMethod: 'post',
    enableDelete: false,
  },
});

/** Once there is a title, its hint shows the address the event will get. */
export const CreateWithTitle = Create.extend({
  args: {
    calendar: {
      ...emptyEvent,
      title: text('Pirmakursių stovykla'),
      permalink: text('pirmakursiu-stovykla'),
      date: '2026-08-25 10:00:00',
      is_international: true,
    } as never,
  },
});

/** An added end starts an hour after the start. */
export const CreateWithEnd = CreateWithTitle.extend({
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(await canvas.findByTestId('calendar-add-end'));
    await expect(await canvas.findByText('Renginio pabaiga')).toBeVisible();
  },
});

/** Linking a meeting opens its panel in the aside and the list to choose from. */
export const CreateLinkingMeeting = CreateWithTitle.extend({
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(await canvas.findByRole('button', { name: 'Susieti su posėdžiu' }));
    await expect(await canvas.findByText('Susietas posėdis')).toBeInTheDocument();
    await waitFor(
      () => expect(screen.getAllByText('VU SA parlamentas').length).toBeGreaterThan(0),
      { timeout: 5000 },
    );
  },
});

export const Edit = meta.story();

/** Every kind of change an event's history shows. */
export const EditHistory = Edit.extend({
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(await canvas.findByRole('button', { name: 'Pakeitimų istorija' }));
    await expect(await screen.findByText('Aprašymas (LT)')).toBeInTheDocument();
  },
});

/** A changed address has nothing to open yet; the checkbox decides whether the old one keeps redirecting. */
export const EditChangedAddress = Edit.extend({
  play: async ({ canvas, userEvent }) => {
    const address = await canvas.findByRole('textbox', { name: 'Nuoroda' });
    await userEvent.clear(address);
    await userEvent.type(address, 'pirmakursiu-stovykla-moletuose');
    await expect(await canvas.findByRole('checkbox', { name: /Sena nuoroda/ })).toBeChecked();
    await expect(canvas.queryByRole('link', { name: 'Atidaryti puslapį' })).not.toBeInTheDocument();
  },
});

/** Addresses the event had before; each still redirects until it is deleted. */
export const EditWithPreviousAddresses = Edit.extend({
  parameters: { apiRoutes: eventAddressHistory },
  args: {
    calendar: {
      ...event,
      public_urls: [
        {
          id: 1,
          url: 'https://www.vusa.lt/lt/kalendorius/2026/pirmakursiu-stovykla-2026',
          locale: 'lt',
          created_at: '2026-06-02T09:15:00Z',
        },
        {
          id: 2,
          url: 'https://www.vusa.lt/lt/kalendorius/2026/stovykla',
          locale: 'lt',
          created_at: '2026-05-11T12:00:00Z',
        },
        {
          id: 3,
          url: 'https://www.vusa.lt/en/calendar/2026/first-year-camp',
          locale: 'en',
          created_at: '2026-05-11T12:00:00Z',
        },
      ],
      legacy_date_urls: {
        lt: 'https://www.vusa.lt/lt/kalendorius/2026/08/25/pirmakursiu-stovykla',
        en: null,
      },
    } as never,
  },
  play: async ({ canvas }) => {
    await expect(await canvas.findByText(/Ankstesni vieši adresai/)).toBeVisible();
    await expect(canvas.getByText(/first-year-camp/)).not.toBeVisible();
  },
});

/** The public announcement of a meeting: its date follows the meeting. */
export const MeetingAnnouncement = Edit.extend({
  parameters: { apiRoutes: meetingEventHistory },
  args: {
    calendar: {
      ...event,
      title: text('VU SA parlamento posėdis', 'VU SR Parliament meeting'),
      description: text(),
      location: text(),
      organizer: text(),
      cto_url: text(),
      permalink: text('vu-sa-parlamento-posedis', 'vu-sr-parliament-meeting'),
      date: '2026-10-14 19:00:00',
      end_date: null,
      event_type_id: null,
      tags: [],
      is_draft: true,
      hero_style: 'minimal',
    } as unknown as CalendarEventForm,
    meeting: {
      id: 'meeting-1',
      start_time: '2026-10-14T16:00:00Z',
      type: 'in-person',
      title_noun: 'posėdis',
      is_joint: false,
      trashed: false,
      agenda_items_count: 5,
      documents_count: 2,
      institution_name: 'VU SA parlamentas',
    },
  },
});

export const ReadOnly = meta.story({ args: { readOnly: true, enableDelete: false } });
