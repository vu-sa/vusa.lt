import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { transChoice } from 'laravel-vue-i18n';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ref } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

import IndexDuty from '../IndexDuty.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const state = vi.hoisted(() => ({
  initialFilters: {} as Record<string, unknown>,
  setFilter: vi.fn(),
  sourceOptions: {} as Record<string, unknown>,
  refresh: vi.fn(),
}));

vi.mock('@/Composables/useCollectionSource', () => ({
  useDatabaseCollectionSource: (options: Record<string, unknown>) => {
    state.sourceOptions = options;
    const items = ref((options.initial as { items: unknown[] }).items);
    state.refresh.mockImplementation(() => {
      items.value = [];
    });
    return {
      items,
      filters: ref(state.initialFilters),
      query: ref(''),
      activeFilterCount: ref(0),
      setFilter: state.setFilter,
      refresh: state.refresh,
      hideItems: () => () => undefined,
    };
  },
}));

vi.mock('@/Composables/useAdminNavigation', () => ({
  useAdminNavigation: () => ({ hasCollectionAction: () => true }),
}));

const CollectionPage = {
  props: ['quickFilters', 'source', 'rowActions'],
  emits: ['quickFilter'],
  template:
    '<div><div v-for="item in source.items.value" :key="item.id" data-testid="row"><slot name="row" :item="item" :actions="rowActions?.(item) ?? []" /></div></div>',
};

const MergeRecordsDialog = {
  props: ['open', 'records', 'initialTargetId'],
  emits: ['close', 'merged'],
  template: '<div />',
};

const duty = (id: string, lt: string, overrides: Record<string, unknown> = {}) => ({
  id,
  name: { lt, en: lt },
  dutiables_count: 0,
  current_users_count: 0,
  institution: { id: 'i1', name: { lt: 'VU SA MIF' } },
  can_view_institution: true,
  ...overrides,
});

const render = (props: Record<string, unknown> = {}) =>
  mount(IndexDuty, {
    props: {
      duties: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
      dutyTypes: [],
      deletedCount: 0,
      ...props,
    },
    global: {
      stubs: {
        ...commonStubs,
        CollectionPage,
        MergeRecordsDialog,
        ConfirmDialog: {
          props: ['open'],
          emits: ['confirm'],
          template:
            '<button v-if="open" data-testid="confirm-deletion" @click="$emit(\'confirm\')">Confirm deletion</button>',
        },
      },
    },
  });

const quickFilterIds = (wrapper: ReturnType<typeof mount>) =>
  wrapper
    .findComponent(CollectionPage)
    .props('quickFilters')
    .map((filter: { id: string }) => filter.id);

describe('IndexDuty', () => {
  beforeEach(() => {
    state.initialFilters = {};
    state.setFilter.mockReset();
    state.refresh.mockReset();
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { can: { forceDelete: { duty: true } } } }),
    );
    window.history.replaceState({}, '', '/mano/duties');
  });

  it('refreshes the trash rows after permanently deleting a duty', async () => {
    const wrapper = render({
      showDeleted: true,
      duties: {
        data: [duty('d1', 'Koordinatorius')],
        meta: { total: 1, per_page: 20, current_page: 1, last_page: 1 },
      },
    });

    await wrapper
      .get('[data-testid="dropdown-menu-content"] [data-action^="forceDelete"]')
      .trigger('click');
    await wrapper.get('[data-testid="confirm-deletion"]').trigger('click');
    const options = vi.mocked(router.delete).mock.calls.at(-1)?.[1];
    expect(wrapper.findAll('[data-testid="row"]')).toHaveLength(1);

    options.onSuccess(createMockPage());
    await wrapper.vm.$nextTick();

    expect(state.refresh).toHaveBeenCalledOnce();
    expect(wrapper.findAll('[data-testid="row"]')).toHaveLength(0);
    wrapper.unmount();
  });

  it('offers possible duplicates as a data-quality quick filter', () => {
    const wrapper = render();

    expect(quickFilterIds(wrapper)).toEqual([
      'vacant',
      'untyped',
      'history',
      'possible_duplicates',
    ]);
    wrapper.findComponent(CollectionPage).vm.$emit('quickFilter', 'possible_duplicates');
    expect(state.setFilter).toHaveBeenCalledWith('data_quality', 'possible_duplicates');
  });

  it('toggles duties with a changed history', () => {
    const wrapper = render();

    wrapper.findComponent(CollectionPage).vm.$emit('quickFilter', 'history');
    expect(state.setFilter).toHaveBeenCalledWith('history', 'any');
  });

  it('offers editing on the rows the user may edit', () => {
    const wrapper = mount(IndexDuty, {
      props: {
        duties: { data: [], meta: { total: 0, per_page: 20, current_page: 1, last_page: 1 } },
        dutyTypes: [],
        deletedCount: 0,
      },
      global: {
        stubs: {
          ...commonStubs,
          MergeRecordsDialog,
          ConfirmDialog: true,
          CollectionPage: {
            props: ['rowActions'],
            template: `<div>
          <slot name="row" :item="{ ...row, id: 'editable', can_update: true }" :actions="rowActions({ ...row, id: 'editable', can_update: true })" />
          <slot name="row" :item="{ ...row, id: 'readonly', can_update: false }" :actions="rowActions({ ...row, id: 'readonly', can_update: false })" />
        </div>`,
            data: () => ({ row: duty('x', 'Koordinatorius') }),
          },
        },
      },
    });

    const keys = wrapper
      .findAllComponents({ name: 'CollectionRowActions' })
      .map((actions) => actions.props('actions').map((action: { key: string }) => action.key));
    expect(keys).toEqual([['open', 'edit', 'archive'], ['open']]);
    const actions = wrapper.findAllComponents({ name: 'CollectionRowActions' })[0].props('actions');
    expect(actions.find((action) => action.key === 'open')).toMatchObject({ primary: true });
    expect(actions.find((action) => action.key === 'edit')?.menuOnly).toBeUndefined();
    const rows = wrapper.findAll('[data-slot="collection-row-actions"]');
    expect(actions.find((action) => action.key === 'edit').href).toBe(
      route('duties.edit', 'editable'),
    );
    expect(rows[1].find('[data-action="edit"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('marks archived duties, hides them by default and states the status only in the preview', () => {
    const item = { ...duty('d1', 'Koordinatorius'), is_active: false, can_update: true };
    const wrapper = mount(IndexDuty, {
      props: {
        duties: {
          data: [item as never],
          meta: { total: 1, per_page: 20, current_page: 1, last_page: 1 },
        },
        dutyTypes: [],
      },
      global: {
        stubs: {
          ...commonStubs,
          MergeRecordsDialog,
          ConfirmDialog: true,
          CollectionPage: {
            name: 'CollectionPage',
            props: ['source', 'rowActions', 'columns', 'rowMuted'],
            template: `<div>
          <div data-testid="row"><slot name="row" :item="source.items.value[0]" :actions="rowActions(source.items.value[0])" view="preview" /></div>
          <div data-testid="cells"><slot v-for="column in columns" name="cell" :item="source.items.value[0]" :column="column" /></div>
          <div data-testid="preview"><slot name="preview" :item="source.items.value[0]" :actions="rowActions(source.items.value[0])" /></div>
        </div>`,
          },
        },
      },
    });
    const page = wrapper.findComponent({ name: 'CollectionPage' });
    expect(page.props('rowMuted')(item)).toBe(true);
    expect(page.props('columns').map((column) => column.key)).not.toContain('status');
    expect(state.sourceOptions.defaultFilters).toEqual({ is_archived: '0' });
    expect(state.sourceOptions.facets).toEqual(
      expect.arrayContaining([
        expect.objectContaining({
          field: 'is_archived',
          label: 'Būsena',
          values: [
            { value: '0', label: 'archive.live' },
            { value: '1', label: 'common.archive.status' },
          ],
        }),
      ]),
    );
    expect(
      wrapper.get('[data-testid="row"]').find('[data-slot="duty-inactive-mark"]').exists(),
    ).toBe(true);
    expect(
      wrapper.get('[data-testid="row"]').find('[data-slot="collection-row-actions"]').exists(),
    ).toBe(false);
    expect(wrapper.get('[data-testid="row"]').find('[data-status-role]').exists()).toBe(false);
    expect(wrapper.get('[data-testid="cells"]').find('[data-status-role]').exists()).toBe(false);
    expect(wrapper.get('[data-testid="preview"]').find('[data-status-role]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('hides and clears the duplicate filter in trash', () => {
    state.initialFilters = { data_quality: 'possible_duplicates' };
    const wrapper = render({ showDeleted: true });

    expect(quickFilterIds(wrapper)).toEqual(['vacant', 'untyped', 'history']);
    expect(state.setFilter).toHaveBeenCalledWith('data_quality', undefined);
  });

  it('offers the available types and no type through the shared filter panel', () => {
    const wrapper = render({
      dutyTypes: [{ id: 10, title: { lt: 'Studentų atstovas', en: 'Student representative' } }],
    });

    expect(state.sourceOptions.facets).toEqual(
      expect.arrayContaining([
        expect.objectContaining({
          field: 'duty_type_id',
          single: true,
          values: [
            { value: 'none', label: expect.any(String) },
            { value: '10', label: 'Studentų atstovas' },
          ],
        }),
      ]),
    );
    wrapper.findComponent(CollectionPage).vm.$emit('quickFilter', 'untyped');
    expect(state.setFilter).toHaveBeenCalledWith('duty_type_id', 'none');
  });

  it('clears the no-type quick filter when selected again', () => {
    state.initialFilters = { duty_type_id: 'none' };
    const wrapper = render();

    wrapper.findComponent(CollectionPage).vm.$emit('quickFilter', 'untyped');
    expect(state.setFilter).toHaveBeenCalledWith('duty_type_id', undefined);
  });

  it('opens the merge dialog from a "merge into this one" link, then drops the link from the URL', async () => {
    window.history.replaceState({}, '', '/mano/duties?merge=1&source=d2&target=d1');
    const wrapper = render({
      mergePreset: {
        target_id: 'd1',
        duties: [duty('d1', 'Koordinatorius'), duty('d2', 'Koordinatorė')],
      },
    });
    const dialog = wrapper.findComponent(MergeRecordsDialog);

    expect(dialog.props('open')).toBe(true);
    expect(dialog.props('initialTargetId')).toBe('d1');
    expect(dialog.props('records').map((record: { id: string }) => record.id)).toEqual([
      'd1',
      'd2',
    ]);

    dialog.vm.$emit('close');
    await wrapper.vm.$nextTick();

    expect(wrapper.findComponent(MergeRecordsDialog).props('open')).toBe(false);
    expect(window.location.search).toBe('');
  });

  it('links the institution in both row and table views and displays active holder counts', () => {
    const occupied = duty('d1', 'Pirmininkas', { current_users_count: 2, dutiables_count: 5 });
    const vacant = duty('d2', 'Koordinatorius', {
      current_users_count: 0,
      dutiables_count: 3,
      is_active: true,
    });
    const inactiveVacant = duty('d3', 'Buvusios pareigos', {
      current_users_count: 0,
      dutiables_count: 0,
      is_active: false,
    });
    const withHistory = duty('d4', 'Atstovas', {
      current_users_count: 1,
      members_total: 3,
      types: [{ id: 1, title: { lt: 'Studentų atstovai', en: 'Student representatives' } }],
    });

    const wrapper = mount(IndexDuty, {
      props: {
        duties: {
          data: [occupied as never, vacant as never, inactiveVacant as never, withHistory as never],
          meta: { total: 4, per_page: 20, current_page: 1, last_page: 1 },
        },
        dutyTypes: [],
      },
      global: {
        stubs: {
          ...commonStubs,
          MergeRecordsDialog,
          ConfirmDialog: true,
          CollectionPage: {
            name: 'CollectionPage',
            props: ['source', 'rowActions', 'columns'],
            template: `<div>
          <div v-for="item in source.items.value" :key="item.id" :data-duty-id="item.id">
            <div data-testid="row"><slot name="row" :item="item" :actions="rowActions(item)" view="rows" /></div>
            <div data-testid="cells"><slot v-for="column in columns" name="cell" :item="item" :column="column" /></div>
          </div>
        </div>`,
          },
        },
      },
    });

    const occupiedBlock = wrapper.get('[data-duty-id="d1"]');
    expect(
      occupiedBlock.get('[data-slot="duty-row-institution-link"]').attributes('href'),
    ).toContain('institutions.show');
    expect(occupiedBlock.get('[data-slot="duty-row-institution-link"]').text()).toBe('VU SA MIF');
    expect(
      occupiedBlock.get('[data-slot="duty-cell-institution-link"]').attributes('href'),
    ).toContain('institutions.show');
    expect(occupiedBlock.get('[data-slot="duty-cell-institution-link"]').text()).toBe('VU SA MIF');
    expect(occupiedBlock.get('[data-slot="duty-occupancy-cell"]').text()).toBe(
      'dutiables.members_count',
    );
    // Counts current holders, not every assignment the duty ever had (dutiables_count: 5).
    expect(vi.mocked(transChoice)).toHaveBeenCalledWith('dutiables.members_count', 2, {
      count: '2',
    });
    expect(vi.mocked(transChoice)).not.toHaveBeenCalledWith(
      'dutiables.members_count',
      5,
      expect.anything(),
    );

    expect(wrapper.get('[data-duty-id="d2"] [data-slot="duty-occupancy-cell"]').text()).toBe(
      'Neužimta',
    );
    expect(wrapper.get('[data-duty-id="d3"] [data-slot="duty-occupancy-cell"]').text()).toBe('—');
    const history = wrapper.get('[data-duty-id="d4"] [data-testid="cells"]');
    expect(history.get('[data-testid="member-terms-summary"]').text()).toContain(':count iš viso');
    expect(history.text()).toContain('Studentų atstovai');
    expect(wrapper.getComponent({ name: 'CollectionPage' }).props('columns')).toContainEqual(
      expect.objectContaining({ key: 'types', defaultHidden: true }),
    );
    wrapper.unmount();
  });

  it('names an institution the viewer cannot open without linking it', () => {
    const wrapper = mount(IndexDuty, {
      props: {
        duties: {
          data: [duty('d1', 'Pirmininkas', { can_view_institution: false }) as never],
          meta: { total: 1, per_page: 20, current_page: 1, last_page: 1 },
        },
        dutyTypes: [],
      },
      global: {
        stubs: {
          ...commonStubs,
          MergeRecordsDialog,
          ConfirmDialog: true,
          CollectionPage: {
            props: ['source', 'rowActions', 'columns'],
            template: `<div>
          <div data-testid="row"><slot name="row" :item="source.items.value[0]" :actions="rowActions(source.items.value[0])" view="rows" /></div>
          <div data-testid="cells"><slot v-for="column in columns" name="cell" :item="source.items.value[0]" :column="column" /></div>
        </div>`,
          },
        },
      },
    });

    expect(wrapper.find('[data-slot="duty-row-institution-link"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="duty-cell-institution-link"]').exists()).toBe(false);
    expect(wrapper.get('[data-testid="row"]').text()).toContain('VU SA MIF');
    expect(wrapper.get('[data-testid="cells"]').text()).toContain('VU SA MIF');
    wrapper.unmount();
  });
});
