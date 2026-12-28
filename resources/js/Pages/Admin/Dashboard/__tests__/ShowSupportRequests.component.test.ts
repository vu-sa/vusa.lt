import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi, afterEach } from 'vite-plus/test';

import ShowSupportRequests from '@/Pages/Admin/Dashboard/ShowSupportRequests.vue';
import { scopedGlobals } from '@/tests/helpers/scopedGlobals';
import { commonStubs } from '@/tests/stubs';

const { stubGlobal, restoreGlobals } = scopedGlobals();
afterEach(restoreGlobals);

const rowAbilityState = vi.hoisted(() => ({ update: false, delete: false }));
vi.mock('@/Composables/useRowAbilities', () => ({
  useRowAbilities: () => ({
    can: (_id: string, ability: 'update' | 'delete') => rowAbilityState[ability],
    invalidate: vi.fn(),
  }),
}));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

beforeEach(() => {
  stubGlobal('route', (name: string) => `/mocked/${name}`);
});

const request = {
  id: 'support-1',
  support_service_id: 1,
  support_request_type_id: 1,
  support_request_area_id: 1,
  visibility: 'private' as const,
  status: 'new' as const,
  title: 'Prisijungimo klaida',
  description: 'Negaliu prisijungti.',
  created_at: '2026-09-10T10:00:00Z',
  creator: { id: 'user-1', name: 'Justinas Kavoliūnas' },
  type: { id: 1, name: 'Klaida' },
  area: { id: 1, name: 'Svetainė' },
};

const CollectionPageStub = {
  name: 'CollectionPage',
  props: ['source', 'quickFilters', 'title', 'rowActions'],
  emits: ['quickFilter'],
  template:
    '<div><div v-for="item in source.items.value" :key="item.id" data-testid="row"><slot name="row" :item="item" :actions="rowActions?.(item) ?? []" /></div></div>',
};

const createWrapper = (tabCounts = { all: 4, mine: 1 }) =>
  mount(ShowSupportRequests, {
    props: {
      requests: {
        data: [request],
        total: 1,
        per_page: 20,
        current_page: 1,
        last_page: 1,
        from: 1,
        to: 1,
      },
      currentTab: 'all',
      tabCounts,
      statusCounts: { new: 2, reviewing: 1, planned: 0, in_progress: 1, done: 0, declined: 0 },
      filters: {},
      sorting: [{ id: 'created_at', desc: true }],
      types: [{ id: 1, name: 'Klaida' }],
      areas: [{ id: 1, name: 'Svetainė' }],
      assignees: [],
      statusOptions: [
        { value: 'new', label: 'Naujas', badgeVariant: 'sky' },
        { value: 'reviewing', label: 'Peržiūrima', badgeVariant: 'warning' },
        { value: 'planned', label: 'Suplanuota', badgeVariant: 'zinc' },
        { value: 'in_progress', label: 'Vykdoma', badgeVariant: 'amber' },
        { value: 'done', label: 'Išspręsta', badgeVariant: 'success' },
        { value: 'declined', label: 'Atmesta', badgeVariant: 'destructive' },
      ],
    },
    global: { stubs: { ...commonStubs, CollectionPage: CollectionPageStub } },
  });

beforeEach(() => {
  vi.mocked(router.get).mockClear();
});

describe('support request dashboard', () => {
  it('starts on all and renders the request rows', () => {
    const wrapper = createWrapper();

    expect(wrapper.findComponent(CollectionPageStub).props('quickFilters')).toEqual([
      { id: 'all', label: 'Visi · 4', active: true },
      { id: 'mine', label: 'Mano pranešimai · 1', active: false },
    ]);
    expect(wrapper.text()).toContain('Prisijungimo klaida');
    expect(wrapper.text()).toContain('Justinas Kavoliūnas');
    expect(wrapper.text()).toContain('Privatu');
  });

  it('omits zero counts from quick filter labels', () => {
    const wrapper = createWrapper({ all: 0, mine: 0 });
    expect(wrapper.findComponent(CollectionPageStub).props('quickFilters')).toEqual([
      { id: 'all', label: 'Visi', active: true },
      { id: 'mine', label: 'Mano pranešimai', active: false },
    ]);
    wrapper.unmount();
  });

  it('changes tabs through the collection quick filters', async () => {
    const wrapper = createWrapper();
    wrapper.findComponent(CollectionPageStub).vm.$emit('quickFilter', 'mine');

    expect(router.get).toHaveBeenCalledWith(
      '/mocked/mySupportRequests.index',
      { tab: 'mine' },
      { preserveState: false },
    );
  });
});

beforeEach(() => {
  rowAbilityState.update = false;
  rowAbilityState.delete = false;
});

it.each([true, false])(
  'offers support request edit and delete only when allowed (%s)',
  (allowed) => {
    rowAbilityState.update = allowed;
    rowAbilityState.delete = allowed;
    const wrapper = createWrapper();
    const actions = wrapper.findComponent(CollectionPageStub).props('rowActions')(request);
    expect(actions[0]).toMatchObject({ role: 'open', primary: true, label: 'common.open' });
    expect(actions.some((action) => action.role === 'edit')).toBe(allowed);
    if (allowed) expect(actions.find((action) => action.role === 'edit')?.menuOnly).toBeUndefined();
    expect(actions.some((action) => action.destructive)).toBe(allowed);
    wrapper.unmount();
  },
);
