import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, it, expect, vi, beforeEach } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import ReservationResourceList from '../ReservationResourceList.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.stubGlobal('route', (name?: string, params?: Record<string, unknown>) =>
  name === undefined
    ? { current: () => false }
    : `/mocked/${name}${params ? `?${JSON.stringify(params)}` : ''}`,
);

const stubs = {
  ...commonStubs,
  UserPopover: {
    props: ['user', 'pressable'],
    template: '<button data-stub="manager">{{ user.name }} {{ user.phone }}</button>',
  },
  VueEasyLightbox: {
    props: ['index', 'visible', 'imgs'],
    template: '<div v-if="visible" data-testid="lightbox" :data-src="imgs[index].src" />',
  },
  ReservationDecisionDialog: {
    props: ['open', 'decision', 'targets'],
    template:
      '<div data-testid="decision-dialog" :data-open="open" :data-decision="decision" :data-pivots="targets.flatMap(t => t.resources.map(r => r.pivot.id)).join(\',\')" />',
  },
  ConfirmDialog: {
    props: ['open'],
    emits: ['confirm'],
    template:
      '<div v-if="open" data-testid="confirm"><button data-testid="confirm-yes" @click="$emit(\'confirm\')" /></div>',
  },
};

interface Flags {
  approvable?: boolean;
  backtrackable?: boolean;
  cancellable?: boolean;
  lendable?: boolean;
}

const futureStart = '2027-09-20T10:00:00Z';
const futureEnd = '2027-09-21T10:00:00Z';

const pivot = (
  id: string,
  state: string,
  flags: Flags = {},
  extra: Record<string, unknown> = {},
) => ({
  id,
  state,
  quantity: 1,
  start_time: futureStart,
  end_time: futureEnd,
  returned_at: null,
  created_at: futureStart,
  updated_at: futureStart,
  approvable: false,
  backtrackable: false,
  cancellable: false,
  ...flags,
  ...extra,
});

const item = (
  id: string,
  state: string,
  flags: Flags = {},
  extra: Record<string, unknown> = {},
) => ({
  id: `res-${id}`,
  name: `Resource ${id}`,
  image_url: null as string | null,
  location: null as string | null,
  tenant: { id: 1, shortname: 'MIF' },
  can_edit: true,
  lowestCapacityAtDateTimeRange: 5,
  pivot: pivot(id, state, flags, extra),
});

const target = (items: ReturnType<typeof item>[]) => ({
  id: 'r1',
  name: 'Rezervacija',
  description: null,
  start_time: futureStart,
  end_time: futureEnd,
  created_at: futureStart,
  users: [],
  resources: items,
});

const mountList = (items: ReturnType<typeof item>[], props: Record<string, unknown> = {}) =>
  mount(ReservationResourceList, {
    props: {
      resources: items,
      target: target(items),
      reservationStartTime: futureStart,
      reservationEndTime: futureEnd,
      canEdit: true,
      ...props,
    } as never,
    global: { stubs },
  });

describe('ReservationResourceList', () => {
  beforeEach(() => {
    vi.mocked(router.delete).mockClear?.();
  });

  it('teaches an empty reservation to add its first resource', () => {
    const wrapper = mountList([]);

    expect(wrapper.text()).toContain('Ištekliai dar nepridėti');
  });

  it('gathers items under the step they wait for, with photos that open full size', async () => {
    const withPhoto = {
      ...item('1', 'created'),
      image_url: '/img/speaker.jpg',
      photo_url: '/img/speaker-full.jpg',
    };
    const withoutPhoto = item('2', 'lent');
    const wrapper = mountList([withPhoto, withoutPhoto]);

    const steps = wrapper
      .findAll('[data-slot="reservation-step-group"]')
      .map((step) => step.attributes('data-step'));

    expect(steps).toEqual(['approve', 'takeBack']);
    expect(wrapper.find('img[src="/img/speaker.jpg"]').exists()).toBe(true);
    expect(wrapper.findAll('[data-testid="open-photo"]')).toHaveLength(1);

    await wrapper.get('[data-testid="open-photo"]').trigger('click');
    expect(wrapper.get('[data-testid="lightbox"]').attributes('data-src')).toBe(
      '/img/speaker-full.jpg',
    );
  });

  it('groups items by unit, lists managers once per unit, and puts manageable units first', () => {
    const foreign = {
      ...item('1', 'created', { approvable: false }),
      tenant: { id: 2, shortname: 'CHGF' },
      managers: [{ id: 'm2', name: 'Petras', email: 'petras@vusa.lt' }],
    };
    const mineA = {
      ...item('2', 'created', { approvable: true }),
      tenant: { id: 1, shortname: 'MIF' },
      managers: [{ id: 'm1', name: 'Dabartinis administratorius', email: 'dabartinis@vusa.lt' }],
    };
    const mineB = {
      ...item('3', 'created', { approvable: true }),
      tenant: { id: 1, shortname: 'MIF' },
      managers: [{ id: 'm1', name: 'Dabartinis administratorius', email: 'dabartinis@vusa.lt' }],
    };

    const wrapper = mountList([foreign, mineA, mineB]);
    const groups = wrapper.findAll('[data-slot="reservation-unit-group"]');

    expect(groups).toHaveLength(2);
    expect(groups[0]!.text()).toContain('MIF');
    expect(
      groups[0]!.findAll('[data-slot="resource-managers"] [data-stub="manager"]'),
    ).toHaveLength(1);
    expect(groups[0]!.find('[data-testid="group-action"]').text()).toContain('(2)');
    expect(groups[1]!.text()).toContain('CHGF');
    expect(groups[1]!.find('[data-slot="foreign-unit-note"]').exists()).toBe(true);
  });

  it('shows item period only when it differs from the parent reservation period', () => {
    const same = item('1', 'created');
    const custom = item(
      '2',
      'created',
      {},
      { start_time: '2027-09-20T14:00:00Z', end_time: '2027-09-22T18:00:00Z' },
    );
    const wrapper = mountList([same, custom]);
    const rows = wrapper.findAll('[data-slot="reservation-resource-row"]');

    expect(rows[0]!.find('[data-testid="custom-period"]').exists()).toBe(false);
    expect(rows[1]!.find('[data-testid="custom-period"]').exists()).toBe(true);
  });

  it('offers the approve action only where the server flagged the item approvable', () => {
    const wrapper = mountList([
      item('1', 'created', { approvable: true }),
      item('2', 'created', { approvable: false }),
    ]);
    const rows = wrapper.findAll('[data-slot="reservation-resource-row"]');

    expect(rows[0]!.find('[data-slot="reservation-row-actions"]').text()).toContain(
      'reservations.actions.approve',
    );
    expect(rows[1]!.find('[data-slot="reservation-row-actions"]').text()).not.toContain(
      'reservations.actions.approve',
    );
  });

  it('opens the decision dialog for that one item, not the whole reservation', async () => {
    const wrapper = mountList([
      item('1', 'created', { approvable: true }),
      item('2', 'created', { approvable: true }),
    ]);

    await wrapper
      .findAll('[data-slot="reservation-resource-row"]')[1]!
      .get('[data-action="approved"]')
      .trigger('click');

    const dialog = wrapper.find('[data-testid="decision-dialog"]');
    expect(dialog.attributes('data-open')).toBe('true');
    expect(dialog.attributes('data-decision')).toBe('approved');
    expect(dialog.attributes('data-pivots')).toBe('2');
  });

  it('keeps the main decision visible and groups reject, resolve, cancel, edit, and remove', async () => {
    const wrapper = mountList([item('1', 'created', { approvable: true, cancellable: true })]);
    const actions = wrapper.get('[data-slot="reservation-row-actions"]');

    expect(actions.get('[aria-label="Daugiau veiksmų"]').exists()).toBe(true);
    expect(actions.text()).toContain('reservations.actions.approve');
    expect(actions.get('[data-testid="dropdown-menu-content"]').text()).toContain(
      'reservations.actions.reject',
    );
    expect(actions.get('[data-testid="dropdown-menu-content"]').text()).toContain(
      'reservations.actions.resolve',
    );
    expect(actions.get('[data-testid="dropdown-menu-content"]').text()).toContain(
      'reservations.actions.cancel_reservation',
    );

    await actions
      .findAll('[data-testid="dropdown-menu-content"] button')
      .find((button) => button.text().includes('reservations.actions.reject'))!
      .trigger('click');

    expect(wrapper.get('[data-testid="decision-dialog"]').attributes('data-decision')).toBe(
      'rejected',
    );
  });

  it('offers backtracking through the shared actions menu', async () => {
    const wrapper = mountList([item('1', 'reserved', { approvable: true, backtrackable: true })]);
    const actions = wrapper.get('[data-slot="reservation-row-actions"]');

    await actions
      .findAll('[data-testid="dropdown-menu-content"] button')
      .find((button) => button.text().includes('reservations.actions.backtrack'))!
      .trigger('click');

    expect(wrapper.get('[data-testid="decision-dialog"]').attributes('data-decision')).toBe(
      'backtracked',
    );
  });

  it('hides edit and remove for a finished item and for someone who may not edit', () => {
    const finished = mountList([item('1', 'returned')]);
    expect(finished.find('[data-action="edit"]').exists()).toBe(false);

    const viewer = mountList([item('1', 'created')], { canEdit: false });
    expect(viewer.find('[data-action="edit"]').exists()).toBe(false);
    expect(viewer.find('[data-action="remove"]').exists()).toBe(false);

    expect(
      mountList([item('1', 'created')])
        .find('[data-action="edit"]')
        .exists(),
    ).toBe(true);
  });

  it('emits the resource to edit', async () => {
    const wrapper = mountList([item('1', 'created')]);

    await wrapper.find('[data-action="edit"]').trigger('click');

    expect((wrapper.emitted('edit')?.[0]?.[0] as { id: string }).id).toBe('res-1');
  });

  it('asks before removing an item, then deletes its pivot', async () => {
    const wrapper = mountList([item('1', 'created')]);

    await wrapper.find('[data-action="remove"]').trigger('click');
    expect(router.delete).not.toHaveBeenCalled();

    await wrapper.find('[data-testid="confirm-yes"]').trigger('click');

    expect(router.delete).toHaveBeenCalledWith(
      expect.stringContaining('reservationResources.destroy'),
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('warns about an in-flight item the resource can no longer cover', () => {
    const short = mountList(
      [item('1', 'created')].map((row) => ({ ...row, lowestCapacityAtDateTimeRange: -1 })),
    );
    const fine = mountList([item('1', 'created')]);
    const done = mountList(
      [item('1', 'returned')].map((row) => ({ ...row, lowestCapacityAtDateTimeRange: -1 })),
    );

    expect(short.find('[data-testid="overbooked"]').exists()).toBe(true);
    expect(fine.find('[data-testid="overbooked"]').exists()).toBe(false);
    expect(done.find('[data-testid="overbooked"]').exists()).toBe(false);
  });

  it('reveals decision history with notes and reverted details on click', async () => {
    const wrapper = mountList([
      item(
        '1',
        'reserved',
        {},
        {
          approvals: [
            {
              id: 'a1',
              decision: 'approved',
              notes: 'Atsiimk 204 kab.',
              reverted_at: null,
              created_at: '2026-09-20T09:00:00Z',
              user: { id: 'u1', name: 'Ona' },
              reverted_by: null,
            },
            {
              id: 'a2',
              decision: 'approved',
              notes: null,
              reverted_at: '2026-09-20T10:00:00Z',
              reversion_notes: 'Klaida',
              created_at: '2026-09-20T08:00:00Z',
              user: { id: 'u2', name: 'Jonas' },
              reverted_by: { id: 'u1', name: 'Ona' },
            },
          ],
        },
      ),
      item('2', 'created'),
    ]);

    const rows = wrapper.findAll('[data-slot="reservation-resource-row"]');
    const row = rows.find((candidate) => candidate.text().includes('Resource 1'))!;
    expect(wrapper.findAll('[data-testid="decision-history-toggle"]')).toHaveLength(1);

    await row.get('[data-testid="decision-history-toggle"]').trigger('click');

    const history = row.get('[data-testid="decision-history-list"]');
    expect(history.findAll('li')).toHaveLength(2);
    expect(history.text()).toContain('Atsiimk 204 kab.');
    expect(history.find('[data-testid="approval-reverted"]').exists()).toBe(true);
  });

  it('lets a participant mark approved items as lent, one by one or for the whole unit', async () => {
    const wrapper = mountList([
      item('1', 'reserved', { lendable: true }),
      item('2', 'reserved', { lendable: true }),
      item('3', 'created'),
    ]);
    const rows = wrapper.findAll('[data-slot="reservation-resource-row"]');

    const rowFor = (name: string) => rows.find((row) => row.text().includes(name))!;

    expect(rowFor('Resource 1').text()).toContain('reservations.actions.mark_lent');
    expect(rowFor('Resource 3').text()).not.toContain('reservations.actions.mark_lent');
    expect(wrapper.get('[data-testid="group-action"]').text()).toContain('(2)');
  });

  describe('always shows one action on a row', () => {
    const rowButton = '[data-collection-row-action="primary"]';
    const two = () => [
      item('1', 'created', { approvable: true }),
      item('2', 'created', { approvable: true }),
    ];

    it('its own, when its step holds nothing else', () => {
      const wrapper = mountList([
        item('1', 'created', { approvable: true }),
        item('2', 'lent', { approvable: true }),
      ]);

      expect(wrapper.findAll(rowButton)).toHaveLength(2);
      expect(wrapper.find('[data-testid="group-action"]').exists()).toBe(false);
    });

    it('its own beside the shared one, when its step holds several', () => {
      const wrapper = mountList(two());

      expect(wrapper.findAll(rowButton).map((button) => button.attributes('data-action'))).toEqual([
        'approved',
        'approved',
      ]);
      expect(wrapper.findAll('[data-testid="group-action"]')).toHaveLength(1);
    });

    it('the step action even when the header covers the same pivots', () => {
      const wrapper = mountList(two(), { coveredPivotIds: [['1', '2', '3']] });

      expect(wrapper.findAll(rowButton)).toHaveLength(2);
      expect(wrapper.get('[data-testid="group-action"]').text()).toContain('(2)');
    });

    it("editing, when the page already offers the only item's step", () => {
      const wrapper = mountList([item('1', 'created', { approvable: true })], {
        coveredPivotIds: [['1']],
      });

      expect(wrapper.findAll(rowButton).map((button) => button.attributes('data-action'))).toEqual([
        'edit',
      ]);
      expect(wrapper.get('[data-testid="dropdown-menu-content"]').text()).toContain(
        'reservations.actions.approve',
      );
    });

    it('never a destructive one', () => {
      const wrapper = mountList([item('1', 'reserved', { cancellable: true })], { canEdit: false });

      expect(wrapper.findAll(rowButton)).toHaveLength(0);
    });
  });

  it("offers a plain decision history as the row's action and opens it under the item", async () => {
    const wrapper = mountList([
      item(
        '1',
        'reserved',
        {},
        {
          approvals: [
            {
              id: 'a1',
              decision: 'approved',
              notes: null,
              reverted_at: null,
              created_at: '2026-09-20T09:00:00Z',
              user: { id: 'u1', name: 'Ona' },
              reverted_by: null,
            },
          ],
        },
      ),
    ]);

    expect(wrapper.find('[data-testid="decision-history-toggle"]').exists()).toBe(false);
    await wrapper.get('[data-action="history"]').trigger('click');
    expect(wrapper.get('[data-testid="decision-history-list"]').text()).toContain('Ona');
  });

  it('stops offering it once the reserved time is over', () => {
    const wrapper = mountList([
      item('1', 'reserved', { lendable: true }, { end_time: '2020-01-01T10:00:00Z' }),
    ]);

    expect(wrapper.find('[data-action="lent"]').exists()).toBe(false);
  });
});
