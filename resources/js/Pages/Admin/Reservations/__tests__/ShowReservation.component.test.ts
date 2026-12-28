import { mount } from '@vue/test-utils';
import type * as VueUse from '@vueuse/core';
import { beforeEach, describe, expect, it, vi, afterEach } from 'vite-plus/test';
import { ref } from 'vue';

import {
  at,
  reservationRecord,
  type RecordInput,
  type ReservationViewer,
} from '@/Components/Reservations/reservationStoryFixtures';
import ShowReservation from '@/Pages/Admin/Reservations/ShowReservation.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.mock('@vueuse/core', async (importOriginal) => {
  const actual = await importOriginal<typeof VueUse>();

  return {
    ...actual,
    useStorage: vi.fn((_, defaultValue) => ref(defaultValue)),
  };
});

const mockRoute = (name?: string, params?: Record<string, unknown>) => {
  if (name === undefined) {
    return { current: () => false };
  }

  const paramEntries = params ? Object.entries(params).filter(([, v]) => v !== undefined) : [];
  const queryString =
    paramEntries.length > 0
      ? `?${paramEntries.map(([k, v]) => `${k}=${encodeURIComponent(String(v))}`).join('&')}`
      : '';

  return `/mocked-route/${name}${queryString}`;
};

beforeEach(() => {
  stubGlobal('route', mockRoute);
});

const stubs = {
  RecordPage: {
    props: ['title', 'sections', 'facts', 'primaryAction', 'overflowActions'],
    emits: ['action'],
    template: `
      <div>
        <h1>{{ title }}</h1>
        <div data-testid="tabs">{{ (sections ?? []).map(s => s.value + ':' + (s.count ?? '')).join('|') }}</div>
        <div data-testid="facts">{{ (facts ?? []).map(f => f.key).join('|') }}</div>
        <button v-if="primaryAction" data-testid="primary" @click="$emit('action', primaryAction.key)">{{ primaryAction.label }}</button>
        <button v-for="a in overflowActions" :key="a.key" :data-testid="'overflow-' + a.key" @click="$emit('action', a.key)">{{ a.label }}</button>
        <slot name="subtitle" />
        <slot name="alert" />
        <slot name="content" />
        <slot name="activity" />
        <slot name="aside" />
      </div>
    `,
  },
  RecordActivity: {
    props: ['subjectType', 'subjectId', 'commentableType', 'commentableId'],
    template:
      '<div data-testid="record-activity" :data-commentable-type="commentableType" :data-commentable-id="commentableId" />',
  },
  ReservationProgress: {
    props: ['states'],
    template:
      '<div data-testid="progress">{{ states.map(s => s.state + ":" + s.count).join("|") }}</div>',
  },
  ReservationResourceList: {
    name: 'ReservationResourceList',
    props: [
      'resources',
      'target',
      'canEdit',
      'reservationStartTime',
      'reservationEndTime',
      'coveredPivotIds',
    ],
    template: '<div data-testid="resource-list" />',
  },
  ReservationDecisionDialog: {
    name: 'ReservationDecisionDialog',
    props: ['open', 'decision', 'targets'],
    template: '<div data-testid="decision-dialog" :data-open="open" :data-decision="decision" />',
  },
  ConfirmDialog: true,
  ReservationResourceForm: {
    template: '<div data-testid="reservation-resource-form" />',
  },
  UserAvatar: {
    props: ['user', 'size'],
    template: '<span class="user-avatar" />',
  },
  Sheet: {
    props: ['open'],
    template: '<div v-if="open" data-testid="sheet"><slot /></div>',
  },
  SheetContent: { template: '<div><slot /></div>' },
  SheetHeader: { template: '<div><slot /></div>' },
  SheetTitle: { template: '<div><slot /></div>' },
  SheetForm: {
    props: ['open', 'title'],
    template: '<div v-if="open" data-testid="sheet-form">{{ title }}<slot /></div>',
  },
  PeopleSearchField: { template: '<div data-testid="people-search" />' },
  ...commonStubs,
};

const future: [string, string] = [at(1, 9), at(3, 17)];
const past: [string, string] = [at(-4, 9), at(-2, 17)];
const description = 'Reikia renginiui vasario 5 d.';

function makeRecord(items: RecordInput['items'] = [], viewer: ReservationViewer = 'manager') {
  return reservationRecord(
    {
      name: 'Test Reservation',
      description,
      period: future,
      items: items.map((item) => ({ approvals: [], ...item })),
    },
    viewer,
  );
}

function createWrapper(record = makeRecord(), props: Partial<ReturnType<typeof makeRecord>> = {}) {
  return mount(ShowReservation, { props: { ...record, ...props }, global: { stubs } });
}

const visibleIds = (wrapper: ReturnType<typeof mount>) =>
  (
    wrapper.findComponent({ name: 'ReservationResourceList' }).props('resources') as {
      id: string;
    }[]
  ).map((resource) => resource.id);

describe('ShowReservation.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('drops the top mini-card facts strip and separate description tab, showing description inline', () => {
    const wrapper = createWrapper(makeRecord([{ name: 'Projektorius' }]));

    expect(wrapper.find('[data-testid="facts"]').text()).toBe('');
    expect(wrapper.find('[data-testid="tabs"]').text()).toBe('content:');
    expect(wrapper.find('[data-slot="reservation-description"]').text()).toContain(description);
  });

  it('shows named participants with contact links in the details sidebar', () => {
    const wrapper = createWrapper(makeRecord([{ name: 'Projektorius' }]));
    const sidebar = wrapper.get('[data-slot="reservation-details-aside"]');

    expect(sidebar.text()).toContain('Ona Onaitė');
    expect(sidebar.find('a[href="mailto:narys@vusa.lt"]').exists()).toBe(true);
    expect(sidebar.find('a[href="tel:+37060000000"]').exists()).toBe(true);
  });

  it('opens the reservation-bound activity feed when adding the first comment', async () => {
    const wrapper = createWrapper();
    expect(wrapper.find('[data-testid="record-activity"]').exists()).toBe(false);
    await wrapper.get('[data-slot="fill-action-button"]').trigger('click');
    const activity = wrapper.find('[data-testid="record-activity"]');

    expect(activity.attributes('data-commentable-type')).toBe('reservation');
    expect(activity.attributes('data-commentable-id')).toBe('reservation-1');
  });

  it('shows how many items are at each step', () => {
    const wrapper = createWrapper(
      makeRecord([{ name: 'Projektorius' }, { name: 'Megafonas', state: 'lent' }]),
    );

    expect(wrapper.get('[data-testid="progress"]').text()).toBe('created:1|lent:1');
  });

  it('leaves late returns to the alert, so the header does not offer them too', () => {
    const wrapper = createWrapper(
      makeRecord([
        { name: 'Projektorius', state: 'lent', period: past },
        { name: 'Megafonas', state: 'lent' },
      ]),
    );

    expect(wrapper.get('[data-testid="primary"]').text()).toBe('entity_actions.add:resource');
    expect(
      wrapper.findComponent({ name: 'ReservationResourceList' }).props('coveredPivotIds'),
    ).toEqual([['1']]);
  });

  it('surfaces an overdue alert banner once without repeating it in the sidebar', () => {
    const wrapper = createWrapper(
      makeRecord([{ name: 'Projektorius', state: 'lent', period: past }]),
    );

    expect(wrapper.find('[data-testid="reservation-overdue-alert"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="overdue-resolve-action"]').exists()).toBe(true);
    expect(wrapper.get('[data-slot="reservation-details-aside"]').text()).not.toContain(
      'reservations.unresolved_days',
    );
  });

  it('closes only the overdue items from the alert, as never collected when nobody took them', async () => {
    const wrapper = createWrapper(
      makeRecord([
        { name: 'Projektorius', state: 'reserved', period: past },
        { name: 'Megafonas' },
      ]),
    );

    await wrapper.get('[data-testid="overdue-resolve-action"]').trigger('click');

    const dialog = wrapper.findComponent({ name: 'ReservationDecisionDialog' });
    const targets = dialog.props('targets') as { resources: { id: string }[] }[];
    expect(dialog.props('decision')).toBe('not_collected');
    expect(targets.flatMap((target) => target.resources.map((resource) => resource.id))).toEqual([
      'resource-0',
    ]);
  });

  it('does not offer to resolve an overdue item the viewer does not manage', () => {
    const wrapper = createWrapper(
      makeRecord([{ name: 'Projektorius', state: 'lent', period: past }], 'reader'),
    );

    expect(wrapper.find('[data-testid="reservation-overdue-alert"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="overdue-resolve-action"]').exists()).toBe(false);
  });

  it("edits an item without its own period from the reservation's dates", async () => {
    const record = makeRecord([{ name: 'Projektorius' }]);
    const [resource] = record.reservation.resources;
    const wrapper = createWrapper(record);
    await wrapper.findComponent({ name: 'ReservationResourceList' }).vm.$emit('edit', {
      id: resource!.id,
      pivot: { ...resource!.pivot, start_time: null, end_time: null },
    });

    const vm = wrapper.vm as unknown as {
      reservationResourceForm: { start_time: number; end_time: number };
    };
    expect(vm.reservationResourceForm.start_time).toBe(new Date(future[0]).getTime());
    expect(vm.reservationResourceForm.end_time).toBe(new Date(future[1]).getTime());
  });

  it('hides the tenant filter when every resource belongs to the same tenant', () => {
    const wrapper = createWrapper(makeRecord([{ name: 'Projektorius' }, { name: 'Megafonas' }]));

    expect(wrapper.find('[data-testid="tenant-filter"]').exists()).toBe(false);
  });

  it('filters the resource list down to the selected unit chip', async () => {
    const wrapper = createWrapper(
      makeRecord([
        { name: 'Projektorius' },
        { name: 'Megafonas', unit: 'chgf' },
        { name: 'Palapinė', unit: 'chgf' },
      ]),
    );

    expect(wrapper.find('[data-testid="tenant-filter"]').exists()).toBe(true);
    expect(visibleIds(wrapper)).toEqual(['resource-0', 'resource-1', 'resource-2']);

    await wrapper.get('[data-tenant-filter="5"]').trigger('click');

    expect(visibleIds(wrapper)).toEqual(['resource-1', 'resource-2']);
  });

  it('feeds the list the flagged decision target, not the record payload', () => {
    const items = [{ name: 'Projektorius' }];
    const wrapper = createWrapper(makeRecord(items, 'reader'), {
      decisionTarget: makeRecord(items).decisionTarget,
    });
    const target = wrapper.findComponent({ name: 'ReservationResourceList' }).props('target') as {
      resources: { pivot: { approvable: boolean } }[];
    };

    expect(target.resources[0].pivot.approvable).toBe(true);
  });

  describe('actions', () => {
    it('offers adding a resource as primary to a participant when fewer than two items await their decision', () => {
      const wrapper = createWrapper(makeRecord([{ name: 'Projektorius' }], 'both'));

      expect(wrapper.find('[data-testid="primary"]').text()).toBe('entity_actions.add:resource');
      expect(wrapper.find('[data-testid="overflow-add-user"]').exists()).toBe(true);
    });

    it('uses the real next-stage verb on the primary button when multiple items await hand-over or return', async () => {
      const wrapper = createWrapper(
        makeRecord([
          { name: 'Projektorius', state: 'reserved' },
          { name: 'Megafonas', state: 'reserved' },
        ]),
      );

      expect(wrapper.find('[data-testid="primary"]').text()).toContain(
        'reservations.actions.hand_over',
      );
      expect(wrapper.find('[data-testid="decision-dialog"]').attributes('data-open')).toBe('false');

      await wrapper.find('[data-testid="primary"]').trigger('click');

      expect(wrapper.find('[data-testid="decision-dialog"]').attributes('data-open')).toBe('true');
      expect(wrapper.find('[data-testid="decision-dialog"]').attributes('data-decision')).toBe(
        'approved',
      );
    });

    it('offers the single decision as primary for a read-only manager viewing one actionable item', () => {
      const wrapper = createWrapper(makeRecord([{ name: 'Projektorius' }]), {
        can: { update: false, delete: false, addUsers: false },
      });

      expect(wrapper.find('[data-testid="primary"]').text()).toBe('reservations.actions.approve');
    });

    it('offers cancelling the reservation in overflow when cancellable items exist', () => {
      const wrapper = createWrapper(makeRecord([{ name: 'Projektorius' }], 'requester'));

      expect(wrapper.find('[data-testid="overflow-cancel-all"]').exists()).toBe(true);
    });

    it('offers no editing actions to someone who may only view', () => {
      const wrapper = createWrapper(
        makeRecord([{ name: 'Projektorius', state: 'reserved' }], 'reader'),
      );

      expect(wrapper.find('[data-testid="primary"]').exists()).toBe(false);
      expect(wrapper.find('[data-testid="overflow-add-user"]').exists()).toBe(false);
      expect(wrapper.find('[data-testid="overflow-delete"]').exists()).toBe(false);
    });

    it('keeps deleting the reservation in the overflow, for those who may', () => {
      expect(createWrapper().find('[data-testid="overflow-delete"]').exists()).toBe(true);
    });
  });
});
