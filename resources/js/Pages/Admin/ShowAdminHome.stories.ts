import type { Component } from 'vue';

import preview from '#storybook/preview';
import type {
  HomeInstitutions,
  HomePendingRequests,
  InstitutionActivityInsight,
} from '@/Components/Home/types';
import { adminPage, everyWorkspace, representativeWorkspaces } from '@/mocks/adminPageStory';
import {
  actionWindowRoutes,
  institutionsNeedingAttention,
  taskRows,
} from '@/mocks/adminToolFixtures';
import { usePage } from '@/mocks/inertia.storybook';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';
import { InstitutionScope } from '@/Types/enums';
import type { ImageData } from '@/Types/media';

import { at, dayAt } from './recordPageFixtures';
import ShowAdminHome from './ShowAdminHome.vue';

type Scenario =
  | 'busy'
  | 'overdue'
  | 'manyMeetings'
  | 'coordinator'
  | 'noRepresentation'
  | 'longNames'
  | 'new';

const leadPhoto: ImageData = {
  id: 1,
  url: '/images/placeholders/foto1.jpg',
  thumb: '/images/placeholders/foto1.jpg',
  srcset: null,
  width: 1600,
  height: 900,
  focal_point: null,
  alt: null,
  author: null,
};

const homeTasks = taskRows
  .slice(0, 3)
  .map(({ id, name, due_date, is_overdue, taskable, taskable_type, taskable_id, action_type }) => ({
    id,
    name,
    due_date,
    has_timed_deadline: false,
    is_overdue,
    taskable_type,
    taskable_id,
    taskable: taskable && { id: String(taskable.id), name: taskable.name },
    action_type,
  }));

const pendingRequestRow = (
  overrides: Partial<InstitutionActivityInsight> = {},
): InstitutionActivityInsight => ({
  id: 'inst-req-1',
  name: 'MIF taryba',
  governance_scope: InstitutionScope.University,
  is_active: true,
  can_record: false,
  is_followed: false,
  activity_request: {
    id: 'request-1',
    campaign_type: 'activity_confirmation',
    period_start: dayAt(-64),
    period_end: dayAt(0),
    expires_at: at(6),
    answer_url: '#',
    incomplete_meetings_count: null,
    pending_count: 1,
  },
  ...overrides,
});

const followedRow: InstitutionActivityInsight = {
  id: 'inst-2',
  name: 'VU Senatas',
  is_active: true,
  tracks_periodicity: true,
  governance_scope: InstitutionScope.University,
  status: 'healthy',
  effective_days_since_activity: 12,
  can_record: false,
  is_followed: true,
};

const emptyRequests: HomePendingRequests = { items: [], total: 0 };
const emptyInstitutions: HomeInstitutions = { items: [], followedTotal: 0, requestsTotal: 0 };

const newMember = {
  pendingInstitutionRequests: emptyRequests,
  homeInstitutions: emptyInstitutions,
  actionWindowLaunch: null,
  taskStats: { total: 0, overdue: 0, dueSoon: 0 },
  upcomingTasks: [],
  upcomingMeetings: [],
  upcomingMeetingsTotal: 0,
  heroImage: null,
  upcomingCalendarEvents: [],
  latestNews: [],
  recentlyEdited: [],
  registrationForms: [],
  reservationDraft: null,
};

const baseSiteContent = () => ({
  upcomingCalendarEvents: [
    {
      id: 1,
      title: 'Pirmakursių stovykla',
      date: at(8),
      end_date: at(10),
      is_all_day: true,
      public_url: '#',
    },
    {
      id: 2,
      title: 'Atstovų mokymai',
      date: at(15),
      end_date: null,
      is_all_day: false,
      public_url: '#',
    },
  ],
  latestNews: [
    {
      id: 1,
      title: 'Prasideda socialinių stipendijų prašymų teikimas',
      permalink: 'stipendijos',
      lang: 'lt',
      publish_time: at(-2),
      image: leadPhoto,
      public_url: '#',
    },
    {
      id: 2,
      title: 'Renkami studentų atstovai fakultetų tarybose',
      permalink: 'atstovai',
      lang: 'lt',
      publish_time: at(-9),
      image: null,
      public_url: '#',
    },
  ],
  recentlyEdited: [
    {
      type: 'meeting',
      id: 'meeting-1',
      title: 'MIF tarybos posėdis',
      href: '/mano/meetings/meeting-1',
      changed_at: at(-0.1),
    },
    {
      type: 'institution',
      id: 'inst-1',
      title: 'MIF taryba',
      href: '/mano/institutions/inst-1',
      governance_scope: InstitutionScope.University,
      changed_at: at(-2),
    },
  ],
});

const busyMember = () => {
  const request = pendingRequestRow();
  const attention = institutionsNeedingAttention.map((row, index) => ({
    ...row,
    id: `inst-own-${index + 1}`,
    name: index === 0 ? 'Programų sistemų SPK' : row.name,
    can_record: true,
    is_followed: index === 0,
  }));

  return {
    ...newMember,
    ...baseSiteContent(),
    pendingInstitutionRequests: { items: [request], total: 1 },
    homeInstitutions: {
      items: [request, ...attention, followedRow],
      followedTotal: 2,
      requestsTotal: 1,
    },
    taskStats: { total: 5, overdue: 1, dueSoon: 2 },
    upcomingTasks: homeTasks,
    upcomingMeetings: [
      {
        id: 'meeting-3',
        title: 'VU SA MIF posėdis',
        start_time: at(5),
        institution_name: 'VU SA MIF',
        institution_id: 'inst-8',
        tenant_id: 3,
        institution_is_active: true,
        is_followed: false,
      },
      {
        id: 'meeting-4',
        title: 'VU Senato posėdis',
        start_time: at(11),
        institution_name: 'VU Senatas',
        institution_id: 'inst-2',
        tenant_id: 1,
        institution_is_active: true,
        is_followed: true,
      },
    ],
    upcomingMeetingsTotal: 2,
    heroImage: { url: '/images/placeholders/foto1.jpg', srcset: null, focalPoint: null },
    reservationDraft: {
      name: 'Pirmakursių stovykla',
      count: 3,
      start_time: Date.parse(at(8)),
      end_time: Date.parse(at(10)),
    },
  };
};

const propsForScenario = (scenario: Scenario) => {
  if (scenario === 'new') return newMember;

  const busy = busyMember();

  if (scenario === 'overdue') {
    const multiRequest = pendingRequestRow({
      id: 'inst-req-multi',
      name: 'MIF taryba',
      is_followed: true,
      activity_request: {
        id: 'request-old',
        campaign_type: 'activity_confirmation',
        period_start: dayAt(-90),
        period_end: dayAt(-45),
        expires_at: at(3),
        answer_url: '#',
        incomplete_meetings_count: null,
        pending_count: 3,
      },
    });
    const overdueRows: InstitutionActivityInsight[] = [
      {
        ...institutionsNeedingAttention[0]!,
        id: 'inst-ov-1',
        name: 'Informatikos SPK',
        effective_days_since_activity: 64,
        can_record: true,
        is_followed: false,
      },
      {
        ...institutionsNeedingAttention[0]!,
        id: 'inst-ov-2',
        name: 'Programų sistemų SPK',
        effective_days_since_activity: 52,
        can_record: true,
        is_followed: true,
      },
      {
        ...institutionsNeedingAttention[0]!,
        id: 'inst-ov-3',
        name: 'Matematikos SPK',
        effective_days_since_activity: 41,
        can_record: true,
        is_followed: false,
      },
      {
        ...institutionsNeedingAttention[1]!,
        id: 'inst-ap-1',
        name: 'Duomenų mokslo SPK',
        effective_days_since_activity: 26,
        can_record: true,
        is_followed: false,
      },
    ];

    return {
      ...busy,
      pendingInstitutionRequests: { items: [multiRequest], total: 3 },
      homeInstitutions: {
        items: [multiRequest, ...overdueRows],
        followedTotal: 4,
        requestsTotal: 3,
      },
    };
  }

  if (scenario === 'manyMeetings') {
    const upcomingMeetings = [
      {
        id: 'm-1',
        title: 'MIF tarybos posėdis',
        start_time: at(2),
        institution_name: 'MIF taryba',
        institution_id: 'inst-1',
        tenant_id: 3,
        institution_is_active: true,
        is_followed: false,
      },
      {
        id: 'm-2',
        title: 'VU Senato posėdis',
        start_time: at(4),
        institution_name: 'VU Senatas',
        institution_id: 'inst-2',
        tenant_id: 1,
        institution_is_active: true,
        is_followed: true,
      },
      {
        id: 'm-3',
        title: 'Informatikos SPK posėdis',
        start_time: at(7),
        institution_name: 'Informatikos SPK',
        institution_id: 'inst-3',
        tenant_id: 3,
        institution_is_active: true,
        is_followed: false,
      },
      {
        id: 'm-4',
        title: 'Studijų komiteto posėdis',
        start_time: at(12),
        institution_name: 'VU Senato studijų komitetas',
        institution_id: 'inst-4',
        tenant_id: 1,
        institution_is_active: true,
        is_followed: true,
      },
      {
        id: 'm-5',
        title: 'VU SA Parlamento posėdis',
        start_time: at(18),
        institution_name: 'VU SA Parlamentas',
        institution_id: 'inst-5',
        tenant_id: 1,
        institution_is_active: true,
        is_followed: false,
      },
      {
        id: 'm-6',
        title: 'Ginčų nagrinėjimo komisijos posėdis',
        start_time: at(25),
        institution_name: 'Ginčų nagrinėjimo komisija',
        institution_id: 'inst-6',
        tenant_id: 3,
        institution_is_active: true,
        is_followed: false,
      },
    ];

    return { ...busy, upcomingMeetings, upcomingMeetingsTotal: 9 };
  }

  if (scenario === 'coordinator') {
    return {
      ...busy,
      registrationForms: [
        { key: 'member' as const, href: '/mano/forms/1' },
        { key: 'student_rep' as const, href: '/mano/forms/2' },
      ],
    };
  }

  if (scenario === 'noRepresentation') {
    return {
      ...newMember,
      ...baseSiteContent(),
      taskStats: { total: 2, overdue: 0, dueSoon: 1 },
      upcomingTasks: homeTasks.slice(1, 3),
      heroImage: { url: '/images/placeholders/foto1.jpg', srcset: null, focalPoint: null },
      recentlyEdited: [
        {
          type: 'news',
          id: 'news-1',
          title: 'Socialinių stipendijų tvarka',
          href: '/mano/news/news-1/edit',
          changed_at: at(-0.3),
        },
        {
          type: 'reservation',
          id: 'res-1',
          title: 'Pirmakursių stovyklos įranga',
          href: '/mano/reservations/res-1',
          changed_at: at(-2),
        },
      ],
    };
  }

  if (scenario === 'longNames') {
    const longRequest = pendingRequestRow({
      id: 'inst-long-1',
      name: 'Vilniaus universiteto Matematikos ir informatikos fakulteto Taikomosios matematikos ir duomenų mokslo studijų programų komitetas',
      is_followed: true,
      activity_request: {
        id: 'req-long',
        campaign_type: 'activity_confirmation',
        period_start: dayAt(-64),
        period_end: dayAt(0),
        expires_at: at(6),
        answer_url: '#',
        incomplete_meetings_count: null,
        pending_count: 2,
      },
    });

    return {
      ...busy,
      pendingInstitutionRequests: { items: [longRequest], total: 2 },
      homeInstitutions: {
        items: [
          longRequest,
          {
            ...institutionsNeedingAttention[0]!,
            id: 'inst-long-2',
            name: 'Vilniaus universiteto Studentų atstovybės Centrinio biuro Akademinio proceso ir kokybės užtikrinimo komisija',
            can_record: true,
            is_followed: true,
          },
        ],
        followedTotal: 2,
        requestsTotal: 2,
      },
      upcomingTasks: [
        {
          ...homeTasks[0]!,
          name: 'Užpildyti neeilinio jungtinio fakulteto tarybos ir studijų programų komitetų posėdžio darbotvarkę ir balsavimų rezultatus',
          taskable: {
            id: 'm-long',
            name: 'Matematikos ir informatikos fakulteto tarybos neeilinis posėdis',
          },
        },
      ],
      upcomingMeetings: [
        {
          id: 'm-long',
          title:
            'Vilniaus universiteto Matematikos ir informatikos fakulteto tarybos neeilinis jungtinis posėdis',
          start_time: at(3),
          institution_name: 'Vilniaus universiteto Matematikos ir informatikos fakulteto taryba',
          institution_id: 'inst-long-1',
          tenant_id: 3,
          institution_is_active: true,
          is_followed: true,
        },
      ],
      upcomingMeetingsTotal: 1,
    };
  }

  return busy;
};

const { auth } = usePage().props as unknown as {
  auth: { user: Record<string, unknown>; can: Record<string, Record<string, boolean>> };
};
const nonRepWorkspaces = everyWorkspace.filter(({ key }) =>
  ['pradzia', 'rezervacijos', 'svetaine'].includes(key),
);

/** What a signed-in member sees on Pradžia: tasks, unified institutions, upcoming meetings, quick actions and site updates. */
const meta = preview.type<{ args: { scenario: Scenario } }>().meta({
  ...adminPage({
    routeName: 'dashboard',
    apiRoutes: actionWindowRoutes,
    pageProps: { adminNavigation: { workspaces: representativeWorkspaces } },
  }),
  title: 'Admin/Home and account/Home page',
  component: ShowAdminHome as Component,
  globals: { surface: 'admin' },
  argTypes: {
    scenario: {
      control: 'select',
      options: [
        'busy',
        'overdue',
        'manyMeetings',
        'coordinator',
        'noRepresentation',
        'longNames',
        'new',
      ],
    },
  },
  args: { scenario: 'busy' },
  render: renderPage<{ scenario: Scenario }>(ShowAdminHome, {
    props: ({ scenario }) => propsForScenario(scenario),
  }),
});

export default meta;

export const Busy = meta.story();

export const SeveralOverdue = meta.story({ args: { scenario: 'overdue' } });

export const ManyMeetings = meta.story({ args: { scenario: 'manyMeetings' } });

export const Coordinator = meta.story({
  args: { scenario: 'coordinator' },
  parameters: { pageProps: { adminNavigation: { workspaces: everyWorkspace } } },
});

export const NoRepresentation = meta.story({
  args: { scenario: 'noRepresentation' },
  parameters: {
    pageProps: {
      adminNavigation: { workspaces: nonRepWorkspaces },
      auth: { ...auth, can: { ...auth.can, create: { ...auth.can.create, meeting: false } } },
    },
  },
});

export const NewMember = meta.story({ args: { scenario: 'new' } });

export const BusyPhone = meta.story({ ...phoneStory });

export const LongNames = meta.story({ args: { scenario: 'longNames' }, tags: ['variant'] });

export const Loading = meta.story({
  parameters: { inertia: { deferred: true } },
  tags: ['variant'],
});

const highPhoto = {
  pageProps: { auth: { ...auth, user: { ...auth.user, ui_preferences: { hero_height: 'high' } } } },
};

export const HighPhoto = meta.story({ parameters: highPhoto, tags: ['variant'] });

export const HighPhotoPhone = meta.story({
  ...phoneStory,
  parameters: highPhoto,
  tags: ['variant'],
});
