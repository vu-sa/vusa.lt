import { expect, screen, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { handoffCase, pendingForCentral } from '@/mocks/agendaHandoffFixtures';
import { multiSearchRoutes } from '@/mocks/apiFixtures';
import { inDocsFrame } from '@/mocks/overlayStory';
import { phoneStory } from '@/mocks/phoneStory';
import {
  at,
  dayAt,
  duties,
  duty,
  filesOf,
  pastMembers,
  people,
  problems,
  tasksOf,
} from '@/Pages/Admin/recordPageFixtures';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import {
  InstitutionActivityAnswer,
  InstitutionActivityCampaign,
  InstitutionActivityStatus,
  InstitutionRelationKind,
  InstitutionScope,
  MeetingType,
} from '@/Types/enums';
import type {
  InstitutionActivityData,
  InstitutionHistory,
  InstitutionHistoryItem,
  InstitutionLinkRow,
  InstitutionManagement,
  InstitutionOverviewData,
  InstitutionPageData,
  InstitutionPageMeeting,
  InstitutionPageRelatedInstitution,
  InstitutionSecretary,
  ShowInstitutionPageProps,
} from '@/Types/ShowInstitutionPage';

import ShowInstitution from './ShowInstitution.vue';

const ID = 'institution-1';

const managers = (count: number): InstitutionPageData['managers'] =>
  people(count).map((person) => ({
    ...person,
    pivot: { id: `term-${person.id}`, start_date: dayAt(-200), end_date: null },
  }));

const secretaries: InstitutionSecretary[] = people(5)
  .slice(3)
  .map(({ id, name, profile_photo_path }) => ({
    id,
    name,
    email: 'sekretore@vusa.lt',
    profile_photo_path,
  }));

const meeting = (
  id: number,
  offset: number,
  overrides: Partial<InstitutionPageMeeting> = {},
): InstitutionPageMeeting => ({
  id: `meeting-${id}`,
  title: 'VU FsF Tarybos posėdis',
  start_time: at(offset),
  type: MeetingType.InPerson,
  agenda_items_count: 5,
  vote_matches: 3,
  vote_mismatches: 0,
  incomplete_vote_data: 0,
  has_protocol: true,
  has_report: false,
  can_discard: false,
  ...overrides,
});

const recentMeetings = [
  meeting(1, -8),
  meeting(2, -40, { vote_mismatches: 2, vote_matches: 1 }),
  meeting(3, -75, { type: MeetingType.Email, incomplete_vote_data: 2, has_protocol: false }),
];

const activity = (
  status: InstitutionActivityStatus,
  overrides: Partial<InstitutionActivityData> = {},
): InstitutionActivityData => ({
  status,
  requires_action: false,
  priority: 0,
  periodicity_days: 30,
  effective_days_since_activity: 8,
  progress_percentage: 27,
  last_activity_type: 'meeting',
  last_activity_at: at(-8),
  last_meeting_at: at(-8),
  next_meeting_at: null,
  active_check_in_until: null,
  last_completed_check_in_at: null,
  ...overrides,
});

const related = (
  id: number,
  name: string,
  overrides: Partial<InstitutionPageRelatedInstitution> = {},
): InstitutionPageRelatedInstitution => ({
  id: `related-${id}`,
  name,
  is_active: true,
  direction: 'outgoing',
  via: 'direct',
  kind: InstitutionRelationKind.Oversees,
  kind_label: 'Prižiūri',
  cross_tenant: false,
  authorized: true,
  ...overrides,
});

const relatedInstitutions = [
  related(1, 'VU FsF Studijų programų komitetas'),
  related(2, 'VU Senatas', {
    direction: 'incoming',
    via: 'type',
    kind: InstitutionRelationKind.ApprovesComposition,
    kind_label: 'Tvirtina sudėtį',
    cross_tenant: true,
    authorized: false,
  }),
  related(3, 'VU FsF Absolventų klubas', {
    direction: 'mutual',
    kind: InstitutionRelationKind.Cooperates,
    kind_label: 'Bendradarbiauja',
    is_active: false,
  }),
];

const institutionLinks: InstitutionLinkRow[] = relatedInstitutions
  .filter((row) => row.via === 'direct')
  .map((row, index) => ({
    id: index + 1,
    created_at: at(-100),
    updated_at: at(-100),
    other: { id: row.id, name: row.name, is_active: row.is_active },
    direction: 'outgoing',
    kind: row.kind,
    kind_label: row.kind_label,
    mutual: row.direction === 'mutual',
  }));

const request = (
  id: number,
  overrides: Partial<InstitutionHistoryItem>,
): InstitutionHistoryItem => ({
  id: `request-${id}`,
  campaign_type: InstitutionActivityCampaign.ActivityConfirmation,
  requester: 'Ona Onaitė',
  automatic: false,
  recipient: 'Jonas Jonaitis',
  period_start: dayAt(-60),
  period_end: dayAt(-30),
  legacy: false,
  note: null,
  answer: null,
  created_at: at(-12),
  answered_at: null,
  resolved_at: null,
  expires_at: at(10),
  resolution_source: null,
  resolved_by: null,
  status: 'pending',
  meetings: [],
  check_ins: [],
  ...overrides,
});

const activityRequests: InstitutionHistory = {
  data: [
    {
      id: 'batch-1',
      campaigns: {
        [InstitutionActivityCampaign.ActivityConfirmation]: [
          request(1, {}),
          request(2, {
            recipient: 'Petras Petraitis',
            status: 'answered',
            answer: InstitutionActivityAnswer.NotMet,
            answered_at: at(-10),
          }),
        ],
      },
    },
    {
      id: 'batch-2',
      campaigns: {
        [InstitutionActivityCampaign.ActivityConfirmation]: [
          request(3, {
            automatic: true,
            requester: null,
            status: 'expired',
            created_at: at(-80),
            expires_at: at(-50),
          }),
        ],
      },
    },
  ],
  next_page: null,
};

const cadence = (id: number, offset: number) => ({
  id: `cadence-${id}`,
  start_date: dayAt(offset),
  end_date: dayAt(offset + 365),
  label: id === 1 ? '2026–2027' : '2025–2026',
});

const management: InstitutionManagement = {
  cadenceStarts: [
    {
      id: 'start-1',
      cadence_id: 'cadence-1',
      date: dayAt(-220),
      has_meeting: false,
      start_meeting: null,
    },
  ],
  globalCadences: [cadence(1, -150), cadence(2, -515)],
  cadenceFollowers: {
    institutions: [],
    duties: [{ id: 'duty-9', name: 'Pirmininkas', context: 'VU SA MIF', can_update: true }],
  },
  cadenceInstitution: null,
  secretaryRosters: [
    {
      cadence_id: 'cadence-1',
      label: '2026–2027',
      start_date: dayAt(-150),
      end_date: dayAt(215),
      is_global: true,
      is_current: true,
      is_past: false,
      secretaries,
    },
    {
      cadence_id: 'cadence-2',
      label: '2025–2026',
      start_date: dayAt(-515),
      end_date: dayAt(-150),
      is_global: true,
      is_current: false,
      is_past: true,
      secretaries: [],
    },
  ],
  studyPrograms: [],
};

interface Scenario {
  label: string;
  institution?: Partial<InstitutionPageData>;
  overview?: Partial<InstitutionOverviewData>;
  page?: Partial<ShowInstitutionPageProps>;
}

const status = (
  label: string,
  value: InstitutionActivityStatus,
  overrides: Partial<InstitutionActivityData> = {},
): Scenario => ({ label, overview: { activity_status: activity(value, overrides) } });

const upcoming = meeting(9, 6, { agenda_items_count: 0, vote_matches: 0, has_protocol: false });

const scenarios: Record<string, Scenario> = {
  healthy: { label: 'Active' },
  approaching: status('Approaching', InstitutionActivityStatus.Approaching, {
    effective_days_since_activity: 26,
    progress_percentage: 87,
    last_meeting_at: at(-26),
  }),
  overdue: status('Overdue', InstitutionActivityStatus.Overdue, {
    requires_action: true,
    effective_days_since_activity: 62,
    progress_percentage: 207,
    last_meeting_at: at(-62),
  }),
  no_activity: {
    ...status('No activity', InstitutionActivityStatus.NoActivity, {
      requires_action: true,
      last_activity_type: null,
      last_activity_at: null,
      last_meeting_at: null,
      effective_days_since_activity: null,
    }),
    institution: { meetings_count: 0 },
  },
  upcoming: {
    ...status('Upcoming meeting', InstitutionActivityStatus.CoveredByUpcomingMeeting, {
      next_meeting_at: at(6),
    }),
    page: { upcomingMeeting: upcoming },
  },
  check_in: status('Active check-in', InstitutionActivityStatus.CoveredByCheckIn, {
    active_check_in_until: at(20),
  }),
  upcoming_and_check_in: {
    ...status('Upcoming meeting and check-in', InstitutionActivityStatus.CoveredByUpcomingMeeting, {
      next_meeting_at: at(6),
      active_check_in_until: at(20),
    }),
    page: { upcomingMeeting: upcoming },
  },
  recent_check_in: status('Recent check-in', InstitutionActivityStatus.RecentCheckIn, {
    last_activity_type: 'check_in',
    last_completed_check_in_at: at(-5),
  }),
  archived: {
    label: 'Archived',
    institution: { is_active: false, archived_at: at(-120), managers: [] },
    page: {
      duties: duties.map((item) => ({
        ...item,
        is_active: false,
        current_users: [],
        upcoming_users: [],
        last_members: [
          {
            id: 'user-90',
            name: 'Rokas Urbonas',
            profile_photo_path: null,
            profile_photo_focal_point: null,
            end_date: '2024-11-04',
          },
        ],
      })),
      can: {
        update: false,
        delete: false,
        unarchive: true,
        recordMeeting: false,
        reportActivity: false,
        askAboutActivity: false,
        createProblem: false,
        createDuty: false,
        manageLinks: false,
      },
    },
  },
  not_public: { label: 'Not shown publicly', institution: { is_public: false } },
  withheld: {
    label: 'Status withheld',
    overview: { activity_status: null, recentMeetings: [], meetings_hidden: true },
    institution: { has_public_meetings: false },
  },
  vusa: {
    label: 'VU SA body',
    institution: { name: 'VU SA Parlamentas', governance_scope: InstitutionScope.Vusa, types: [] },
  },
  national: {
    label: 'National body',
    institution: { name: 'Studentų sąjungų taryba', governance_scope: InstitutionScope.National },
  },
  international: {
    label: 'International body',
    institution: {
      name: 'Europos studentų sąjunga',
      governance_scope: InstitutionScope.International,
    },
  },
  described: {
    label: 'Described, with secretaries',
    institution: {
      description:
        '<p>Fakulteto taryba svarsto studijų, mokslo ir veiklos klausimus, tvirtina studijų programas ir renka komitetus. Posėdžiai vyksta kas mėnesį.</p>',
      managers: managers(4),
      secretaries,
    },
  },
  one_manager: { label: 'One coordinator', institution: { managers: managers(1) } },
  no_managers: { label: 'No coordinators', institution: { managers: [] } },
  no_meetings: {
    label: 'No meetings yet',
    institution: { meetings_count: 0 },
    overview: {
      recentMeetings: [],
      activity_status: activity(InstitutionActivityStatus.NoActivity, {
        requires_action: true,
        last_activity_type: null,
        last_activity_at: null,
        last_meeting_at: null,
        effective_days_since_activity: null,
      }),
    },
  },
  one_meeting: {
    label: 'One meeting',
    institution: { meetings_count: 1 },
    overview: { recentMeetings: recentMeetings.slice(0, 1) },
  },
  no_duties: {
    label: 'No duties',
    institution: { duties_count: 0 },
    page: { duties: [], overviewDuties: [] },
  },
  handover: {
    label: 'Next holders are already assigned',
    page: {
      duties: duties.map((item, index) => ({
        ...item,
        upcoming_users:
          index === 0 || index === 3
            ? people(index + 1)
                .slice(-1)
                .map((person) => ({
                  ...person,
                  pivot: { id: `next-${person.id}`, start_date: dayAt(20), end_date: null },
                }))
            : [],
      })),
    },
  },
  many_duties: {
    label: 'More duties than the overview shows',
    institution: { duties_count: 9 },
    page: {
      duties: [
        ...duties,
        ...Array.from({ length: 5 }, (_, index) =>
          duty(index + 5, `Komiteto narys (${index + 1} grupė)`, 2, index % 3, index),
        ),
      ],
    },
  },
  connected: {
    label: 'Links, files and problems',
    institution: {
      related_institutions_count: 3,
      problems_count: 3,
      has_files: true,
      files_count: 3,
    },
    page: {
      relatedInstitutions,
      institutionLinks,
      problems: problems as ShowInstitutionPageProps['problems'],
      files: filesOf({ type: 'Institution', id: ID }),
    },
  },
  waiting: {
    label: 'Agenda items waiting',
    institution: {
      name: handoffCase.central.name,
      types: [{ id: 2, title: 'Priėmimo-atestacijos komisija' }] as InstitutionPageData['types'],
      tenant: { id: 2, shortname: 'VU SA' },
      meetings_count: 0,
    },
    page: { pendingAgendaItems: pendingForCentral({ dismissed: [] }) },
  },
  reorganised: {
    label: 'Took over from two institutions',
    page: {
      successions: [
        {
          kind: 'took_over',
          date: '2024-11-05',
          institutions: [
            {
              id: 'institution-8',
              link_id: 1,
              name: 'Chemijos studijų programos komitetas',
              is_active: false,
            },
            {
              id: 'institution-9',
              link_id: 2,
              name: 'Nanomedžiagų chemijos studijų programos komitetas',
              is_active: false,
            },
          ],
        },
      ],
    },
  },
  no_folder: { label: 'No upload folder', institution: { sharepointPath: null } },
  requests: {
    label: 'Activity requests',
    page: { canViewActivityRequests: true, activityRequests },
  },
  no_requests: {
    label: 'No activity requests',
    page: { canViewActivityRequests: true, activityRequests: { data: [], next_page: null } },
  },
  followed: {
    label: 'Followed',
    page: { subscription: { is_followed: true, is_duty_based: false } },
  },
  member: {
    label: 'Own institution',
    page: { isOwn: true, subscription: { is_followed: true, is_duty_based: true } },
  },
  other: { label: "Someone else's institution, may edit", page: { isOwn: false } },
  no_type: { label: 'No type', institution: { types: [] } },
  many_managers: { label: 'Six coordinators', institution: { managers: managers(6) } },
  members_only: {
    label: 'May only record activity',
    page: {
      can: {
        update: false,
        delete: false,
        unarchive: false,
        recordMeeting: true,
        reportActivity: true,
        askAboutActivity: false,
        createProblem: true,
        createDuty: false,
        manageLinks: false,
      },
    },
  },
};

const searchableMeetings = recentMeetings.map((entry) => ({
  id: entry.id,
  title: entry.title,
  start_time: Math.floor(Date.parse(entry.start_time) / 1000),
  type: entry.type,
  institution_ids: [ID],
  institution_names: ['VU FsF Taryba'],
  institution_name_lt: 'VU FsF Taryba',
  tenant_shortname: 'VU SA FsF',
  tenant_shortnames: ['VU SA FsF'],
  year: entry.start_time.slice(0, 4),
  completion_status: entry.incomplete_vote_data ? 'incomplete' : 'complete',
  vote_alignment_status: entry.vote_mismatches ? 'mixed' : 'all_match',
  agenda_items_count: entry.agenda_items_count,
  outcome_aligned: entry.vote_matches,
  outcome_misaligned: entry.vote_mismatches,
  has_protocol: entry.has_protocol,
  has_report: entry.has_report,
}));

/**
 * Staff and representatives open this admin record to review one institution's meetings, duties, work and relationships.
 * Use the public institution page for published contacts and meetings.
 */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowInstitution, {
    states: Object.fromEntries(Object.entries(scenarios).map(([key, { label }]) => [key, label])),
    tabs: [
      'duties',
      'meetings',
      'tasks',
      'problems',
      'related',
      'files',
      'activityRequests',
      'terms',
      'comments',
    ],
    apiRoutes: (args) =>
      multiSearchRoutes({
        meetings:
          scenarios[args.state]?.institution?.meetings_count === 0 ? [] : searchableMeetings,
      }),
    props: (args, title) => {
      const scenario = scenarios[args.state] ?? { label: '' };
      const editor = isEditor(args);
      const allDuties = scenario.page?.duties ?? duties;
      const currentUsers = people(8);

      return {
        institution: {
          id: ID,
          name: title('VU FsF Taryba'),
          is_active: true,
          archived_at: null,
          is_public: true,
          description: null,
          types: [{ id: 1, title: 'Taryba' }],
          managers: managers(2),
          secretaries: [],
          sharepointPath: '/Institucijos/1',
          sharepointFolderUrl: null,
          has_files: false,
          files_count: 0,
          has_public_meetings: true,
          governance_scope: InstitutionScope.University,
          duties_count: allDuties.length,
          meetings_count: 51,
          problems_count: 0,
          related_institutions_count: 0,
          tenant: { id: 1, shortname: 'VU SA FsF' },
          ...scenario.institution,
          ...(args.longTitle ? { name: title('') } : {}),
        },
        overview: {
          activity_status: activity(InstitutionActivityStatus.Healthy),
          current_users: currentUsers,
          recentMeetings: scenario.institution?.meetings_count === 0 ? [] : recentMeetings,
          meetings_count: scenario.institution?.meetings_count ?? 51,
          meetings_hidden: false,
          ...scenario.overview,
        },
        canViewActivityRequests: false,
        incompleteTasksCount: 3,
        pastMembers,
        trashedDuties: [],
        relationKinds: Object.values(InstitutionRelationKind).map((value) => ({
          value,
          label: value,
        })),
        duties: allDuties,
        overviewDuties: allDuties.slice(0, 4),
        tasks: tasksOf({ id: ID, name: 'VU FsF Taryba', type: 'App\\Models\\Institution' }),
        problems: [],
        files: [],
        relatedInstitutions: [],
        institutionLinks: [],
        management,
        subscription: { is_followed: false, is_duty_based: false },
        ...scenario.page,
        can: editor
          ? (scenario.page?.can ?? {
              update: true,
              delete: true,
              unarchive: false,
              recordMeeting: true,
              reportActivity: true,
              askAboutActivity: true,
              createProblem: true,
              createDuty: true,
              mergeDuties: true,
              manageLinks: true,
            })
          : {
              update: false,
              delete: false,
              unarchive: false,
              recordMeeting: false,
              reportActivity: false,
              askAboutActivity: false,
              createProblem: false,
              createDuty: false,
              manageLinks: false,
            },
        readOnly: !editor,
        isOwn: editor && (scenario.page?.isOwn ?? true),
      };
    },
  }),
  title: 'Admin/Institutions/Institution',
  component: ShowInstitution,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

const TABLET = { viewport: { value: 'tablet', isRotated: false } };

export const Active = meta.story();

export const ActivePhone = meta.story({ ...phoneStory });

export const ActiveTablet = meta.story({ tags: ['variant'], globals: TABLET });

export const Approaching = meta.story({ tags: ['variant'], args: { state: 'approaching' } });

export const Overdue = meta.story({ args: { state: 'overdue' } });

export const NoActivity = meta.story({ tags: ['variant'], args: { state: 'no_activity' } });

export const UpcomingMeeting = meta.story({ tags: ['variant'], args: { state: 'upcoming' } });

export const ActiveCheckIn = meta.story({ tags: ['variant'], args: { state: 'check_in' } });

/** The longest status detail. */
export const UpcomingAndCheckIn = meta.story({
  tags: ['variant'],
  args: { state: 'upcoming_and_check_in' },
});

export const RecentCheckIn = meta.story({ tags: ['variant'], args: { state: 'recent_check_in' } });

/** Read-only until someone brings it back. */
export const Archived = meta.story({ tags: ['variant'], args: { state: 'archived' } });

export const ArchivedPhone = meta.story({
  args: { state: 'archived' },
  ...phoneStory,
  tags: ['variant'],
});

export const NotShownPublicly = meta.story({ tags: ['variant'], args: { state: 'not_public' } });

export const StatusWithheld = meta.story({
  tags: ['variant'],
  args: { state: 'withheld', access: 'reader' },
});

export const VusaBody = meta.story({ args: { state: 'vusa' } });

export const NationalBody = meta.story({ tags: ['variant'], args: { state: 'national' } });

export const InternationalBody = meta.story({
  tags: ['variant'],
  args: { state: 'international' },
});

export const WithDescriptionAndSecretaries = meta.story({
  tags: ['variant'],
  args: { state: 'described' },
});

export const WithDescriptionAndSecretariesPhone = meta.story({
  args: { state: 'described' },
  ...phoneStory,
  tags: ['variant'],
});

export const OneCoordinator = meta.story({ tags: ['variant'], args: { state: 'one_manager' } });

export const ManyCoordinators = meta.story({ tags: ['variant'], args: { state: 'many_managers' } });

export const NoCoordinators = meta.story({ tags: ['variant'], args: { state: 'no_managers' } });

export const NoMeetings = meta.story({ tags: ['variant'], args: { state: 'no_meetings' } });

export const OneMeeting = meta.story({ tags: ['variant'], args: { state: 'one_meeting' } });

export const NoDuties = meta.story({ tags: ['variant'], args: { state: 'no_duties' } });

export const Handover = meta.story({ tags: ['variant'], args: { state: 'handover' } });

export const HandoverPhone = meta.story({
  args: { state: 'handover' },
  ...phoneStory,
  tags: ['variant'],
});

export const ManyDuties = meta.story({ tags: ['variant'], args: { state: 'many_duties' } });

/** No "+ Pridėti ryšį": the tab is there once links are. */
export const Connected = meta.story({ tags: ['variant'], args: { state: 'connected' } });

export const Reorganised = meta.story({ tags: ['variant'], args: { state: 'reorganised' } });

/** Removing says what changes before it happens. */
export const UnlinkPreviousInstitution = meta.story({
  tags: ['variant'],
  args: { state: 'reorganised' },
  play: async ({ canvas, userEvent }) => {
    await userEvent.click(
      await canvas.findByRole('button', {
        name: 'Pašalinti iš istorijos: Chemijos studijų programos komitetas',
      }),
    );
    const dialog = await screen.findByRole('alertdialog', {
      name: 'Pašalinti „Chemijos studijų programos komitetas“ iš istorijos?',
    });
    await waitFor(() => expect(dialog).toBeVisible());
  },
});

export const ReorganisedPhone = meta.story({
  args: { state: 'reorganised' },
  ...phoneStory,
  tags: ['variant'],
});

/** Items a faculty commission accepted, waiting for this body's next meeting. */
export const WaitingAgendaItems = meta.story({ tags: ['variant'], args: { state: 'waiting' } });

export const WaitingAgendaItemsPhone = meta.story({
  args: { state: 'waiting' },
  ...phoneStory,
  tags: ['variant'],
});

export const Followed = meta.story({ tags: ['variant'], args: { state: 'followed' } });

export const OwnInstitution = meta.story({ tags: ['variant'], args: { state: 'member' } });

/** Editing leads; recording activity is the icon beside it. */
export const OtherInstitution = meta.story({ tags: ['variant'], args: { state: 'other' } });

/** The eyebrow falls back to the scope's name. */
export const NoType = meta.story({ tags: ['variant'], args: { state: 'no_type' } });

/** Records activity but may not edit, so there is no Edit button or empty Failai. */
export const MayOnlyRecord = meta.story({ tags: ['variant'], args: { state: 'members_only' } });

export const DutiesTab = meta.story({
  tags: ['variant'],
  args: { state: 'many_duties', tab: 'duties' },
});

/** Nobody serves here any more, so the past members are open. */
export const ArchivedDutiesTab = meta.story({
  tags: ['variant'],
  args: { state: 'archived', tab: 'duties' },
});

export const DutiesTabPhone = meta.story({
  args: { state: 'many_duties', tab: 'duties' },
  ...phoneStory,
  tags: ['variant'],
});

export const TasksTab = meta.story({ tags: ['variant'], args: { tab: 'tasks' } });

export const ProblemsTab = meta.story({
  tags: ['variant'],
  args: { state: 'connected', tab: 'problems' },
});

export const RelatedTab = meta.story({ args: { state: 'connected', tab: 'related' } });

export const FilesTab = meta.story({
  tags: ['variant'],
  args: { state: 'connected', tab: 'files' },
});

/** Where the first file is uploaded now. */
export const EmptyFilesTab = meta.story({ tags: ['variant'], args: { tab: 'files' } });

export const NoUploadFolder = meta.story({ tags: ['variant'], args: { state: 'no_folder' } });

export const ActivityRequestsTab = meta.story({
  tags: ['variant'],
  args: { state: 'requests', tab: 'activityRequests' },
});

export const NoActivityRequestsTab = meta.story({
  tags: ['variant'],
  args: { state: 'no_requests', tab: 'activityRequests' },
});

export const TermsTab = meta.story({
  tags: ['variant'],
  args: { state: 'described', tab: 'terms' },
});

export const Reader = meta.story({ args: { access: 'reader' } });

export const LongTitle = meta.story({ tags: ['variant'], args: { longTitle: true } });

export const LongTitlePhone = meta.story({
  args: { longTitle: true },
  ...phoneStory,
  tags: ['variant'],
});

export const CommentsTab = meta.story({
  tags: ['variant'],
  args: { tab: 'comments' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    const add = await canvas.findByRole('button', { name: /pridėti komentarą/i });
    await userEvent.click(add);
    await waitFor(() =>
      expect(canvasElement.querySelector('[data-slot="discussion-panel"]')).toBeVisible(),
    );
  },
});

/** Only a super admin may merge; archived duties get no checkbox. */
export const MergingDuties = meta.story({
  tags: ['variant'],
  args: { tab: 'duties' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await userEvent.click(await canvas.findByRole('button', { name: 'Sujungti pareigybes' }));
    const boxes = await canvas.findAllByRole('checkbox');
    await userEvent.click(boxes[0]!);
    await userEvent.click(boxes[1]!);
    await userEvent.click(canvas.getByRole('button', { name: 'Sujungti · 2' }));

    const dialog = await within(document.body).findByRole('dialog');
    const submit = within(dialog).getByRole('button', { name: 'Sujungti' });
    await expect(submit).toBeDisabled();
    await userEvent.click(dialog.querySelector('[data-merge-target]')!);
    await expect(submit).toBeEnabled();
  },
});
