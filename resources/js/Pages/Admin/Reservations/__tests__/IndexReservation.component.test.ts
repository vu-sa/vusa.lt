import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import IndexReservation from '../IndexReservation.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const navigation = vi.hoisted(() => ({ canMerge: true }));

vi.mock('@/Composables/useCollectionSource', () => ({
  useDatabaseCollectionSource: (options: { initial: { items: unknown[] } }) => ({
    items: ref(options.initial.items),
    filters: ref({}),
    query: ref(''),
    activeFilterCount: ref(0),
    refresh: vi.fn(),
  }),
}));

vi.mock('@/Composables/useAdminNavigation', () => ({
  useAdminNavigation: () => ({ hasCollectionAction: () => navigation.canMerge }),
}));

const CollectionPage = {
  props: ['selection', 'selectable', 'canSelect'],
  emits: ['update:selection'],
  template:
    '<div><slot name="actions" /><div data-testid="bulk"><slot name="bulk-actions" /></div></div>',
};
const ReservationMergeDialog = {
  name: 'ReservationMergeDialog',
  props: ['records', 'keepableIds'],
  template: '<div />',
};

const row = (id: string, options: { approvable?: boolean; keep?: boolean; remove?: boolean }) => ({
  id,
  name: `Rezervacija ${id}`,
  description: null,
  start_time: '2126-07-10T10:00:00Z',
  end_time: '2126-07-20T10:00:00Z',
  created_at: '2026-07-01T10:00:00Z',
  updated_at: '2026-07-01T10:00:00Z',
  users: [],
  merge: { keep: Boolean(options.keep), remove: Boolean(options.remove) },
  resources: [
    {
      id: `r-${id}`,
      name: 'Projektorius',
      tenant: { id: 't', shortname: 'MIF' },
      pivot: {
        id: `p-${id}`,
        start_time: '2126-07-10T10:00:00Z',
        end_time: '2126-07-20T10:00:00Z',
        returned_at: null,
        updated_at: '2026-07-01T10:00:00Z',
        quantity: 1,
        state: 'created',
        approvable: Boolean(options.approvable),
        backtrackable: false,
        cancellable: false,
      },
    },
  ],
});

const rows = [
  row('decide', { approvable: true }),
  row('both', { approvable: true, keep: true, remove: true }),
  row('merge', { keep: true, remove: true }),
  row('neither', {}),
];

const render = (data = rows, managesResources = false) =>
  mount(IndexReservation, {
    props: {
      reservations: {
        data,
        meta: {
          total: data.length,
          per_page: 20,
          current_page: 1,
          last_page: 1,
          from: 1,
          to: data.length,
        },
      },
      managesResources,
    } as never,
    global: {
      stubs: {
        ...commonStubs,
        CollectionPage,
        ReservationMergeDialog,
        ReservationDecisionDialog: true,
      },
    },
  });

async function tick(wrapper: ReturnType<typeof render>, ids: string[]) {
  wrapper.findComponent(CollectionPage).vm.$emit('update:selection', ids);
  await wrapper.vm.$nextTick();
  return wrapper.get('[data-testid="bulk"]');
}

describe('IndexReservation selection', () => {
  beforeEach(() => {
    navigation.canMerge = true;
    vi.mocked(usePage).mockReturnValue(createMockPage({ reservationCart: null }) as never);
  });

  it('lets a row be ticked when it can be decided on or merged', () => {
    const canSelect = render().findComponent(CollectionPage).props('canSelect') as (
      item: unknown,
    ) => boolean;

    expect(rows.map(canSelect)).toEqual([true, true, true, false]);
  });

  it('shows no checkboxes to someone who can neither decide nor merge', () => {
    expect(
      render([row('neither', {})])
        .findComponent(CollectionPage)
        .props('selectable'),
    ).toBe(false);
  });

  it('lets a keep-only row be ticked only when another row can be merged into it', async () => {
    const kept = row('kept', { keep: true });
    expect(
      render([kept, row('kept2', { keep: true })])
        .findComponent(CollectionPage)
        .props('selectable'),
    ).toBe(false);

    const wrapper = render([kept, row('merge', { keep: true, remove: true })]);
    expect(
      (await tick(wrapper, ['kept'])).get('[data-testid="merge-selected"]').attributes('disabled'),
    ).toBeDefined();
    expect(
      (await tick(wrapper, ['kept', 'merge']))
        .get('[data-testid="merge-selected"]')
        .attributes('disabled'),
    ).toBeUndefined();
  });

  it('offers both decisions and merging when the ticked rows allow both', async () => {
    const bulk = await tick(render(), ['both', 'merge']);

    expect(bulk.text()).toContain('reservations.actions.resolve');
    expect(bulk.find('[data-testid="merge-selected"]').exists()).toBe(true);
  });

  it('offers only merging for rows without a decision', async () => {
    const wrapper = render();
    const bulk = await tick(wrapper, ['merge']);

    expect(bulk.text()).not.toContain('reservations.actions.resolve');
    await bulk.get('[data-testid="merge-selected"]').trigger('click');
    expect(wrapper.findComponent(ReservationMergeDialog).props('records')).toMatchObject([
      { id: 'merge' },
    ]);
  });

  it('hides merging when a ticked row may not be merged, or the person may not merge', async () => {
    expect(
      (await tick(render(), ['decide', 'both'])).find('[data-testid="merge-selected"]').exists(),
    ).toBe(false);

    navigation.canMerge = false;
    expect(
      (await tick(render(rows, true), ['both', 'merge']))
        .find('[data-testid="merge-selected"]')
        .exists(),
    ).toBe(false);
  });
});
