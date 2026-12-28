import type { Component } from 'vue';

import preview from '#storybook/preview';
import CoordinatorCard from '@/Components/Institutions/CoordinatorCard.vue';
import { at, dayAt } from '@/mocks/adminCollectionFixtures';
import { adminPage, representativeWorkspaces } from '@/mocks/adminPageStory';
import { actionWindowRoutes } from '@/mocks/adminToolFixtures';
import { phoneStory } from '@/mocks/phoneStory';
import { renderPage } from '@/mocks/renderPage';
import { InstitutionScope } from '@/Types/enums';

import ShowAtstovavimas from './ShowAtstovavimas.vue';
import type { AtstovavimasInstitution, AtstovavimasTenantMeeting, AtstovavimasUser } from './types';

type State = 'populated' | 'empty';

const repUser: AtstovavimasUser = {
  id: 'user-1',
  name: 'Ieva Petrauskaitė',
  email: 'ieva.petrauskaite@mif.stud.vu.lt',
  current_or_upcoming_duties: [{ institution_id: 'inst-1' }, { institution_id: 'inst-3' }],
} as AtstovavimasUser;

const institutions: AtstovavimasInstitution[] = [
  {
    id: 'inst-1',
    name: 'MIF taryba',
    tenant_id: 3,
    tenant: { id: 3, shortname: 'VU SA MIF', type: 'padalinys' },
    types: [{ id: 2, title: 'Fakulteto taryba' }],
    governance_scope: InstitutionScope.University,
    is_internal: false,
    tracks_periodicity: true,
    has_public_meetings: true,
    meeting_periodicity_days: 30,
    upcoming_meetings_count: 1,
    incomplete_meetings_count: 1,
    last_meeting_date: at(-48),
    next_meeting_date: at(6),
    last_activity_at: at(-48),
    activity_status: {
      status: 'overdue',
      requires_action: true,
      priority: 3,
      periodicity_days: 30,
      effective_days_since_activity: 48,
      progress_percentage: 160,
      last_activity_type: 'meeting',
      last_activity_at: at(-48),
      last_meeting_at: at(-48),
      next_meeting_at: at(6),
      active_check_in_until: null,
      last_completed_check_in_at: null,
    },
    active_check_in: null,
    check_ins: [],
    membership_periods: [
      {
        user: { id: 'user-1', name: 'Ieva Petrauskaitė', profile_photo_path: null },
        duty_id: 'duty-1',
        start_date: dayAt(-180),
        end_date: dayAt(185),
      },
    ],
    is_secretary: false,
    is_administered: false,
    is_related: false,
    authorized: true,
    can_record: true,
  },
  {
    id: 'inst-3',
    name: 'Informatikos SPK',
    tenant_id: 3,
    tenant: { id: 3, shortname: 'VU SA MIF', type: 'padalinys' },
    types: [{ id: 3, title: 'Studijų programos komitetas' }],
    governance_scope: InstitutionScope.University,
    is_internal: false,
    tracks_periodicity: true,
    has_public_meetings: true,
    meeting_periodicity_days: 60,
    upcoming_meetings_count: 0,
    incomplete_meetings_count: 0,
    last_meeting_date: at(-16),
    next_meeting_date: null,
    last_activity_at: at(-16),
    activity_status: {
      status: 'healthy',
      requires_action: false,
      priority: 0,
      periodicity_days: 60,
      effective_days_since_activity: 16,
      progress_percentage: 27,
      last_activity_type: 'meeting',
      last_activity_at: at(-16),
      last_meeting_at: at(-16),
      next_meeting_at: null,
      active_check_in_until: null,
      last_completed_check_in_at: null,
    },
    active_check_in: null,
    check_ins: [],
    membership_periods: [
      {
        user: { id: 'user-1', name: 'Ieva Petrauskaitė', profile_photo_path: null },
        duty_id: 'duty-2',
        start_date: dayAt(-180),
        end_date: dayAt(185),
      },
    ],
    is_secretary: false,
    is_administered: false,
    is_related: false,
    authorized: true,
    can_record: true,
  },
];

const timelineMeetings: AtstovavimasTenantMeeting[] = [
  {
    id: 'meeting-1',
    title: 'MIF tarybos posėdis',
    start_time: at(-48),
    institution_id: 'inst-1',
    institution: 'MIF taryba',
    completion_status: 'incomplete',
    vote_alignment_status: 'all_match',
    authorized: true,
    agenda_items_count: 3,
    type_slug: 'in-person-meeting',
  },
  {
    id: 'meeting-2',
    title: 'Informatikos SPK posėdis',
    start_time: at(-16),
    institution_id: 'inst-3',
    institution: 'Informatikos SPK',
    completion_status: 'complete',
    vote_alignment_status: 'all_match',
    authorized: true,
    agenda_items_count: 2,
    type_slug: 'remote-meeting',
  },
  {
    id: 'meeting-3',
    title: 'MIF tarybos posėdis',
    start_time: at(6),
    institution_id: 'inst-1',
    institution: 'MIF taryba',
    completion_status: 'no_items',
    vote_alignment_status: null,
    authorized: true,
    agenda_items_count: 0,
    type_slug: 'in-person-meeting',
  },
];

const coordinators = [
  {
    id: 'coord-1',
    name: 'Jonas Kazlauskas',
    email: 'atstovavimas@mif.vusa.lt',
    profile_photo_path: null,
    duty: 'Akademinio proceso koordinatorius',
    pronouns: { lt: 'jis/jo', en: 'he/him' },
    use_original_duty_name: false,
    institutions: ['MIF taryba', 'Informatikos SPK'],
  },
];

const initialMeetingsWindow = { from: dayAt(-120), to: dayAt(60) };
const timelineBounds = { min: dayAt(-365), max: dayAt(180) };

/**
 * Student representatives open this ViSAK overview to see which bodies need attention, review upcoming meetings and inspect their activity timeline.
 * Use the ViSAK statistics page for cross-unit metrics and comparisons.
 */
const meta = preview.type<{ args: { state: State } }>().meta({
  ...adminPage({
    routeName: 'dashboard.atstovavimas',
    pageProps: { adminNavigation: { workspaces: representativeWorkspaces } },
  }),
  title: 'Admin/Statistics/Representation overview',
  component: ShowAtstovavimas as Component,
  subcomponents: { CoordinatorCard },
  globals: { surface: 'admin' },
  argTypes: { state: { control: 'inline-radio', options: ['populated', 'empty'] } },
  args: { state: 'populated' },
  render: renderPage<{ state: State }>(ShowAtstovavimas, {
    props: ({ state }) =>
      state === 'empty'
        ? {
            user: { ...repUser, current_or_upcoming_duties: [] },
            userInstitutions: [],
            ownInstitutionIds: [],
            initialMeetingsWindow,
            timelineBounds,
            mayHaveRelatedInstitutions: false,
            pendingAgendaItems: { items: [], total: 0 },
            canViewTenantOverview: false,
            coordinators: [],
            upcomingMeetings: { items: [], total: 0 },
            followedInstitutions: { items: [], total: 0 },
            activityRequests: [],
          }
        : {
            user: repUser,
            userInstitutions: institutions,
            ownInstitutionIds: ['inst-1', 'inst-3'],
            initialMeetingsWindow,
            timelineBounds,
            mayHaveRelatedInstitutions: true,
            pendingAgendaItems: { items: [], total: 0 },
            canViewTenantOverview: true,
            coordinators,
            upcomingMeetings: {
              items: [
                {
                  id: 'meeting-3',
                  title: 'MIF tarybos posėdis',
                  start_time: at(6),
                  institution_name: 'MIF taryba',
                  institution_id: 'inst-1',
                  tenant_id: 3,
                  institution_is_active: true,
                  is_followed: false,
                },
                {
                  id: 'meeting-4',
                  title: 'VU Senato posėdis',
                  start_time: at(12),
                  institution_name: 'VU Senatas',
                  institution_id: 'inst-2',
                  tenant_id: 1,
                  institution_is_active: true,
                  is_followed: true,
                },
              ],
              total: 2,
            },
            followedInstitutions: {
              items: [
                {
                  id: 'inst-2',
                  name: 'VU Senatas',
                  is_active: true,
                  governance_scope: InstitutionScope.University,
                  activity_status: 'healthy',
                },
              ],
              total: 1,
            },
            activityRequests: [],
          },
    apiRoutes: ({ state }) => ({
      ...actionWindowRoutes,
      'atstovavimas.meetings.agenda': { data: { agenda_items: [], agenda_items_count: 0 } },
      'atstovavimas.meetings': { data: state === 'empty' ? [] : timelineMeetings },
    }),
  }),
});

export default meta;

export const Default = meta.story();
export const Empty = meta.story({ args: { state: 'empty' } });
export const Phone = meta.story({ ...phoneStory });

/** The coordinator card's heading follows the person's gender (from pronouns or name) and turns plural for several. */
export const Coordinators = meta.story({
  parameters: { controls: { disable: true } },
  render: () => ({
    components: { CoordinatorCard },
    setup() {
      const jonas = {
        id: '1',
        name: 'Jonas Jonaitis',
        email: 'jonas@vusa.lt',
        profile_photo_path: null,
        duty: 'Padalinio koordinatorius',
        institutions: ['VU MIF studentų atstovybė'],
      };
      const ona = {
        id: '2',
        name: 'Ona Onaitė',
        email: 'ona@vusa.lt',
        profile_photo_path: null,
        duty: 'Padalinio koordinatorius',
        institutions: ['VU FLF studentų atstovybė'],
      };

      return { jonas, ona };
    },
    template: `
      <div class="mx-auto grid max-w-5xl gap-8 p-6 text-foreground lg:grid-cols-3">
        <CoordinatorCard :coordinators="[jonas]" />
        <CoordinatorCard :coordinators="[ona]" />
        <CoordinatorCard :coordinators="[jonas, ona]" />
      </div>`,
  }),
});
