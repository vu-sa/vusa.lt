import { usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import IndexUser from '../IndexUser.vue';

const rowAbilityState = vi.hoisted(() => ({ update: false, delete: false }));
vi.mock('@/Composables/useRowAbilities', () => ({
  useRowAbilities: () => ({
    can: (_id: string, ability: 'update' | 'delete') => rowAbilityState[ability],
    invalidate: vi.fn(),
  }),
}));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const state = vi.hoisted(() => ({
  trash: false,
  initialFilters: {} as Record<string, unknown>,
  setFilter: vi.fn(),
  items: [] as Record<string, unknown>[],
}));

vi.mock('@/Composables/useCollectionSource', () => ({
  isTrashView: () => state.trash,
  useDatabaseCollectionSource: () => ({
    items: ref(state.items),
    filters: ref(state.initialFilters),
    setFilter: state.setFilter,
    refresh: vi.fn(),
  }),
}));

vi.mock('@/Composables/useAdminNavigation', () => ({
  useAdminNavigation: () => ({ hasCollectionAction: () => true }),
}));

const CollectionPage = {
  props: ['quickFilters', 'source', 'rowActions', 'columns'],
  emits: ['quickFilter'],
  template:
    '<div><slot name="cell" :item="source.items.value[0]" :column="{ key: \'last_action\' }" /></div>',
};

const render = () =>
  mount(IndexUser, {
    props: {
      users: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
      deletedCount: 0,
    },
    global: {
      stubs: {
        ...commonStubs,
        CollectionPage,
        MergeRecordsDialog: true,
        CollectionConfirmAction: true,
      },
    },
  });

describe('IndexUser duplicate filter', () => {
  beforeEach(() => {
    state.trash = false;
    state.initialFilters = {};
    state.setFilter.mockReset();
    window.history.replaceState({}, '', '/mano/users');
  });

  it('offers duplicates alongside membership and changes only the duplicate selection', () => {
    const wrapper = render();
    const page = wrapper.findComponent(CollectionPage);

    expect(page.props('quickFilters').map((filter: { id: string }) => filter.id)).toEqual([
      'current',
      'former',
      'duplicates',
    ]);
    page.vm.$emit('quickFilter', 'duplicates');
    expect(state.setFilter).toHaveBeenCalledWith('duplicates', 'possible');
  });

  it('clears an active duplicate filter independently of membership', () => {
    state.initialFilters = { duplicates: 'possible', membership: 'former' };
    const wrapper = render();

    wrapper.findComponent(CollectionPage).vm.$emit('quickFilter', 'duplicates');
    expect(state.setFilter).toHaveBeenCalledWith('duplicates', undefined);
  });

  it('hides and clears the duplicate filter in trash', () => {
    state.trash = true;
    window.history.replaceState({}, '', '/mano/users?showDeleted=true&duplicates=possible');
    const wrapper = render();

    expect(
      wrapper
        .findComponent(CollectionPage)
        .props('quickFilters')
        .map((filter: { id: string }) => filter.id),
    ).toEqual(['current', 'former']);
    expect(state.setFilter).toHaveBeenCalledWith('duplicates', undefined);
  });
});

beforeEach(() => {
  rowAbilityState.update = false;
  rowAbilityState.delete = false;
  state.items = [{ id: 'u1', name: 'Narys', last_action: null }];
  vi.mocked(usePage).mockReturnValue(
    createMockPage({ auth: { user: { isSuperAdmin: false } } }) as never,
  );
});

afterEach(() => {
  vi.useRealTimers();
});

it.each([true, false])(
  'uses the full user update policy, independently of identity edits (%s)',
  (allowed) => {
    state.trash = false;
    rowAbilityState.update = allowed;
    const wrapper = render();
    const actions = wrapper.findComponent(CollectionPage).props('rowActions')({
      id: 'u1',
      name: 'Narys',
      can_update_identity: !allowed,
    });
    expect(actions.some((action) => action.role === 'edit')).toBe(allowed);
    expect(actions.find((action) => action.role === 'open')).toMatchObject({
      primary: true,
      href: route('users.show', 'u1'),
    });
    if (allowed) expect(actions.find((action) => action.role === 'edit')?.menuOnly).toBeUndefined();
    wrapper.unmount();
  },
);

describe('IndexUser last_action column', () => {
  it('exposes the hidden sortable last_action column only to super admins', () => {
    const regular = render();
    expect(
      regular
        .findComponent(CollectionPage)
        .props('columns')
        .some((c: { key: string }) => c.key === 'last_action'),
    ).toBe(false);
    regular.unmount();

    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { user: { isSuperAdmin: true } } }) as never,
    );
    const superAdmin = render();
    const col = superAdmin
      .findComponent(CollectionPage)
      .props('columns')
      .find((c: { key: string }) => c.key === 'last_action');
    expect(col).toMatchObject({
      key: 'last_action',
      sortField: 'last_action',
      defaultHidden: true,
    });
    superAdmin.unmount();
  });

  it('renders relative time with exact date-time title, or never when empty', () => {
    vi.useFakeTimers();
    vi.setSystemTime(new Date('2026-12-27T12:00:00Z'));
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { user: { isSuperAdmin: true } } }) as never,
    );

    state.items = [{ id: 'u1', name: 'Narys', last_action: '2026-12-25T10:30:00Z' }];
    const withTime = render();
    const span = withTime.get('span');
    expect(span.text()).toContain('prieš 2 d.');
    expect(span.attributes('title')).toBe('2026-12-25 12:30');
    withTime.unmount();

    state.items = [{ id: 'u2', name: 'Narys', last_action: null }];
    const empty = render();
    expect(empty.text()).toContain('users.last_action.never');
    empty.unmount();
  });
});
