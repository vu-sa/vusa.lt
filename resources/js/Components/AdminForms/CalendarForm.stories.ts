import preview from '#storybook/preview';
import { eventTypes, tags, tenants, text, timestamps } from '@/mocks/formFixtures';
import { pageForm } from '@/mocks/formStory';

import CalendarForm from './CalendarForm.vue';

const event = {
  id: 1,
  title: text('Pirmakursių stovykla', 'Freshers camp'),
  description: text('<p>Trys dienos su būsimais kursiokais.</p>', '<p>Three days with your future course mates.</p>'),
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
  ...pageForm(),
  title: 'Admin/Forms/Content/Calendar event',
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

export const Create = meta.story({
  args: {
    calendar: { ...event, id: undefined, title: text(), description: text(), location: text(), organizer: text(), date: null, end_date: null, event_type_id: null, tenant_id: null } as never,
    rememberKey: 'CreateCalendar',
    submitUrl: '/mano/calendar',
    submitMethod: 'post',
    enableDelete: false,
  },
});

export const Edit = meta.story();

/** The public announcement of a meeting: its date follows the meeting. */
export const MeetingAnnouncement = Edit.extend({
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
    meeting: { id: 'meeting-1', start_time: '2026-10-14T16:00:00Z', title: 'VU SA parlamento posėdis', trashed: false, agenda_items_count: 5, institution_name: 'VU SA parlamentas' },
  },
});

export const ReadOnly = meta.story({ args: { readOnly: true, enableDelete: false } });
