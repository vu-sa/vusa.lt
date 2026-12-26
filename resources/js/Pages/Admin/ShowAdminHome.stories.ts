import type { Component } from 'vue';

import preview from '#storybook/preview';
import { usePage } from '@/mocks/inertia.storybook';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import { actionWindowRoutes, institutionsNeedingAttention, taskRows } from '@/mocks/adminToolFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';
import type { InstitutionScope } from '@/Types/enums';

import { at, dayAt } from './recordPageFixtures';
import ShowAdminHome from './ShowAdminHome.vue';

type State = 'busy' | 'new';

const newMember = {
  activeActivityRequests: { total: 0, data: [] },
  actionWindowLaunch: null,
  taskStats: { total: 0, overdue: 0, dueSoon: 0 },
  upcomingTasks: [],
  upcomingMeetings: [],
  upcomingMeetingsTotal: 0,
  heroImage: null,
  institutionsNeedingAttention: [],
  upcomingCalendarEvents: [],
  latestNews: [],
  recentlyEdited: [],
  followedInstitutions: { items: [], total: 0 },
  registrationForms: [],
  reservationDraft: null,
};

const busyMember = () => ({
  ...newMember,
  activeActivityRequests: {
    total: 1,
    data: [{ id: 'request-1', institution_name: 'MIF taryba', campaign_type: 'activity_confirmation', period_start: dayAt(-64), period_end: dayAt(0), expires_at: at(6), answer_url: '#', incomplete_meetings_count: null }],
  },
  taskStats: { total: 5, overdue: 1, dueSoon: 2 },
  upcomingTasks: taskRows.slice(0, 3).map(({ id, name, due_date, is_overdue, taskable, taskable_type, taskable_id, action_type }) => ({
    id,
    name,
    due_date,
    has_timed_deadline: false,
    is_overdue,
    taskable_type,
    taskable_id,
    taskable: taskable && { id: String(taskable.id), name: taskable.name },
    action_type,
  })),
  upcomingMeetings: [
    { id: 'meeting-3', title: 'VU SA MIF posėdis', start_time: at(5), institution_name: 'VU SA MIF', institution_id: 'inst-8', tenant_id: 3, institution_is_active: true, is_followed: false },
    { id: 'meeting-4', title: 'VU Senato posėdis', start_time: at(11), institution_name: 'VU Senatas', institution_id: 'inst-2', tenant_id: 1, institution_is_active: true, is_followed: true },
  ],
  upcomingMeetingsTotal: 2,
  heroImage: { url: '/images/placeholders/foto1.jpg', srcset: null, focalPoint: null },
  institutionsNeedingAttention,
  upcomingCalendarEvents: [
    { id: 1, title: 'Pirmakursių stovykla', date: at(8), end_date: at(10), is_all_day: true, public_url: '#' },
    { id: 2, title: 'Atstovų mokymai', date: at(15), end_date: null, is_all_day: false, public_url: '#' },
  ],
  latestNews: [
    { id: 1, title: 'Prasideda socialinių stipendijų prašymų teikimas', permalink: 'stipendijos', lang: 'lt', publish_time: at(-2), image: null, public_url: '#' },
    { id: 2, title: 'Renkami studentų atstovai fakultetų tarybose', permalink: 'atstovai', lang: 'lt', publish_time: at(-9), image: null, public_url: '#' },
  ],
  recentlyEdited: [
    { type: 'meeting', id: 'meeting-1', title: 'MIF tarybos posėdis', href: '/mano/meetings/meeting-1', changed_at: at(-0.1) },
    { type: 'institution', id: 'inst-1', title: 'MIF taryba', href: '/mano/institutions/inst-1', governance_scope: 'vu' as `${InstitutionScope}`, changed_at: at(-2) },
  ],
  followedInstitutions: { items: [{ id: 'inst-2', name: 'VU Senatas', is_active: true, governance_scope: 'vu', activity_status: 'healthy' }], total: 1 },
  reservationDraft: { name: 'Pirmakursių stovykla', count: 3, start_time: Date.parse(at(8)), end_time: Date.parse(at(10)) },
});

/** What a student representative sees after signing in; a new member has nothing waiting yet. */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({ routeName: 'dashboard', apiRoutes: actionWindowRoutes, pageProps: { adminNavigation: { workspaces: representativeWorkspaces } } }),
  title: 'Admin/Home and account/Home page',
  component: ShowAdminHome as Component,
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['busy', 'new'] } },
  args: { state: 'busy' },
  render: renderPage<{ state: State }>(ShowAdminHome, { props: ({ state }) => state === 'busy' ? busyMember() : newMember }),
});

export default meta;

export const Busy = meta.story();

export const NewMember = meta.story({ args: { state: 'new' } });

export const Loading = meta.story({ parameters: { inertia: { deferred: true } } });

const { auth } = usePage().props as unknown as { auth: { user: Record<string, unknown> } };
const highPhoto = { pageProps: { auth: { ...auth, user: { ...auth.user, ui_preferences: { hero_height: 'high' } } } } };

export const HighPhoto = meta.story({ parameters: highPhoto });

export const HighPhotoPhone = meta.story({ ...phoneStory, parameters: highPhoto, tags: ['variant'] });

export const BusyPhone = meta.story({ ...phoneStory });
