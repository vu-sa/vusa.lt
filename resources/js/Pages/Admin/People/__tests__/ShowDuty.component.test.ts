import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import ShowDuty from '@/Pages/Admin/People/ShowDuty.vue';
import { commonStubs } from '@/tests/stubs';

const ConfirmStub = {
  props: ['open', 'title', 'description', 'confirmLabel'],
  emits: ['confirm', 'update:open'],
  template:
    '<div v-if="open" :data-testid="`confirm-${confirmLabel}`"><button type="button" data-testid="confirm-yes" @click="$emit(\'confirm\')" /></div>',
};

const stubs = {
  ...commonStubs,
  RecordPage: {
    props: [
      'title',
      'status',
      'facts',
      'sections',
      'primaryAction',
      'fillActions',
      'overflowActions',
    ],
    emits: ['action'],
    template: `
      <div>
        <h1><slot name="title">{{ title }}</slot></h1>
        <div data-testid="status">{{ status?.label }}</div>
        <slot name="status" />
        <div v-for="f in facts" :key="f.key" :data-testid="'fact-' + f.key" :data-status="f.status?.label">{{ f.value ?? f.detail }}</div>
        <div data-testid="tabs">{{ sections.map(s => s.label + ':' + (s.count ?? '')).join('|') }}</div>
        <button v-if="primaryAction" data-testid="primary" @click="$emit('action', primaryAction.key)">{{ primaryAction.label }}</button>
        <button v-for="a in fillActions ?? []" :key="a.key" :data-testid="'fill-' + a.key" @click="a.run?.()">{{ a.label }}</button>
        <button v-for="a in overflowActions" :key="a.key" :data-testid="'overflow-' + a.key" @click="$emit('action', a.key)">{{ a.label }}</button>
        <slot name="alert" />
        <slot name="members" />
        <slot name="about" />
        <slot name="activity" />
      </div>
    `,
  },
  Popover: {
    props: ['open'],
    emits: ['update:open'],
    template: '<div @click="$emit(\'update:open\', !open)"><slot /></div>',
  },
  PopoverAnchor: { template: '<div><slot /></div>' },
  PopoverTrigger: { template: '<div><slot /></div>' },
  PopoverContent: {
    template: '<div v-if="$parent?.$props.open" data-testid="vacancy-hint"><slot /></div>',
  },
  ConfirmDialog: ConfirmStub,
  AssignDutyUserSheet: {
    props: ['open', 'dutiable', 'existingTerms', 'studyPrograms'],
    template:
      '<div data-testid="assign-sheet" :data-open="open" :data-dutiable="dutiable?.id" :data-terms="(existingTerms ?? []).map(t => `${t.user_id}:${t.start_date}`).join(\',\')" />',
  },
  DutiableTimelineDialog: true,
  ExOfficioReviewSheet: true,
  AccessChangeWarningDialog: true,
  UserAvatar: { template: '<span class="avatar" />' },
  InflectedDutyName: {
    props: ['name'],
    template: '<span>{{ typeof name === "string" ? name : name?.lt }}</span>',
  },
  RecordActivity: { template: '<div data-testid="record-activity" />' },
};

type DutyProps = InstanceType<typeof ShowDuty>['$props'];
type DutyRecord = DutyProps['duty'];
type DutyHolder = DutyRecord['users'][number];

const holder = (id: string, name: string, pivot: Partial<DutyHolder['pivot']>): DutyHolder => ({
  id,
  name,
  email: `${id}@vusa.lt`,
  phone: null,
  pronouns: null,
  show_pronouns: false,
  updated_at: '2026-01-01',
  created_at: '2026-01-01',
  profile_photo_path: null,
  profile_photo_focal_point: null,
  deleted_at: null,
  pivot: {
    id: `dutiable-${id}`,
    duty_id: 'duty-1',
    dutiable_id: id,
    dutiable_type: 'user',
    start_date: '2026-01-01',
    end_date: null,
    via_dutiable_id: null,
    tenant_id: null,
    additional_photo: null,
    additional_photo_focal_point: null,
    additional_email: null,
    use_original_duty_name: false,
    description: null,
    study_program_note: null,
    created_at: '2026-01-01',
    updated_at: '2026-01-01',
    tenant: null,
    study_programs: [],
    study_degrees: [],
    ...pivot,
  },
});

const baseDuty: DutyRecord = {
  id: 'duty-1',
  name: 'Komunikacijos koordinatorius',
  email: 'komunikacija@vusa.lt',
  places_to_occupy: 2,
  description: '<p>Aprašymas</p>',
  institution_id: 'inst-1',
  order: 0,
  contacts_grouping: 'none',
  is_active: true,
  archived_at: null,
  created_at: '2026-01-01',
  updated_at: '2026-01-01',
  deleted_at: null,
  former_names: [],
  sharepointPath: null,
  sharepointFolderUrl: null,
  institution: {
    id: 'inst-1',
    name: 'VU SA MIF',
    short_name: null,
    alias: 'mif',
    description: null,
    address: null,
    phone: null,
    email: null,
    working_hours: null,
    website: null,
    logo_url: null,
    facebook_url: null,
    instagram_url: null,
    tenant_id: 11,
    is_active: 1,
    meeting_periodicity_days: 30,
    created_at: '2026-01-01',
    updated_at: '2026-01-01',
    deleted_at: null,
    tenant: {
      id: 11,
      shortname: 'MIF',
      type: null,
      fullname: 'VU SA MIF',
      alias: 'mif',
      phone: null,
      email: null,
      address: null,
      shortname_vu: null,
      primary_institution_id: null,
      goals_enabled: false,
      created_at: null,
      updated_at: null,
    },
  },
  users: [holder('current', 'Dabartinis Narys', { start_date: '2026-01-01' })],
  types: [
    {
      id: 1,
      title: 'Koordinatoriai',
      description: null,
      parent_id: null,
      extra_attributes: null,
      created_at: null,
      updated_at: null,
      deleted_at: null,
      pivot: { duty_id: 'duty-1', duty_type_id: 1 },
    },
  ],
};

const mountPage = (props: Record<string, unknown> = {}) =>
  mount(ShowDuty, {
    props: {
      duty: baseDuty,
      can: {
        update: true,
        unarchive: false,
        managePeople: true,
        assignQuota: true,
        reviewExOfficio: false,
      },
      ...props,
    },
    global: { stubs },
  });

describe('ShowDuty.vue', () => {
  beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'] });
    vi.setSystemTime(new Date('2026-09-19T22:30:00Z')); // 2026-09-20 in Vilnius
    vi.mocked(router.patch).mockClear?.();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('renders both gender endings in the record heading', () => {
    const wrapper = mount(ShowDuty, {
      props: {
        duty: baseDuty,
        can: {
          update: true,
          unarchive: false,
          managePeople: true,
          assignQuota: true,
          reviewExOfficio: false,
        },
      },
      global: { stubs: { ...stubs, InflectedDutyName: false } },
    });

    expect(wrapper.get('h1 [data-testid="duty-ending-masculine"]').text()).toBe('ius');
    expect(wrapper.get('h1 [data-testid="duty-ending-feminine"]').text()).toBe('ė');
    expect(wrapper.get('h1 [data-testid="duty-ending-underline"]').classes()).toContain('bg-brand');
    wrapper.unmount();
  });

  describe('?dutiable= (redirect from the retired edit page)', () => {
    afterEach(() => {
      window.history.replaceState({}, '', '/');
    });

    it('opens that term in the sheet and drops the parameter', async () => {
      window.history.replaceState(
        {},
        '',
        '/mano/duties/duty-1?dutiable=dutiable-current&tab=members',
      );

      const wrapper = mountPage();
      await wrapper.vm.$nextTick();
      const sheet = wrapper.find('[data-testid="assign-sheet"]');

      expect(sheet.attributes('data-open')).toBe('true');
      expect(sheet.attributes('data-dutiable')).toBe('dutiable-current');
      expect(window.location.search).toBe('?tab=members');
    });

    it('does not open the sheet for someone who cannot manage people', () => {
      window.history.replaceState({}, '', '/mano/duties/duty-1?dutiable=dutiable-current');

      const wrapper = mountPage({ can: { update: true, unarchive: false, managePeople: false } });

      expect(wrapper.find('[data-testid="assign-sheet"]').attributes('data-open')).toBe('false');
    });

    it('ignores a term that is not on this duty', () => {
      window.history.replaceState({}, '', '/mano/duties/duty-1?dutiable=nope');

      const wrapper = mountPage();

      expect(wrapper.find('[data-testid="assign-sheet"]').attributes('data-open')).toBe('false');
    });
  });

  it('offers the ex officio review only when people management and links are available', async () => {
    const wrapper = mountPage({
      can: { update: true, unarchive: false, managePeople: true, reviewExOfficio: true },
    });
    await wrapper.get('[data-testid="overflow-ex-officio-review"]').trigger('click');
    expect(wrapper.findComponent({ name: 'ExOfficioReviewSheet' }).exists()).toBe(true);
    await wrapper.setProps({
      can: {
        update: true,
        unarchive: false,
        managePeople: false,
        assignQuota: false,
        reviewExOfficio: true,
      },
    });
    expect(wrapper.find('[data-testid="overflow-ex-officio-review"]').exists()).toBe(false);
    await wrapper.setProps({
      can: {
        update: true,
        unarchive: false,
        managePeople: true,
        assignQuota: true,
        reviewExOfficio: false,
      },
    });
    expect(wrapper.find('[data-testid="overflow-ex-officio-review"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('paints no status for a duty that is simply occupied', () => {
    const wrapper = mountPage();

    expect(wrapper.text()).toContain('Komunikacijos koordinatorius');
    expect(wrapper.text()).toContain('Dabartinis Narys');
    expect(wrapper.find('[data-testid="fact-members"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="duty-vacancy-alert"]').exists()).toBe(false);
  });

  it('marks a vacant duty with its status without a vacancy sentence popover', () => {
    const wrapper = mountPage({ duty: { ...baseDuty, users: [] } });

    expect(wrapper.find('[data-testid="status"]').text()).toBe('Neužimta');
    expect(wrapper.find('[data-testid="duty-vacancy-help"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="fact-members"]').exists()).toBe(false);
  });

  it('marks an archived duty instead of calling it vacant', () => {
    const wrapper = mountPage({
      duty: { ...baseDuty, users: [], is_active: false, archived_at: '2026-12-01T10:00:00Z' },
      can: {
        update: false,
        unarchive: true,
        managePeople: false,
        assignQuota: false,
        reviewExOfficio: false,
      },
    });

    expect(wrapper.find('[data-testid="status"]').text()).toContain('common.archive.status');
    expect(wrapper.find('[data-slot="archived-record-alert"]').exists()).toBe(true);
    expect(wrapper.get('[data-testid="tabs"]').text()).toContain('Nariai:0');
  });

  it('groups former members into cadences newest first, hides ended contacts and falls back to other dates', () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [
          holder('old', 'Senas Narys', {
            start_date: '2020-07-01',
            end_date: '2021-06-30',
            additional_email: 'old@vusa.lt',
          }),
          {
            ...holder('recent', 'Naujesnis Narys', {
              start_date: '2025-07-01',
              end_date: '2026-06-30',
              additional_email: 'recent@vusa.lt',
            }),
            cadences: [{ id: 'c-2025', ordinal: 2 }],
          },
        ],
      },
      cadences: [
        { id: 'c-2025', label: '2025–2026', start_date: '2025-07-01', end_date: '2026-06-30' },
      ],
    });

    const groups = wrapper.findAll('[data-cadence-group]');
    expect(groups.map((group) => group.attributes('data-cadence-group'))).toEqual([
      'c-2025',
      'other',
    ]);
    expect(groups[0]?.text()).toContain('2025–2026');
    expect(groups[0]?.text()).toContain('Naujesnis Narys');
    expect(groups[0]?.find('[data-testid="member-term-cadence"]').exists()).toBe(true);
    expect(groups[0]?.text()).not.toContain('recent@vusa.lt');
    expect(groups[1]?.text()).toContain('dutiables.other_dates');
    expect(groups[1]?.text()).toContain('Senas Narys');
    expect(groups[1]?.text()).not.toContain('old@vusa.lt');
  });

  it('labels an old term with the name the duty had then', () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [
          holder('past', 'Buvęs Narys', { start_date: '2019-07-01', end_date: '2020-06-30' }),
        ],
        former_names: [{ name: 'Viešųjų ryšių koordinatorius', used_until: '2021-06-30' }],
      },
    });

    expect(wrapper.find('[data-testid="member-term-duty-name"]').text()).toContain(
      'Viešųjų ryšių koordinatorius',
    );
  });

  const combinedLink = {
    id: 'duty-0',
    link_id: 7,
    name: 'Socialinis-akademinis koordinatorius',
    is_active: false,
    institution_name: 'VU SA MIF',
  };

  it('lists the holders of a predecessor duty in the history', () => {
    const wrapper = mountPage({
      lineage: {
        events: [{ kind: 'took_over', date: '2019-07-01', duties: [combinedLink] }],
        suggestedLinkDate: '2019-07-01',
        predecessorTerms: [
          {
            id: 'old',
            name: 'Senas Narys',
            pivot: { id: 'dutiable-old', start_date: '2018-07-01', end_date: '2019-06-30' },
            duty_name: 'Socialinis-akademinis koordinatorius',
          },
        ],
      },
    });

    expect(wrapper.find('[data-testid="predecessor-term"]').text()).toContain('Senas Narys');
    expect(wrapper.find('[data-testid="duty-lineage"]').text()).toContain(
      'Socialinis-akademinis koordinatorius',
    );
  });

  it('shows renames and takeovers on one dated timeline, folding only where offered', async () => {
    const wrapper = mountPage({
      lineage: {
        events: [
          {
            kind: 'handed_over',
            date: '2024-07-01',
            duties: [
              { ...combinedLink, id: 'duty-2', link_id: 9 },
              { ...combinedLink, id: 'duty-3', link_id: 10 },
            ],
          },
          { kind: 'took_over', date: '2019-07-01', duties: [{ ...combinedLink, can_fold: true }] },
          { kind: 'rename', date: '2018-06-30', name: 'Informacijos koordinatorius' },
        ],
        suggestedLinkDate: '2019-07-01',
        predecessorTerms: [],
      },
    });

    expect(
      wrapper
        .findAll('[data-slot="dated-timeline"] > li')
        .map((event) => event.attributes('data-testid')),
    ).toEqual(['lineage-event-handed_over', 'lineage-event-took_over', 'lineage-event-rename']);
    expect(wrapper.text()).toContain('Informacijos koordinatorius');
    expect(wrapper.findAll('[data-testid="lineage-fold"]')).toHaveLength(1);

    await wrapper.get('[data-testid="lineage-fold"]').trigger('click');
    await wrapper
      .get('[data-testid="confirm-Paversti pervadinimu"] [data-testid="confirm-yes"]')
      .trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('duties.predecessors.foldRename'),
      {},
      { preserveScroll: true },
    );
  });

  it('orders the history from the most recent term to the oldest', () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [
          holder('oldest', 'Seniausias Narys', {
            start_date: '2018-07-01',
            end_date: '2019-06-30',
          }),
          holder('newest', 'Naujausias Narys', {
            start_date: '2024-07-01',
            end_date: '2025-06-30',
          }),
          holder('middle', 'Vidurinis Narys', { start_date: '2021-07-01', end_date: '2022-06-30' }),
        ],
      },
    });

    const names = wrapper.findAll('[data-slot="member-term-row"]').map((row) => row.text());

    expect(names.map((text) => text.split(/\s/)[0])).toEqual([
      'Naujausias',
      'Vidurinis',
      'Seniausias',
    ]);
  });

  it("keeps the server order of current members and names a delegated seat's padalinys", () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [
          holder('z', 'Žydrūnas Narys', {
            start_date: '2026-01-01',
            tenant_id: 4,
            tenant: { id: 4, shortname: 'FSF' },
          }),
          holder('a', 'Agnė Narė', { start_date: '2026-01-01' }),
        ],
      },
    });
    const rows = wrapper.findAll('[data-slot="member-term-row"]');

    expect(rows.map((row) => row.text().split(/\s/)[0])).toEqual(['Žydrūnas', 'Agnė']);
    expect(rows[0]?.text()).toContain('Deleguota · FSF');
  });

  it('splits members into current, upcoming and history by term', () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [
          holder('current', 'Dabartinis Narys', { start_date: '2026-01-01' }),
          holder('future', 'Būsimas Narys', { start_date: '2026-10-01' }),
          holder('past', 'Buvęs Narys', { start_date: '2024-01-01', end_date: '2025-06-30' }),
        ],
      },
    });

    const text = wrapper.text();
    expect(text).toContain('Būsimi nariai');
    expect(text).toContain('Laikotarpių istorija');
    expect(wrapper.findAll('[data-slot="member-term-row"]')).toHaveLength(3);
    expect(wrapper.find('[data-testid="tabs"]').text()).toContain('Nariai:1');
  });

  it('does not count an upcoming member, so the duty can still be vacant', () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [holder('future', 'Būsimas Narys', { start_date: '2026-10-01' })],
      },
    });

    expect(wrapper.find('[data-testid="status"]').text()).toBe('Neužimta');
  });

  it('names the institution and its padalinys as facts', () => {
    const wrapper = mountPage();

    expect(wrapper.find('[data-testid="fact-institution"]').text()).toBe('VU SA MIF');
    expect(wrapper.find('[data-testid="fact-tenant"]').text()).toBe('MIF');
  });

  it('hands the sheet every term, so nobody gets two overlapping ones', () => {
    const wrapper = mountPage();
    const sheet = wrapper.find('[data-testid="assign-sheet"]');

    expect(sheet.attributes('data-terms')).toBe('current:2026-01-01');
  });

  it('offers Priskirti as the one primary action, and edit/delete in the overflow', () => {
    const wrapper = mountPage();

    expect(wrapper.find('[data-testid="primary"]').text()).toBe('Priskirti');
    expect(wrapper.find('[data-testid="overflow-edit"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="overflow-delete"]').exists()).toBe(true);
  });

  it('hides every people action without managePeople', () => {
    const wrapper = mountPage({ can: { update: false, unarchive: false, managePeople: false } });

    expect(wrapper.find('[data-testid="primary"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="overflow-edit"]').exists()).toBe(false);
    expect(wrapper.findComponent(CollectionRow).props('actions')).toEqual([]);
  });

  it('ends a tenure only after a confirmation, with the Vilnius date', async () => {
    const wrapper = mountPage();

    wrapper.findComponent(CollectionRow).vm.$emit('select', 'end');
    await wrapper.vm.$nextTick();
    expect(router.patch).not.toHaveBeenCalled();

    await wrapper
      .find('[data-testid="confirm-Užbaigti pareigas"] [data-testid="confirm-yes"]')
      .trigger('click');

    expect(router.patch).toHaveBeenCalledTimes(1);
    const [url, payload] = vi.mocked(router.patch).mock.calls[0]!;
    expect(url).toContain('dutiables.update');
    expect(payload).toMatchObject({ end_date: '2026-09-20', acknowledge_access_change: false });
  });

  it('never offers to end an ex-officio term', () => {
    const wrapper = mountPage({
      duty: {
        ...baseDuty,
        users: [
          holder('derived', 'Ex Officio', { start_date: '2026-01-01', via_dutiable_id: 'src' }),
        ],
      },
    });

    const keys = (
      wrapper.findComponent(CollectionRow).props('actions') as Array<{ key: string }>
    ).map((action) => action.key);
    expect(keys).toEqual(['edit']);
    expect(wrapper.text()).toContain('Ex-officio');
  });

  it('asks before deleting the duty', async () => {
    const wrapper = mountPage();

    await wrapper.find('[data-testid="overflow-delete"]').trigger('click');
    expect(router.delete).not.toHaveBeenCalled();

    await wrapper
      .find('[data-testid="confirm-common.delete"] [data-testid="confirm-yes"]')
      .trigger('click');
    expect(router.delete).toHaveBeenCalledTimes(1);
  });

  it('lists sibling duties once the deferred panel has loaded', () => {
    const wrapper = mountPage({
      otherDuties: [
        { id: 'duty-2', name: 'Sekretorius', current_users: [{ id: 'u' }], last_members: [] },
      ],
    });

    expect(wrapper.text()).toContain('Kitos pareigybės šioje institucijoje');
    expect(wrapper.text()).toContain('Sekretorius');
  });

  it('hides comments until revealed when there are none, and shows them when comments exist', async () => {
    const empty = mountPage({ commentsCount: 0 });
    expect(empty.find('[data-testid="record-activity"]').exists()).toBe(false);

    await empty.get('[data-testid="fill-comment"]').trigger('click');
    expect(empty.find('[data-testid="record-activity"]').exists()).toBe(true);
    expect(empty.find('[data-testid="fill-comment"]').exists()).toBe(false);
    empty.unmount();

    const withComments = mountPage({ commentsCount: 2 });
    expect(withComments.find('[data-testid="record-activity"]').exists()).toBe(true);
    expect(withComments.find('[data-testid="fill-comment"]').exists()).toBe(false);
    withComments.unmount();
  });
});

describe('informational duty seat count', () => {
  it.each([null, undefined])('hides the reference when it is %s', (places) => {
    const wrapper = mountPage({ duty: { ...baseDuty, places_to_occupy: places } });

    expect(wrapper.find('[data-testid="fact-places"]').exists()).toBe(false);
    expect(wrapper.get('[data-testid="tabs"]').text()).toContain('Nariai:1');
  });

  it.each([1, 2, 38])('shows %s as a separate neutral reference', (places) => {
    const wrapper = mountPage({ duty: { ...baseDuty, places_to_occupy: places } });

    expect(wrapper.find('[data-testid="fact-places"]').text()).toBe(String(places));
    expect(wrapper.find('[data-testid="fact-places"]').attributes('data-status')).toBeUndefined();
    expect(wrapper.get('[data-testid="tabs"]').text()).toContain('Nariai:1');
    expect(wrapper.find('[data-testid="duty-vacancy-alert"]').exists()).toBe(false);
  });
});
