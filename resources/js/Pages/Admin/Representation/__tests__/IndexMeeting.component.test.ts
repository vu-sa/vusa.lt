import { router, usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';

import IndexMeeting from '../IndexMeeting.vue';

const rowAbilityState = vi.hoisted(() => ({ update: false, delete: false }));
vi.mock('@/Composables/useRowAbilities', () => ({
  useRowAbilities: () => ({
    can: (_id: string, ability: 'update' | 'delete') => rowAbilityState[ability],
    invalidate: vi.fn(),
  }),
}));

vi.mock('@/Composables/apiRequest', async (importOriginal) => ({
  ...(await importOriginal<object>()),
  apiRequest: vi.fn().mockResolvedValue({ ok: true, status: 200, data: { items: [], omitted: 0 } }),
}));
vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const rows = vi.hoisted(() => ({
  items: [] as Record<string, unknown>[],
  refresh: vi.fn(),
  trash: true,
}));

vi.mock('@/Composables/useCollectionSource', () => ({
  isTrashView: () => rows.trash,
  useTypesenseCollectionSource: () => ({
    items: ref([]),
    query: ref(''),
    activeFilterCount: ref(0),
    filters: ref({}),
    directInstitutionIds: ref([]),
  }),
  useTrashCollectionSource: () => {
    const items = ref(rows.items);
    rows.refresh.mockImplementation(() => {
      items.value = [];
    });
    return { items, refresh: rows.refresh, hideItems: () => () => undefined };
  },
}));

const CollectionPageStub = {
  props: ['source', 'rowActions'],
  template:
    '<div><div v-for="item in source.items.value" :key="item.id" :data-row="item.id"><slot name="row" :item="item" :actions="rowActions?.(item) ?? []" /></div></div>',
};

function mountPage() {
  return mount(IndexMeeting, {
    props: { deletedCount: rows.items.length, recentlyChanged: [], defaultTenantShortnames: [] },
    global: {
      stubs: {
        ...commonStubs,
        CollectionConfirmAction: true,
        CollectionPage: CollectionPageStub,
      },
    },
  });
}

describe('meeting trash actions', () => {
  beforeEach(() => {
    rows.trash = true;
    vi.clearAllMocks();
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { can: { create: { meeting: false } } } }),
    );
  });

  it('restores an eligible row without requiring creation permission', async () => {
    rows.items = [{ id: 'm1', title: 'Posėdis', abilities: { restore: true, forceDelete: false } }];
    const wrapper = mountPage();
    const row = wrapper.findComponent(CollectionRowActions);

    expect(row.props('actions')[0]).toMatchObject({ label: 'common.restore', primary: true });
    row.vm.$emit('select', row.props('actions')[0].key);
    await flushPromises();
    expect(router.patch).toHaveBeenCalledWith(
      expect.stringContaining('meetings.restore'),
      {},
      expect.objectContaining({ preserveScroll: true }),
    );
    vi.mocked(router.patch).mock.calls.at(-1)?.[2].onSuccess(createMockPage());
    await wrapper.vm.$nextTick();
    expect(wrapper.find('[data-row="m1"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('does not offer restoration based on creation permission or another rows abilities', () => {
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { can: { create: { meeting: true } } } }),
    );
    rows.items = [
      { id: 'allowed', title: 'Posėdis', abilities: { restore: true, forceDelete: false } },
      { id: 'denied', title: 'Posėdis', abilities: { restore: false, forceDelete: false } },
    ];
    const wrapper = mountPage();

    expect(wrapper.find('[data-row="allowed"] button').exists()).toBe(true);
    expect(wrapper.find('[data-row="denied"] button').exists()).toBe(false);
  });
});

beforeEach(() => {
  rowAbilityState.update = false;
  rowAbilityState.delete = false;
});

it.each([true, false])(
  'offers a deep link to the meeting edit sheet only when allowed (%s)',
  (allowed) => {
    rows.trash = false;
    rowAbilityState.update = allowed;
    const wrapper = mountPage();
    const actions: AdminRecordAction[] = wrapper
      .findComponent(CollectionPageStub)
      .props('rowActions')({ id: 'm1', title: 'Posėdis' });
    expect(actions.some((action) => action.role === 'edit')).toBe(allowed);
    expect(actions.some((action) => action.role === 'open')).toBe(true);
    expect(actions.find((action) => action.key === 'copy-link')).toMatchObject({
      clipboard: { text: route('meetings.show', 'm1') },
    });
    wrapper.unmount();
  },
);
