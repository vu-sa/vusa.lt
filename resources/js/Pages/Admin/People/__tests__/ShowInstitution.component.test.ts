import { router, usePage, WhenVisible } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach, afterEach } from 'vite-plus/test';
import { defineComponent, h } from 'vue';

import {
  createActionWindowProvider,
  type ActionWindowContext,
} from '@/Composables/useActionWindow';
import { router as mockRouter } from '@/mocks/inertia.mock';
import ShowInstitution from '@/Pages/Admin/People/ShowInstitution.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { InstitutionActivityStatus, InstitutionScope } from '@/Types/enums';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

enableAutoUnmount(afterEach);

beforeEach(() => {
  stubGlobal('route', (name?: string) =>
    name === undefined ? { current: () => false } : `/mocked/${name}`,
  );
});

/** RecordPage is stubbed so the test can read what the page hands it and fire its emits. */
const stubs = {
  RecordPage: {
    name: 'RecordPage',
    props: [
      'title',
      'status',
      'facts',
      'sections',
      'primaryAction',
      'overflowActions',
      'fillActions',
      'statusDetail',
      'statusDetailLink',
      'section',
      'eyebrow',
      'eyebrowSuffix',
      'eyebrowClass',
      'eyebrowSrLabel',
    ],
    emits: ['action', 'update:section'],
    template: `
      <div>
        <h1>{{ title }}</h1>
        <div v-if="status" data-testid="status">{{ status.label }}</div>
        <div data-testid="tabs">{{ sections.map(s => s.value).join('|') }}</div>
        <button v-for="a in fillActions" :key="a.key" :data-testid="'record-fill-action-' + a.key" @click="a.run()">{{ a.label }}</button>
        <div data-testid="facts">{{ facts.map(f => f.key).join('|') }}</div>
        <slot name="alert" />
        <slot name="fact-managers" />
        <button v-if="primaryAction" data-testid="primary" @click="$emit('action', primaryAction.key)">{{ primaryAction.label }}</button>
        <button v-for="a in overflowActions" :key="a.key" :data-testid="'overflow-' + a.key" @click="$emit('action', a.key)">{{ a.label }}</button>
        <slot name="subtitle" />
        <slot name="actions" />
        <template v-for="section in sections" :key="section.value">
          <slot :name="section.value" />
        </template>
        <slot name="activity" />
      </div>
    `,
  },
  InstitutionOverviewSection: {
    name: 'InstitutionOverviewSection',
    props: [
      'institution',
      'overview',
      'duties',
      'canManage',
      'canCreateDuty',
      'canRecordMeeting',
      'meetingsTab',
    ],
    emits: ['navigate-tab', 'assign', 'edit-term', 'record-meeting'],
    template: '<button data-testid="goto-duties" @click="$emit(\'navigate-tab\', \'duties\')" />',
  },
  InstitutionDutiesSection: {
    name: 'InstitutionDutiesSection',
    props: ['duties', 'institutionId', 'canManage'],
    emits: ['assign', 'edit-term'],
    template: '<div data-testid="duties-section" :data-can-manage="canManage" />',
  },
  InstitutionPastMembers: {
    name: 'InstitutionPastMembers',
    props: ['duties', 'open'],
    template: '<div />',
  },
  InstitutionMeetingsCollection: {
    name: 'InstitutionMeetingsCollection',
    props: ['institutionId', 'canRecordMeeting'],
    emits: ['record'],
    template: '<div data-testid="meetings-collection" />',
  },
  UserAvatar: true,
  UsersAvatarGroup: true,
  InstitutionScopeBadge: true,
  CadenceStartsSection: { template: '<div data-testid="cadences" />' },
  SecretariesSection: { template: '<div data-testid="secretaries" />' },
  AssignDutyUserSheet: {
    name: 'AssignDutyUserSheet',
    props: ['open', 'duty', 'dutiable', 'existingTerms', 'delegatedSeatTenants'],
    template: '<div data-testid="assign-sheet" :data-open="open" />',
  },
  AddCheckInDialog: true,
  LinkInstitutionPredecessorSheet: {
    name: 'LinkInstitutionPredecessorSheet',
    props: ['open', 'suggestedDate'],
    template: '<div data-testid="predecessor-sheet" :data-open="open" />',
  },
  RelationshipLinkSheet: {
    name: 'RelationshipLinkSheet',
    props: ['open'],
    template: '<div data-testid="link-sheet" :data-open="open" />',
  },
  ConfirmDialog: true,
  RecordActivity: { template: '<div data-testid="record-activity" />' },
  TaskManager: true,
  FileableFilesPanel: true,
  InstitutionRelationsList: true,
  EmptyState: true,
  InstitutionActivityRequestHistory: true,
  ProblemSummaryList: true,
};

type PageProps = InstanceType<typeof ShowInstitution>['$props'];
type Institution = PageProps['institution'];
type ActivityStatus = NonNullable<PageProps['overview']['activity_status']>;
type WrapperProps = Partial<Institution> & {
  can?: Partial<PageProps['can']>;
  overview?: Partial<Omit<PageProps['overview'], 'activity_status'>> & {
    activity_status?: Partial<ActivityStatus> | null;
  };
  management?: PageProps['management'];
  incompleteTasksCount?: number;
  readOnly?: boolean;
  isOwn?: boolean;
  subscription?: PageProps['subscription'];
  upcomingMeeting?: PageProps['upcomingMeeting'];
  successions?: PageProps['successions'];
  pastMembers?: PageProps['pastMembers'];
};

const baseInstitution: Institution = {
  id: 'inst1',
  name: 'Studentų atstovybė',
  is_active: true,
  archived_at: null,
  is_public: true,
  description: null,
  types: [],
  managers: [],
  secretaries: [],
  sharepointPath: null,
  sharepointFolderUrl: null,
  has_files: true,
  has_public_meetings: false,
  governance_scope: InstitutionScope.University,
  duties_count: 0,
  meetings_count: 0,
  problems_count: 0,
  related_institutions_count: 0,
  tenant: { id: 1, shortname: 'MIF' },
};

const baseActivityStatus: ActivityStatus = {
  status: InstitutionActivityStatus.Healthy,
  requires_action: false,
  priority: 0,
  periodicity_days: 30,
  effective_days_since_activity: null,
  progress_percentage: null,
  last_activity_type: null,
  last_activity_at: null,
  last_meeting_at: null,
  next_meeting_at: null,
  active_check_in_until: null,
  last_completed_check_in_at: null,
};

const manager = (id: string, name: string): Institution['managers'][number] => ({
  id,
  name,
  profile_photo_path: null,
  profile_photo_focal_point: null,
  pivot: { id: `term-${id}`, start_date: '2026-01-01', end_date: null },
});

const institutionType = (title: string): Institution['types'][number] => ({
  id: 1,
  title,
  parent_id: null,
  description: null,
  slug: null,
  extra_attributes: null,
  created_at: null,
  updated_at: null,
  deleted_at: null,
  pivot: { institution_id: 'inst1', institution_type_id: 1 },
});

const createWrapper = (props: WrapperProps = {}) => {
  const {
    can = {},
    overview = {},
    management = null,
    incompleteTasksCount = 0,
    readOnly = false,
    isOwn = true,
    subscription = null,
    upcomingMeeting = null,
    successions = [],
    pastMembers = [],
    ...institution
  } = props;
  const { activity_status, ...overviewFields } = overview;

  return mount(ShowInstitution, {
    props: {
      institution: { ...baseInstitution, ...institution },
      upcomingMeeting,
      overview: {
        activity_status:
          activity_status === null ? null : { ...baseActivityStatus, ...activity_status },
        current_users: [],
        recentMeetings: [],
        meetings_count: 0,
        meetings_hidden: false,
        ...overviewFields,
      },
      can: {
        update: true,
        delete: true,
        unarchive: false,
        recordMeeting: true,
        reportActivity: true,
        askAboutActivity: false,
        createProblem: false,
        manageLinks: false,
        ...can,
      },
      canViewActivityRequests: false,
      incompleteTasksCount,
      trashedDuties: [],
      successions,
      pastMembers,
      relationKinds: [],
      duties: [],
      tasks: [],
      relatedInstitutions: [],
      management,
      readOnly,
      isOwn,
      subscription,
    },
    global: { stubs },
  });
};

const tabs = (wrapper: ReturnType<typeof mount>) =>
  wrapper.find('[data-testid="tabs"]').text().split('|');

describe('ShowInstitution.vue', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.mocked(router.reload).mockClear();
    vi.mocked(usePage).mockReturnValue({
      ...createMockPage({ auth: { can: { create: { meeting: true } } } }),
      url: '/mano/institutions/inst1',
    });
  });

  const record = (wrapper: ReturnType<typeof createWrapper>) =>
    wrapper.findComponent({ name: 'RecordPage' });

  it('turns an archived institution into its history, with a way back for whoever may use it', () => {
    const wrapper = createWrapper({
      is_active: false,
      archived_at: '2026-12-01T10:00:00Z',
      can: {
        update: false,
        delete: false,
        unarchive: true,
        recordMeeting: false,
        reportActivity: false,
      },
    });

    expect(record(wrapper).props('status')).toMatchObject({
      label: 'common.archive.status',
      role: 'neutral',
    });
    expect(record(wrapper).props('statusDetail')).toContain('archive.archived_on');
    expect(wrapper.find('[data-slot="archived-record-alert"]').exists()).toBe(true);
    expect(tabs(wrapper).join()).not.toMatch(/Užduotys|Pareigybės|Posėdžiai/);
  });

  it('names a hidden public page as a fact and drops its link', () => {
    const wrapper = createWrapper({ is_public: false });

    expect(
      record(wrapper)
        .props('facts')
        .map((fact: { key: string }) => fact.key),
    ).toContain('public-page');
  });

  it('states the activity status under the title, "Aktyvi" included, and not again as a fact', () => {
    const wrapper = createWrapper();

    expect(record(wrapper).props('status')).toMatchObject({ label: 'Aktyvi', role: 'success' });
    expect(
      record(wrapper)
        .props('facts')
        .map((fact: { key: string }) => fact.key),
    ).not.toContain('status');
  });

  it('shows the status as not shown when it is withheld with non-public meetings', () => {
    const wrapper = createWrapper({ overview: { activity_status: null } });

    expect(record(wrapper).props('status')).toMatchObject({
      label: 'visak.institution_summary.status_withheld',
      role: 'neutral',
    });
    expect(record(wrapper).props('statusDetail')).toBeNull();
  });

  it.each<[string, Partial<ActivityStatus>, string]>([
    [
      'active',
      { status: InstitutionActivityStatus.Healthy, last_meeting_at: '2026-10-15T10:00:00Z' },
      'visak.institution_summary.last_meeting',
    ],
    [
      'approaching',
      { status: InstitutionActivityStatus.Approaching, last_meeting_at: '2026-10-15T10:00:00Z' },
      'visak.institution_summary.last_meeting_was',
    ],
    [
      'overdue',
      { status: InstitutionActivityStatus.Overdue, last_meeting_at: '2026-10-15T10:00:00Z' },
      'visak.institution_summary.last_meeting_was',
    ],
    [
      'without meetings',
      { status: InstitutionActivityStatus.NoActivity },
      'action_window.institution.no_meetings_yet',
    ],
    [
      'scheduled',
      {
        status: InstitutionActivityStatus.CoveredByUpcomingMeeting,
        next_meeting_at: '2026-12-15T10:00:00Z',
        last_meeting_at: '2026-10-15T10:00:00Z',
      },
      'visak.institution_summary.scheduled_meeting',
    ],
    [
      'reported',
      {
        status: InstitutionActivityStatus.CoveredByCheckIn,
        active_check_in_until: '2026-12-20',
        last_meeting_at: '2026-10-15T10:00:00Z',
      },
      'visak.institution_summary.no_meeting_until',
    ],
    [
      'scheduled and reported',
      {
        status: InstitutionActivityStatus.CoveredByUpcomingMeeting,
        next_meeting_at: '2026-12-15T10:00:00Z',
        active_check_in_until: '2026-12-20',
      },
      'visak.institution_summary.scheduled_meeting · action_window.institution.check_in_until_short',
    ],
    [
      'recently reported',
      {
        status: InstitutionActivityStatus.RecentCheckIn,
        last_activity_type: 'check_in',
        last_completed_check_in_at: '2026-11-20',
        last_meeting_at: '2026-10-15T10:00:00Z',
      },
      'activity_requests.check_in_ended',
    ],
  ])('says in one line what the status rests on: %s', (_, activity_status, line) => {
    expect(record(createWrapper({ overview: { activity_status } })).props('statusDetail')).toBe(
      line,
    );
  });

  it("links the upcoming meeting's date in the status to that meeting", async () => {
    const wrapper = createWrapper({
      overview: {
        activity_status: {
          status: InstitutionActivityStatus.CoveredByUpcomingMeeting,
          next_meeting_at: '2026-12-15T10:00:00Z',
        },
      },
    });
    expect(record(wrapper).props('statusDetailLink')).toBeNull();

    await wrapper.setProps({
      upcomingMeeting: {
        id: 'meeting-9',
        title: 'Posėdis',
        start_time: '2026-12-15T10:00:00Z',
        type: null,
        agenda_items_count: 0,
        vote_matches: 0,
        vote_mismatches: 0,
        incomplete_vote_data: 0,
        has_protocol: false,
        has_report: false,
        can_discard: false,
      },
    });
    expect(record(wrapper).props('statusDetailLink')).toEqual({
      text: expect.stringContaining('15'),
      href: '/mocked/meetings.show',
    });
  });

  it("links the last meeting's date too, but not a check-in's", () => {
    const recentMeetings: PageProps['overview']['recentMeetings'] = [
      {
        id: 'meeting-1',
        title: 'Posėdis',
        start_time: '2026-10-15T10:00:00Z',
        type: null,
        agenda_items_count: 0,
        vote_matches: 0,
        vote_mismatches: 0,
        incomplete_vote_data: 0,
        has_protocol: false,
        has_report: false,
        can_discard: false,
      },
    ];
    const link = (activity_status: Partial<ActivityStatus>) =>
      record(
        createWrapper({
          overview: {
            recentMeetings,
            activity_status: { last_meeting_at: '2026-10-15T10:00:00Z', ...activity_status },
          },
        }),
      ).props('statusDetailLink');

    expect(link({ last_activity_type: 'meeting' })).toEqual({
      text: expect.stringContaining('15'),
      href: '/mocked/meetings.show',
    });
    expect(
      link({ last_activity_type: 'check_in', last_completed_check_in_at: '2026-10-15' }),
    ).toBeNull();
    expect(link({ last_activity_type: 'meeting', active_check_in_until: '2026-12-20' })).toBeNull();
  });

  it("tones an overdue institution's status as danger", () => {
    const wrapper = createWrapper({
      overview: { activity_status: { status: InstitutionActivityStatus.Overdue } },
    });

    expect(record(wrapper).props('status')).toMatchObject({ label: 'Vėluoja', role: 'danger' });
  });

  it('offers the sections an editor can act on, and only those', () => {
    expect(tabs(createWrapper())).toEqual([
      'overview',
      'duties',
      'meetings',
      'tasks',
      'files',
      'terms',
      'comments',
    ]);
    expect(tabs(createWrapper({ can: { update: false, delete: false } }))).toEqual([
      'overview',
      'duties',
      'meetings',
      'tasks',
      'files',
      'comments',
    ]);
  });

  it('keeps the duties destination stable regardless of count', () => {
    const few = createWrapper({ duties_count: 3 });
    const overview = few.findComponent({ name: 'InstitutionOverviewSection' });

    expect(tabs(few)).toContain('duties');
    expect(overview.props('duties')).toEqual([]);
    expect(overview.props('canManage')).toBe(true);
    expect(tabs(createWrapper({ duties_count: 4 })).slice(0, 2)).toEqual(['overview', 'duties']);
    expect(
      createWrapper({ duties_count: 4 })
        .findComponent({ name: 'InstitutionOverviewSection' })
        .props('duties'),
    ).toEqual([]);
  });

  it('gives every section an icon', () => {
    const sections = createWrapper({
      duties_count: 4,
      related_institutions_count: 1,
      problems_count: 1,
    })
      .findComponent({ name: 'RecordPage' })
      .props('sections') as Array<{ icon?: unknown }>;

    expect(sections.every((section) => section.icon)).toBe(true);
  });

  it('shows a reader outside the institution its public face: meetings only where they are public', () => {
    const readOnly = {
      readOnly: true,
      can: { update: false, delete: false, recordMeeting: false, reportActivity: false },
      related_institutions_count: 2,
    };

    expect(tabs(createWrapper({ ...readOnly, has_public_meetings: true }))).toEqual([
      'overview',
      'duties',
      'meetings',
    ]);
    expect(tabs(createWrapper({ ...readOnly, has_public_meetings: false }))).toEqual([
      'overview',
      'duties',
    ]);
    expect(
      tabs(createWrapper({ ...readOnly, duties_count: 5, has_public_meetings: false })),
    ).toEqual(['overview', 'duties']);
    expect(createWrapper(readOnly).find('[data-testid="overflow-timeline"]').exists()).toBe(false);
  });

  it('offers the relations section when there are related institutions, or to someone who can link them', () => {
    expect(tabs(createWrapper())).not.toContain('related');
    expect(tabs(createWrapper({ related_institutions_count: 2 }))).toContain('related');
    expect(
      tabs(
        createWrapper({
          can: {
            update: true,
            delete: true,
            recordMeeting: true,
            reportActivity: true,
            manageLinks: true,
          },
        }),
      ),
    ).not.toContain('related');
  });

  it('offers to add the first link instead of an empty tab, only to those who can', async () => {
    const manager = createWrapper({
      can: {
        update: true,
        delete: true,
        recordMeeting: true,
        reportActivity: true,
        manageLinks: true,
      },
    });

    expect(tabs(manager)).not.toContain('related');
    await manager.get('[data-testid="record-fill-action-add-link"]').trigger('click');
    expect(manager.get('[data-testid="link-sheet"]').attributes('data-open')).toBe('true');

    const reader = createWrapper({ can: { update: false, delete: false, manageLinks: false } });
    expect(record(reader).props('fillActions')).toEqual([]);
  });

  it.each([
    ['an editor with a folder', true, '/Institucijos/SA', true],
    ['an editor without a folder', true, null, false],
    ['a reader', false, '/Institucijos/SA', false],
  ])(
    'keeps the empty files tab for those who can upload: %s',
    (_, update, sharepointPath, shown) => {
      const wrapper = createWrapper({ has_files: false, sharepointPath, can: { update } });

      expect(tabs(wrapper).includes('files')).toBe(shown);
    },
  );

  it('shows the files count on the Failai tab from institution.files_count or loaded files', () => {
    const before = createWrapper({ has_files: true, files_count: 3 });
    const filesSection = (wrapper: ReturnType<typeof createWrapper>) =>
      (
        wrapper.findComponent({ name: 'RecordPage' }).props('sections') as Array<{
          value: string;
          count?: number;
        }>
      ).find((section) => section.value === 'files');

    expect(filesSection(before)?.count).toBe(3);
  });

  it('forwards createDuty and recordMeeting permissions to the overview section', () => {
    const overview = createWrapper({
      can: { createDuty: true, recordMeeting: false },
    }).findComponent({ name: 'InstitutionOverviewSection' });

    expect(overview.props('canCreateDuty')).toBe(true);
    expect(overview.props('canRecordMeeting')).toBe(false);
  });

  it('offers editing beside the title, only to those who can', () => {
    expect(
      createWrapper({ can: { update: true } })
        .get('[data-testid="institution-edit"]')
        .attributes('aria-label'),
    ).toBe('entity_actions.edit:institution');
    expect(
      createWrapper({ can: { update: false } })
        .find('[data-testid="institution-edit"]')
        .exists(),
    ).toBe(false);
  });

  it('opens the tab the first link brings back once the page reloads with it', async () => {
    const wrapper = createWrapper({
      can: {
        update: true,
        delete: true,
        recordMeeting: true,
        reportActivity: true,
        manageLinks: true,
      },
    });

    await wrapper.get('[data-testid="record-fill-action-add-link"]').trigger('click');
    await wrapper.setProps({
      institution: { ...wrapper.props('institution'), related_institutions_count: 1 },
    });

    expect(tabs(wrapper)).toContain('related');
    expect(wrapper.findComponent({ name: 'RecordPage' }).props('section')).toBe('related');
  });

  it('names the type and the unit in the eyebrow, and leaves only meeting visibility as a fact', () => {
    const page = record(createWrapper({ types: [institutionType('Taryba')] }));

    expect(page.props()).toMatchObject({
      eyebrow: 'Taryba',
      eyebrowSuffix: 'MIF',
      eyebrowSrLabel: 'forms.options.governance_scope_vu',
    });
    expect(page.props('facts').map((fact: { key: string }) => fact.key)).toEqual(['visibility']);
  });

  it('falls back to the scope in the eyebrow of an institution without a type', () => {
    expect(record(createWrapper()).props()).toMatchObject({
      eyebrow: 'forms.options.governance_scope_vu',
      eyebrowSrLabel: undefined,
    });
  });

  it('keeps incomplete tasks on the tasks tab instead of repeating a button in next-actions', () => {
    const wrapper = createWrapper({ incompleteTasksCount: 3 });

    expect(wrapper.find('[data-testid="record-next-action-incomplete-tasks"]').exists()).toBe(
      false,
    );
    expect(wrapper.text()).not.toContain('Nebaigtos užduotys');
    expect(tabs(wrapper)).toContain('tasks');
  });

  it('names a single coordinator and groups several behind their avatars', () => {
    const one = createWrapper({ managers: [manager('1', 'Rūta')] });
    const two = createWrapper({ managers: [manager('1', 'Rūta'), manager('2', 'Jonas')] });

    expect(one.text()).toContain('Koordinuoja');
    expect(one.text()).toContain('Rūta');
    expect(one.find('users-avatar-group-stub').exists()).toBe(false);
    expect(two.find('users-avatar-group-stub').attributes('expandable')).toBe('true');
  });

  it.each([
    [InstitutionScope.Vusa, 'text-brand'],
    [InstitutionScope.University, 'text-university'],
  ])('colours the eyebrow by scope: %s', (governance_scope, eyebrowClass) => {
    expect(record(createWrapper({ governance_scope })).props('eyebrowClass')).toBe(eyebrowClass);
  });

  it.each([
    [true, 'Vieši posėdžiai'],
    [false, 'Nevieši posėdžiai'],
  ])(
    'states whether the meetings are public (%s) on a card of its own',
    (has_public_meetings, value) => {
      expect(record(createWrapper({ has_public_meetings })).props('facts')[0]).toMatchObject({
        key: 'visibility',
        value,
      });
    },
  );

  it.each([
    [
      'own',
      true,
      { update: true, recordMeeting: true, reportActivity: true },
      'action_window.report.title',
      'institution-edit',
    ],
    [
      'own, no editing',
      true,
      { update: false, recordMeeting: true, reportActivity: true },
      'action_window.report.title',
      null,
    ],
    [
      'not own',
      false,
      { update: true, recordMeeting: true, reportActivity: true },
      'common.edit',
      'institution-activity',
    ],
    [
      'not own, no recording',
      false,
      { update: true, recordMeeting: false, reportActivity: false },
      'common.edit',
      null,
    ],
    [
      'not own, no editing',
      false,
      { update: false, recordMeeting: false, reportActivity: true },
      'action_window.report.title',
      null,
    ],
    ['reader', false, { update: false, recordMeeting: false, reportActivity: false }, null, null],
  ])(
    'leads with recording for its own people and with editing for the rest: %s',
    (_, isOwn, can, primary, icon) => {
      const wrapper = createWrapper({ isOwn, can });

      expect(record(wrapper).props('primaryAction')?.label ?? null).toBe(primary);
      expect(
        ['institution-edit', 'institution-activity'].filter((id) =>
          wrapper.find(`[data-testid="${id}"]`).exists(),
        ),
      ).toEqual(icon ? [icon] : []);
    },
  );

  it('makes recording activity the primary action and keeps the rest in the overflow', () => {
    const wrapper = createWrapper();

    expect(wrapper.find('[data-testid="primary"]').text()).toBe('action_window.report.title');
    expect(wrapper.find('[data-testid="overflow-edit"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="overflow-timeline"]').exists()).toBe(true);
  });

  it('locks the activity request to this institution when opened from its record', async () => {
    const props = createWrapper({ can: { askAboutActivity: true } }).props();
    let actionWindow!: ActionWindowContext;
    const wrapper = mount(
      defineComponent({
        setup() {
          actionWindow = createActionWindowProvider();
          return () => h(ShowInstitution, props);
        },
      }),
      { global: { stubs } },
    );

    await wrapper.get('[data-testid="overflow-ask-activity"]').trigger('click');

    expect(actionWindow.current.value.id).toBe('activity.campaign');
    expect(actionWindow.draft.activityRequest.institutions).toEqual([
      { id: 'inst1', name: 'Studentų atstovybė' },
    ]);
    expect(actionWindow.draft.activityRequest.institutionsLocked).toBe(true);
  });

  it('shows the primary action when either activity option is available', () => {
    expect(
      createWrapper({
        can: { update: false, delete: false, recordMeeting: false, reportActivity: true },
      })
        .find('[data-testid="primary"]')
        .exists(),
    ).toBe(true);
    expect(
      createWrapper({
        can: { update: false, delete: false, recordMeeting: false, reportActivity: false },
      })
        .find('[data-testid="primary"]')
        .exists(),
    ).toBe(false);
  });

  it('hides editing from someone who may not update the institution', () => {
    const wrapper = createWrapper({ can: { update: false, delete: false } });

    expect(wrapper.find('[data-testid="overflow-edit"]').exists()).toBe(false);
  });

  it.each([false, true])(
    'offers follow or unfollow without a separate mute action (followed: %s)',
    (followed) => {
      const wrapper = createWrapper({
        subscription: { is_followed: followed, is_duty_based: false },
      });

      expect(wrapper.find('[data-testid="overflow-follow"]').text()).toBe(
        followed ? 'Nebesekti' : 'Sekti',
      );
      expect(wrapper.find('[data-testid="overflow-mute"]').exists()).toBe(false);
    },
  );

  it('does not offer following to someone who sits there', () => {
    const wrapper = createWrapper({ subscription: { is_followed: false, is_duty_based: true } });

    expect(wrapper.find('[data-testid="overflow-follow"]').exists()).toBe(false);
  });

  it('passes the per-record permission down to the duties section, not a tenant-agnostic flag', () => {
    expect(
      createWrapper({ duties_count: 4 })
        .find('[data-testid="duties-section"]')
        .attributes('data-can-manage'),
    ).toBe('true');
    expect(
      createWrapper({ duties_count: 4, can: { update: false, delete: false } })
        .find('[data-testid="duties-section"]')
        .attributes('data-can-manage'),
    ).toBe('false');
  });

  it('renders the terms and secretaries once the optional management data arrives', () => {
    const before = createWrapper();
    const after = createWrapper({
      management: {
        cadenceStarts: [],
        globalCadences: [],
        cadenceFollowers: { duties: [], institutions: [] },
        cadenceInstitution: null,
        secretaryRosters: [],
        studyPrograms: [],
      },
    });

    expect(before.find('[data-testid="secretaries"]').exists()).toBe(false);
    expect(after.find('[data-testid="cadences"]').exists()).toBe(true);
    expect(after.find('[data-testid="secretaries"]').exists()).toBe(true);
  });

  it.each<[string, string | string[]]>([
    ['duties', 'duties'],
    ['terms', 'management'],
    ['related', ['relatedInstitutions', 'institutionLinks']],
    ['problems', 'problems'],
    ['files', 'files'],
    ['tasks', 'tasks'],
    ['activityRequests', 'activityRequests'],
  ])(
    'loads the %s panel through visibility with a skeleton and no repeated polling',
    async (tab, data) => {
      const wrapper = createWrapper({
        duties_count: 4,
        related_institutions_count: 1,
        problems_count: 1,
      });
      await wrapper.setProps({ canViewActivityRequests: true });
      const panel = wrapper
        .findAllComponents(WhenVisible)
        .find((component) => JSON.stringify(component.props('data')) === JSON.stringify(data));

      expect(panel).toBeDefined();
      expect(panel!.props()).toMatchObject({ data, buffer: 0, always: false });
      expect(panel!.vm.$slots.fallback).toBeTypeOf('function');

      wrapper.findComponent({ name: 'RecordPage' }).vm.$emit('update:section', tab);
      await wrapper.vm.$nextTick();

      expect(router.reload).not.toHaveBeenCalled();
    },
  );

  it('searches the meetings only once their section comes into view', async () => {
    let reveal: ((entries: Array<{ isIntersecting: boolean }>) => void) | undefined;
    stubGlobal(
      'IntersectionObserver',
      class {
        constructor(callback: typeof reveal) {
          reveal = callback;
        }

        observe() {}
        disconnect() {}
        unobserve() {}
      },
    );

    const wrapper = createWrapper();
    expect(wrapper.find('[data-testid="meetings-collection"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="meetings-skeleton"]').exists()).toBe(true);

    // The observer attaches once the anchor element is in the DOM.
    await wrapper.vm.$nextTick();
    expect(reveal).toBeTypeOf('function');
    reveal!([{ isIntersecting: true }]);
    await wrapper.vm.$nextTick();

    const collection = wrapper.findComponent({ name: 'InstitutionMeetingsCollection' });
    expect(collection.props()).toMatchObject({ institutionId: 'inst1', canRecordMeeting: true });
    stubGlobal('route', (name?: string) =>
      name === undefined ? { current: () => false } : `/mocked/${name}`,
    );
  });

  it('does not mount an activity-history visibility loader without permission', () => {
    const wrapper = createWrapper();

    expect(
      wrapper
        .findAllComponents(WhenVisible)
        .some((panel) => panel.props('data') === 'activityRequests'),
    ).toBe(false);
  });

  it.each(['post', 'patch', 'delete'])(
    'keeps loaded panels in the partial response after a %s',
    (method) => {
      const wrapper = createWrapper();
      const visit = { method, only: [] as string[], except: ['institutionLinks'] };

      mockRouter.__triggerBefore({ detail: { visit } });

      expect(visit.except).toEqual(
        expect.arrayContaining([
          'institutionLinks',
          'problems',
          'files',
          'activityRequests',
          'assignmentTerms',
        ]),
      );
      expect(visit.except).not.toContain('duties');
      expect(visit.except).not.toContain('meetings');
      expect(visit.except).not.toContain('tasks');
      expect(visit.except).not.toContain('management');

      wrapper.unmount();
      const afterUnmount = { method: 'patch', only: [] as string[], except: [] as string[] };
      mockRouter.__triggerBefore({ detail: { visit: afterUnmount } });
      expect(afterUnmount.except).toEqual([]);
    },
  );

  it('leaves navigation and explicit partial mutations unchanged', () => {
    createWrapper();
    const navigation = { method: 'get', only: [] as string[], except: [] as string[] };
    const partialMutation = { method: 'post', only: ['subscription'], except: [] as string[] };

    mockRouter.__triggerBefore({ detail: { visit: navigation } });
    mockRouter.__triggerBefore({ detail: { visit: partialMutation } });

    expect(navigation).toEqual({ method: 'get', only: [], except: [] });
    expect(partialMutation).toEqual({ method: 'post', only: ['subscription'], except: [] });
  });

  it('loads period and quota context before opening the member picker', async () => {
    const wrapper = createWrapper({ duties_count: 4 });
    const duty = { id: 'duty1', name: 'Narys', current_users: [] };
    wrapper.findComponent({ name: 'InstitutionDutiesSection' }).vm.$emit('assign', duty);
    await wrapper.vm.$nextTick();

    expect(router.reload).toHaveBeenCalledExactlyOnceWith(
      expect.objectContaining({ only: ['assignmentPicker'] }),
    );

    const terms = [{ user_id: 'member1', tenant_id: 1, start_date: '2026-01-01' }];
    const delegatedSeatTenants = { member1: 1 };
    await wrapper.setProps({ assignmentPicker: { duty1: { terms, delegatedSeatTenants } } });
    vi.mocked(router.reload).mock.calls[0]?.[0]?.onSuccess?.(createMockPage());
    await wrapper.vm.$nextTick();

    expect(wrapper.findComponent({ name: 'AssignDutyUserSheet' }).props()).toMatchObject({
      existingTerms: terms,
      delegatedSeatTenants,
    });
  });

  it('waits for the complete term before mounting its editor', async () => {
    const wrapper = createWrapper({ duties_count: 4 });
    const user = manager('member1', 'Rūta');
    const duty = { id: 'duty1', name: 'Narys', current_users: [user] };
    wrapper.findComponent({ name: 'InstitutionDutiesSection' }).vm.$emit('edit-term', duty, user);
    await wrapper.vm.$nextTick();

    expect(wrapper.find('[data-testid="assign-sheet"]').exists()).toBe(false);
    expect(router.reload).toHaveBeenCalledExactlyOnceWith(
      expect.objectContaining({ only: ['assignmentTerms'] }),
    );

    const term: NonNullable<PageProps['assignmentTerms']>[number] = {
      id: user.pivot.id,
      duty_id: duty.id,
      dutiable_id: user.id,
      dutiable_type: 'user',
      via_dutiable_id: 'source-term',
      tenant_id: 1,
      start_date: '2026-01-01',
      end_date: null,
      additional_photo: null,
      additional_photo_focal_point: null,
      additional_email: 'term@example.test',
      use_original_duty_name: true,
      description: { lt: 'Aprašymas', en: 'Description' },
      study_programs: [],
      study_degrees: [],
      study_program_note: null,
      created_at: '2026-01-01T00:00:00Z',
      updated_at: '2026-01-01T00:00:00Z',
    };
    await wrapper.setProps({ assignmentTerms: [term] });
    vi.mocked(router.reload).mock.calls[0]?.[0]?.onSuccess?.(createMockPage());
    await wrapper.vm.$nextTick();

    expect(wrapper.findComponent({ name: 'AssignDutyUserSheet' }).props('dutiable')).toEqual(term);
  });

  it('selects a deep-linked tab so its visibility loader can load it', () => {
    vi.mocked(usePage).mockReturnValue({
      ...createMockPage(),
      url: '/mano/institutions/inst1?tab=files',
    });

    const wrapper = createWrapper();

    expect(wrapper.findComponent({ name: 'RecordPage' }).props('section')).toBe('files');
    expect(
      wrapper.findAllComponents(WhenVisible).some((panel) => panel.props('data') === 'files'),
    ).toBe(true);
    expect(router.reload).not.toHaveBeenCalled();
  });

  it('ignores a deep link to a tab the reader cannot access', () => {
    vi.mocked(usePage).mockReturnValue({
      ...createMockPage(),
      url: '/mano/institutions/inst1?tab=files',
    });

    const wrapper = createWrapper({ readOnly: true });

    expect(wrapper.findComponent({ name: 'RecordPage' }).props('section')).toBe('overview');
    expect(router.reload).not.toHaveBeenCalled();
  });

  describe('status card permutations (tracked vs untracked)', () => {
    const pastMeeting = {
      id: 'm-past',
      title: 'Posėdis',
      start_time: '2025-10-01T10:00:00Z',
      type: null,
      agenda_items_count: 1,
      vote_matches: 0,
      vote_mismatches: 0,
      incomplete_vote_data: 0,
      has_protocol: false,
      has_report: false,
      can_discard: false,
    };

    const upcomingMeeting = {
      ...pastMeeting,
      id: 'm-next',
      start_time: '2026-12-20T10:00:00Z',
    };

    it('P1: shows the archived status for any archived institution regardless of tracked flag', () => {
      for (const tracksPeriodicity of [true, false]) {
        const wrapper = createWrapper({
          is_active: false,
          overview: { tracks_periodicity: tracksPeriodicity },
        });
        const recordPage = wrapper.findComponent({ name: 'RecordPage' });

        expect(recordPage.props('status')).toMatchObject({
          label: 'common.archive.status',
          role: 'neutral',
        });
        expect(recordPage.props('statusDetail')).toBeNull();
      }
    });

    it('P2: shows status-withheld card for a tracked institution when meetings are hidden', () => {
      const wrapper = createWrapper({
        overview: { tracks_periodicity: true, activity_status: null },
      });
      const recordPage = wrapper.findComponent({ name: 'RecordPage' });

      expect(recordPage.props('status')).toMatchObject({
        label: 'visak.institution_summary.status_withheld',
        role: 'neutral',
      });
      expect(recordPage.props('statusDetail')).toBeNull();
    });

    it('P3: shows tracked warning states with their danger/attention role for a tracked institution', () => {
      const wrapper = createWrapper({
        overview: {
          tracks_periodicity: true,
          recentMeetings: [pastMeeting],
          activity_status: {
            status: InstitutionActivityStatus.Overdue,
            requires_action: true,
            last_activity_type: 'meeting',
            last_meeting_at: pastMeeting.start_time,
          },
        },
      });
      const recordPage = wrapper.findComponent({ name: 'RecordPage' });

      expect(recordPage.props('status')).toMatchObject({ label: 'Vėluoja', role: 'danger' });
      expect(recordPage.props('statusDetail')).toBe('visak.institution_summary.last_meeting_was');
      expect(recordPage.props('statusDetailLink')).toMatchObject({ href: '/mocked/meetings.show' });
    });

    it('P4: omits the status card for a untracked institution when meetings are withheld', () => {
      const wrapper = createWrapper({
        overview: { tracks_periodicity: false, activity_status: null },
      });
      const recordPage = wrapper.findComponent({ name: 'RecordPage' });

      expect(recordPage.props('status')).toBeUndefined();
      expect(recordPage.props('statusDetail')).toBeNull();
    });

    it('P5: shows positive upcoming-meeting card (with optional check-in) linked to upcomingMeeting on a untracked institution', () => {
      const wrapper = createWrapper({
        upcomingMeeting,
        overview: {
          tracks_periodicity: false,
          activity_status: {
            status: InstitutionActivityStatus.CoveredByUpcomingMeeting,
            next_meeting_at: upcomingMeeting.start_time,
            active_check_in_until: '2026-12-31',
          },
          meetings_count: 1,
        },
      });
      const recordPage = wrapper.findComponent({ name: 'RecordPage' });

      expect(recordPage.props('status')).toMatchObject({ role: 'info' });
      expect(recordPage.props('statusDetail')).toContain(
        'visak.institution_summary.scheduled_meeting',
      );
      expect(recordPage.props('statusDetail')).toContain(
        'action_window.institution.check_in_until_short',
      );
      expect(recordPage.props('statusDetailLink')).toMatchObject({ href: '/mocked/meetings.show' });
    });

    it('P6: shows factual active check-in card on a untracked institution with no upcoming meeting', () => {
      const wrapper = createWrapper({
        overview: {
          tracks_periodicity: false,
          activity_status: {
            status: InstitutionActivityStatus.CoveredByCheckIn,
            active_check_in_until: '2026-12-31',
          },
        },
      });
      const recordPage = wrapper.findComponent({ name: 'RecordPage' });

      expect(recordPage.props('status')).toMatchObject({ role: 'info' });
      expect(recordPage.props('statusDetail')).toBe('visak.institution_summary.no_meeting_until');
      expect(recordPage.props('statusDetailLink')).toBeNull();
    });

    it.each([
      [
        'overdue meeting',
        { status: InstitutionActivityStatus.Overdue, last_activity_type: 'meeting' as const },
      ],
      [
        'approaching meeting',
        { status: InstitutionActivityStatus.Approaching, last_activity_type: 'meeting' as const },
      ],
      [
        'ended check-in after past meeting',
        {
          status: InstitutionActivityStatus.RecentCheckIn,
          last_activity_type: 'check_in' as const,
          last_completed_check_in_at: '2026-11-25',
        },
      ],
    ])(
      'P7: shows calm neutral last-meeting card linked to the meeting on a untracked institution (%s)',
      (_label, state) => {
        const wrapper = createWrapper({
          overview: {
            tracks_periodicity: false,
            recentMeetings: [pastMeeting],
            activity_status: {
              ...state,
              last_meeting_at: pastMeeting.start_time,
            },
          },
        });
        const recordPage = wrapper.findComponent({ name: 'RecordPage' });

        expect(recordPage.props('status')).toMatchObject({
          label: 'visak.institution_summary.status',
          role: 'neutral',
        });
        expect(recordPage.props('statusDetail')).toBe('visak.institution_summary.last_meeting');
        expect(recordPage.props('statusDetailLink')).toMatchObject({
          href: '/mocked/meetings.show',
        });
      },
    );

    it.each([
      ['no activity', { status: InstitutionActivityStatus.NoActivity }],
      [
        'ended check-in with no meetings',
        {
          status: InstitutionActivityStatus.RecentCheckIn,
          last_activity_type: 'check_in' as const,
          last_completed_check_in_at: '2026-11-25',
        },
      ],
    ])(
      'P8: omits the status card on a untracked institution when there are no meetings (%s)',
      (_label, state) => {
        const wrapper = createWrapper({
          overview: {
            tracks_periodicity: false,
            activity_status: state,
          },
        });
        const recordPage = wrapper.findComponent({ name: 'RecordPage' });

        expect(recordPage.props('status')).toBeUndefined();
        expect(recordPage.props('statusDetail')).toBeNull();
      },
    );
  });

  it('offers the first predecessor beside the title, and later ones in the history', async () => {
    const wrapper = createWrapper();
    await wrapper.get('[data-testid="record-fill-action-link-predecessor"]').trigger('click');
    expect(wrapper.get('[data-testid="predecessor-sheet"]').attributes('data-open')).toBe('true');

    const linked = createWrapper({
      successions: [
        {
          kind: 'took_over',
          date: '2024-11-05',
          institutions: [{ id: 'i0', link_id: 3, name: 'Senoji', is_active: false }],
        },
      ],
    });
    expect(linked.find('[data-testid="record-fill-action-link-predecessor"]').exists()).toBe(false);
    expect(
      linked.getComponent({ name: 'LinkInstitutionPredecessorSheet' }).props('suggestedDate'),
    ).toBe('2024-11-05');
  });

  it('does not offer a predecessor to someone who may not edit', () => {
    const wrapper = createWrapper({ can: { update: false } });
    expect(wrapper.find('[data-testid="record-fill-action-link-predecessor"]').exists()).toBe(
      false,
    );
    expect(wrapper.find('[data-testid="predecessor-sheet"]').exists()).toBe(false);
  });

  it('opens past members on an archived institution and hides them on the public face', () => {
    const pastMembers = [
      {
        id: 'd1',
        name: 'Atstovas',
        terms: [
          {
            id: 'u1',
            name: 'Ona',
            profile_photo_path: null,
            profile_photo_focal_point: null,
            duty_name: null,
            pivot: {
              id: 't1',
              start_date: '2022-06-01',
              end_date: '2023-07-03',
              additional_photo: null,
              additional_photo_focal_point: null,
            },
          },
        ],
      },
    ];
    const past = (props: WrapperProps) =>
      createWrapper({ duties_count: 1, pastMembers, ...props }).findComponent({
        name: 'InstitutionPastMembers',
      });

    expect(past({}).props('open')).toBe(false);
    expect(past({ is_active: false }).props('open')).toBe(true);
    expect(past({ readOnly: true }).exists()).toBe(false);
  });
});
