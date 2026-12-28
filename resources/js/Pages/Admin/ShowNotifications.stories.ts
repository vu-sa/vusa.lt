import type { Component } from 'vue';

import preview from '#storybook/preview';
import type { Notification } from '@/Composables/useNotificationFormatting';
import { at } from '@/mocks/adminCollectionFixtures';
import { adminPage } from '@/mocks/adminPageStory';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';

import ShowNotifications from './ShowNotifications.vue';

type State = 'populated' | 'empty';

const notifications: Notification[] = [
  {
    id: 'notif-1',
    type: 'App\\Notifications\\TaskAssignedNotification',
    created_at: at(-0.08),
    read_at: null,
    data: {
      category: 'task',
      modelClass: 'Task',
      title: 'Tau priskirta užduotis „Įkelti protokolą“',
      body: 'Terminas: po 3 dienų.',
      url: '/mano/meetings/meeting-1',
      primaryAction: { label: 'Atidaryti posėdį', url: '/mano/meetings/meeting-1' },
      context: [
        { label: 'Institucija', value: 'MIF taryba' },
        { label: 'Posėdis', value: 'MIF tarybos posėdis' },
      ],
    },
  },
  {
    id: 'notif-2',
    type: 'App\\Notifications\\CommentPostedNotification',
    created_at: at(-0.5),
    read_at: null,
    data: {
      category: 'comment',
      modelClass: 'Comment',
      title: 'Ieva Petrauskaitė paminėjo tave komentare',
      body: 'Problema „Egzaminų tvarkaraščiai skelbiami per vėlai“',
      excerpt:
        'Ar galėtum iki penktadienio patikslinti, kuriuose kursuose tvarkaraščiai dar nepaskelbti?',
      url: '/mano/problems/problem-1',
    },
  },
  {
    id: 'notif-3',
    type: 'App\\Notifications\\ReservationStatusChangedNotification',
    created_at: at(-2),
    read_at: at(-1.5),
    data: {
      category: 'reservation',
      modelClass: 'Reservation',
      title: 'Rezervacija patvirtinta',
      body: 'Išteklius „Nešiojamas projektorius“ paruoštas atsiėmimui.',
      url: '/mano/reservations/reservation-1',
      context: [
        { label: 'Rezervacija', value: 'Skaityklos popietės įranga' },
        { label: 'Padalinys', value: 'VU SA' },
      ],
    },
  },
  {
    id: 'notif-4',
    type: 'App\\Notifications\\MeetingReminderNotification',
    created_at: at(-5),
    read_at: at(-4),
    data: {
      category: 'meeting',
      modelClass: 'Meeting',
      title: 'Priminimas apie artėjantį posėdį',
      body: 'Informatikos SPK posėdis vyks rytoj 15:00.',
      url: '/mano/meetings/meeting-2',
    },
  },
  {
    id: 'notif-5',
    type: 'App\\Notifications\\WelcomeNotification',
    created_at: at(-8),
    read_at: at(-7),
    data: {
      category: 'system',
      title: 'Sveiki atvykę į Mano VU SA!',
      body: 'Baigei pirmą pažintį su platforma.',
      url: '/mano',
    },
  },
];

/**
 * Signed-in members open this page to read, filter and clear their Mano VU SA notifications.
 * Open notification settings to choose which events send emails or push messages.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'notifications.index' }),
  title: 'Admin/Home and account/Notifications',
  component: ShowNotifications as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'empty'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(ShowNotifications, {
    props: ({ state }) => ({
      notifications: state === 'empty' ? [] : notifications,
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });
