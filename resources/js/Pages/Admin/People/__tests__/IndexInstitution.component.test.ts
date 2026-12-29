import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi, beforeEach } from 'vite-plus/test';
import { ref, toValue, type MaybeRefOrGetter } from 'vue';

import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { localizedRoute } from '@/Utils/LocalizedRoutes';

import IndexInstitution from '../IndexInstitution.vue';

const mergePermission = vi.hoisted(() => ({ allowed: false }));
vi.mock('@/Composables/useAdminNavigation', () => ({
  useAdminNavigation: () => ({
    activeWorkspace: ref(undefined),
    hasCollectionAction: () => mergePermission.allowed,
  }),
}));

const rowAbilityState = vi.hoisted(() => ({
  update: false,
  delete: false,
  reportActivity: false,
  isInternal: false,
}));
vi.mock('@/Composables/useRowAbilities', () => ({
  useRowAbilities: () => ({
    can: (_id: string, ability: keyof typeof rowAbilityState) => rowAbilityState[ability],
    invalidate: vi.fn(),
  }),
}));

const openActionWindow = vi.hoisted(() => vi.fn());
vi.mock('@/Composables/useActionWindow', () => ({
  useActionWindow: () => ({ open: openActionWindow }),
}));

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const typesense = vi.hoisted(() => ({
  baseFilterBy: undefined as unknown,
  defaultFilters: undefined as Record<string, string[]> | undefined,
  rows: [] as Record<string, unknown>[],
  filters: {} as Record<string, unknown>,
  setFilter: vi.fn(),
  scope: { isSuperAdmin: false, tenantIds: [1], institutionIds: [] as string[] },
}));
const subscription = vi.hoisted(() => ({ setFollowedMany: vi.fn(), toggleFollow: vi.fn() }));
const trash = vi.hoisted(() => ({ active: false, refresh: vi.fn() }));

vi.mock('@/Composables/useCollectionSource', () => ({
  isTrashView: () => trash.active,
  useTrashCollectionSource: () => {
    const items = ref(typesense.rows);
    trash.refresh.mockImplementation(() => {
      items.value = [];
    });
    return { items, refresh: trash.refresh, hideItems: () => () => undefined };
  },
  useTypesenseCollectionSource: (options: {
    baseFilterBy?: unknown;
    defaultFilters?: Record<string, string[]>;
  }) => {
    typesense.baseFilterBy = options.baseFilterBy;
    typesense.defaultFilters = options.defaultFilters;

    return {
      items: ref(typesense.rows),
      accessScope: ref(typesense.scope),
      filters: ref(typesense.filters),
      setFilter: typesense.setFilter,
    };
  },
}));

vi.mock('@/Composables/useInstitutionSubscription', () => ({
  useInstitutionSubscription: () => ({ ...subscription, bulkLoading: ref(false) }),
}));

/** The collection shell is covered by its own suite; here it only hands over its slots and events. */
const CollectionPageStub = {
  name: 'CollectionPage',
  props: ['source', 'quickFilters', 'selectable', 'rowActions'],
  emits: ['quickFilter'],
  template: `
    <div>
      <div v-for="item in source.items.value" :key="item.id" data-testid="row"><slot name="row" :item="item" :actions="rowActions?.(item) ?? []" view="rows" /></div>
      <div data-testid="cells" v-for="item in source.items.value" :key="'cell-' + item.id"><slot name="cell" :item="item" :column="{ key: 'name' }" /><slot name="cell" :item="item" :column="{ key: 'types' }" /><slot name="cell" :item="item" :column="{ key: 'tenant' }" /></div>
      <div data-testid="bulk"><slot name="bulk-actions" :selected="source.items.value" :clear="() => {}" /></div>
    </div>
  `,
};

const mountPage = (
  followedInstitutionIds: string[] = ['i1'],
  ownInstitutionIds: string[] = [],
  defaultTenantShortnames: string[] = [],
) =>
  mount(IndexInstitution, {
    props: {
      deletedCount: 0,
      followedInstitutionIds,
      ownInstitutionIds,
      defaultTenantShortnames,
      publicMeetingTypeIds: [7],
    },
    global: {
      stubs: {
        ...commonStubs,
        CollectionPage: CollectionPageStub,
        MergeRecordsDialog: true,
        CollectionConfirmAction: {
          props: ['dialog'],
          emits: ['confirm'],
          template:
            '<button v-if="dialog" data-testid="confirm-deletion" @click="$emit(\'confirm\')">Confirm deletion</button>',
        },
      },
    },
  });

const baseFilter = () => toValue(typesense.baseFilterBy as MaybeRefOrGetter<string | undefined>);

describe('IndexInstitution following', () => {
  beforeEach(() => {
    trash.active = false;
    mergePermission.allowed = false;
    rowAbilityState.reportActivity = false;
    rowAbilityState.isInternal = false;
    openActionWindow.mockClear();
    trash.refresh.mockReset();
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ auth: { can: { forceDelete: { institution: true } } } }),
    );
    typesense.rows = [
      { id: 'i1', name_lt: 'Senatas', tenant_id: 1 },
      { id: 'i2', name_lt: 'Taryba', tenant_id: 1 },
    ];
    subscription.setFollowedMany.mockReset().mockResolvedValue(true);
    window.history.replaceState({}, '', '/mano/institutions');
    typesense.filters = {};
    typesense.setFilter.mockReset();
  });

  it('only offers bulk merge for allowed selections within one unit', async () => {
    const reader = mountPage([]);
    expect(reader.get('[data-testid="bulk"]').text()).not.toContain('common.merge');
    reader.unmount();

    mergePermission.allowed = true;
    const admin = mountPage([]);
    const merge = admin.get('[data-testid="bulk"] button');
    await merge.trigger('click');
    const dialog = admin.getComponent({ name: 'MergeRecordsDialog' });
    expect(dialog.props('records')).toEqual([
      expect.objectContaining({ id: 'i1', label: 'Senatas' }),
      expect.objectContaining({ id: 'i2', label: 'Taryba' }),
    ]);
    admin.unmount();

    typesense.rows = [
      { id: 'i1', name_lt: 'Senatas', tenant_id: 1 },
      { id: 'i2', name_lt: 'Taryba', tenant_id: 2 },
    ];
    const mixed = mountPage([]);
    expect(mixed.get('[data-testid="bulk"] button').attributes('disabled')).toBeDefined();
    expect(mixed.get('[data-slot="merge-blocked"]').text()).toBe('institutions.merge.tenant');
    mixed.unmount();
  });

  it('allows archived and tenantless sources when there is a live target', async () => {
    mergePermission.allowed = true;
    typesense.rows = [
      { id: 'i1', name_lt: 'Senatas', tenant_id: 1 },
      { id: 'i2', name_lt: 'Taryba', is_active: false },
    ];
    const archived = mountPage([]);
    const merge = archived.get('[data-testid="bulk"] button');
    expect(merge.attributes('disabled')).toBeUndefined();
    await merge.trigger('click');
    expect(archived.getComponent({ name: 'MergeRecordsDialog' }).props('keepableIds')).toEqual([
      'i1',
    ]);
    archived.unmount();

    typesense.rows = [
      { id: 'i1', name_lt: 'Senatas', tenant_id: 1, is_active: false },
      { id: 'i2', name_lt: 'Taryba', tenant_id: 1, is_active: false },
    ];
    const allArchived = mountPage([]);
    expect(allArchived.get('[data-testid="bulk"] button').attributes('disabled')).toBeDefined();
    expect(allArchived.get('[data-slot="merge-blocked"]').text()).toBe(
      'institutions.merge.target_archived',
    );
    allArchived.unmount();

    typesense.rows = [{ id: 'i1', name_lt: 'Senatas', tenant_id: 1 }];
    const single = mountPage([]);
    expect(single.get('[data-testid="bulk"] button').attributes('disabled')).toBeDefined();
    expect(single.find('[data-slot="merge-blocked"]').exists()).toBe(false);
    single.unmount();
  });

  it('keeps merging out of a single row menu', () => {
    mergePermission.allowed = true;
    const wrapper = mountPage([]);
    const actions = wrapper.findComponent(CollectionPageStub).props('rowActions')({
      id: 'i1',
      name_lt: 'Senatas',
    });
    expect(actions.some((action: { key: string }) => action.key === 'merge')).toBe(false);
    wrapper.unmount();
  });

  it.each(['lt', 'en'])(
    'renders institution names and types in %s in rows and table cells',
    (locale) => {
      vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale } }));
      typesense.rows = [
        {
          id: 'i1',
          name_lt: 'Taryba',
          name_en: 'Council',
          tenant_id: 1,
          tenant_shortname: 'VU SA MIF',
          type_titles: ['Komitetas'],
          type_titles_lt: ['Komitetas'],
          type_titles_en: ['Committee'],
        },
      ];
      const wrapper = mountPage([]);

      for (const selector of ['[data-testid="row"]', '[data-testid="cells"]']) {
        expect(wrapper.get(selector).text()).toContain(locale === 'en' ? 'Council' : 'Taryba');
        expect(wrapper.get(selector).text()).toContain(locale === 'en' ? 'Committee' : 'Komitetas');
        expect(wrapper.get(selector).text()).toContain('VU SA MIF');
      }
      wrapper.unmount();
    },
  );

  it.each([true, false])(
    'offers activity recording only when the server allows it (%s)',
    async (allowed) => {
      rowAbilityState.reportActivity = allowed;
      rowAbilityState.isInternal = true;
      const wrapper = mountPage([]);
      const row = wrapper.get('[data-testid="row"]');
      const activity = row.find('[data-testid="dropdown-menu-content"] [data-action="activity"]');
      expect(activity.exists()).toBe(allowed);
      expect(row.get('[data-action="public"] a').attributes('href')).toBe(
        localizedRoute(
          'contacts.institution',
          {
            institution: 'i1',
            subdomain: 'www',
          },
          'lt',
        ),
      );

      if (allowed) {
        await activity.trigger('click');
        expect(openActionWindow).toHaveBeenCalledWith({
          flow: 'institution.report',
          institution: { id: 'i1', name: 'Senatas', isInternal: true },
        });
      }
      wrapper.unmount();
    },
  );

  it('offers no public page for an inactive institution', () => {
    typesense.rows = [{ id: 'i1', name_lt: 'Senatas', tenant_id: 1, is_active: false }];
    const wrapper = mountPage([]);
    expect(wrapper.find('[data-testid="row"] [data-action="public"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('removes permanently deleted institutions from the trash without a page refresh', async () => {
    trash.active = true;
    typesense.rows = [{ id: 'i1', name_lt: 'Senatas', tenant_id: 1 }];
    const wrapper = mountPage([]);

    await wrapper
      .get('[data-testid="dropdown-menu-content"] [data-action^="forceDelete:"]')
      .trigger('click');
    await wrapper.get('[data-testid="confirm-deletion"]').trigger('click');

    const options = vi.mocked(router.delete).mock.calls.at(-1)?.[1];
    expect(wrapper.findAll('[data-testid="row"]')).toHaveLength(1);
    options.onSuccess(createMockPage());
    await wrapper.vm.$nextTick();

    expect(trash.refresh).toHaveBeenCalledOnce();
    expect(wrapper.findAll('[data-testid="row"]')).toHaveLength(0);
    wrapper.unmount();
  });

  it('keeps untitled institutions identifiable by their searchable alias or record id', () => {
    typesense.rows = [
      { id: 'i1', name_lt: '', name_en: '', alias: 'institucija-legacy', tenant_id: 1 },
      { id: 'i2', name_lt: '   ', name_en: null, tenant_id: 1 },
    ];
    const wrapper = mountPage([]);
    expect(wrapper.text()).toContain('Be pavadinimo · institucija-legacy');
    expect(wrapper.text()).toContain('Be pavadinimo · i2');
    expect(
      wrapper
        .findAllComponents({ name: 'CollectionPrimaryCell' })
        .map((cell) => cell.props('titleLines')),
    ).toEqual([2, 2, 2, 2]);
  });

  it('marks followed rows and counts them on the quick filter', () => {
    const wrapper = mountPage(['i1']);

    expect(wrapper.findAll('[data-slot="institution-followed"]')).toHaveLength(1);
    expect(wrapper.findComponent(CollectionPageStub).props('quickFilters')).toEqual([
      { id: 'followed', label: 'Sekamos · 1', active: false },
    ]);
  });

  it('narrows Typesense to the followed ids while "Sekamos" is on, and remembers it in the URL', async () => {
    const wrapper = mountPage(['i1', 'i3']);
    expect(baseFilter()).toBeUndefined();

    wrapper.findComponent(CollectionPageStub).vm.$emit('quickFilter', 'followed');
    await wrapper.vm.$nextTick();

    expect(baseFilter()).toBe('id:=[i1,i3]');
    expect(new URLSearchParams(window.location.search).get('followed')).toBe('1');
  });

  it('matches nothing, rather than everything, when "Sekamos" is on with no follows', () => {
    window.history.replaceState({}, '', '/mano/institutions?followed=1');
    mountPage([]);

    expect(baseFilter()).toBe('id:=[__none__]');
  });

  it('narrows Typesense to the user own institutions when "?mine=1" is active and skips default tenant filters', async () => {
    window.history.replaceState({}, '', '/mano/institutions?mine=1');
    const wrapper = mountPage(['i3'], ['i1', 'i2'], ['VU SA MIF']);

    expect(baseFilter()).toBe('id:=[i1,i2]');
    expect(typesense.defaultFilters).toEqual({ is_archived: ['false'] });
    expect(wrapper.findComponent(CollectionPageStub).props('quickFilters')).toEqual([
      { id: 'mine', label: 'Mano institucijos · 2', active: true },
      { id: 'followed', label: 'Sekamos · 1', active: false },
    ]);

    wrapper.findComponent(CollectionPageStub).vm.$emit('quickFilter', 'followed');
    await wrapper.vm.$nextTick();

    expect(baseFilter()).toBe('id:=[i3]');
    expect(new URLSearchParams(window.location.search).get('mine')).toBeNull();
    expect(new URLSearchParams(window.location.search).get('followed')).toBe('1');
  });

  it('drops the default unit facet when "Mano institucijos" is turned on, as a direct ?mine=1 visit does', async () => {
    typesense.filters = { tenant_shortname: ['VU SA MIF'] };
    const wrapper = mountPage([], ['i1'], ['VU SA MIF']);

    wrapper.findComponent(CollectionPageStub).vm.$emit('quickFilter', 'mine');
    await wrapper.vm.$nextTick();

    expect(typesense.setFilter).toHaveBeenCalledWith('tenant_shortname', undefined);
  });

  it('keeps a unit facet the user picked when turning on "Mano institucijos"', async () => {
    typesense.filters = { tenant_shortname: ['VU SA FsF'] };
    const wrapper = mountPage([], ['i1'], ['VU SA MIF']);

    wrapper.findComponent(CollectionPageStub).vm.$emit('quickFilter', 'mine');
    await wrapper.vm.$nextTick();

    expect(typesense.setFilter).not.toHaveBeenCalled();
  });

  it('matches nothing when "?mine=1" is active with no assigned institutions', () => {
    window.history.replaceState({}, '', '/mano/institutions?mine=1');
    mountPage([], []);

    expect(baseFilter()).toBe('id:=[__none__]');
  });

  it('follows only the selected rows not followed yet, in one request', async () => {
    const wrapper = mountPage(['i1']);

    await wrapper.find('[data-testid="bulk"] button').trigger('click');

    expect(subscription.setFollowedMany).toHaveBeenCalledWith(['i2'], true);
    await vi.waitFor(() =>
      expect(wrapper.findAll('[data-slot="institution-followed"]')).toHaveLength(2),
    );
  });

  it('offers following only where the meetings are public or the user reaches the institution', async () => {
    typesense.rows = [
      { id: 'mine', name_lt: 'Mano', tenant_id: 1 },
      { id: 'public', name_lt: 'Vieša', tenant_id: 2, type_ids: [7] },
      { id: 'closed', name_lt: 'Uždara', tenant_id: 2 },
    ];
    const wrapper = mountPage([]);

    const offersFollow = wrapper
      .findAllComponents({ name: 'CollectionRowActions' })
      .map((actions) =>
        (actions.props('actions') as { key: string }[]).some((action) => action.key === 'follow'),
      );
    expect(offersFollow).toEqual([true, true, false]);

    await wrapper.find('[data-testid="bulk"] button').trigger('click');
    expect(subscription.setFollowedMany).toHaveBeenCalledWith(['mine', 'public'], true);
  });
});

beforeEach(() => {
  rowAbilityState.update = false;
  rowAbilityState.delete = false;
});

it.each([true, false])('offers edit only for allowed live institution rows (%s)', (allowed) => {
  trash.active = false;
  typesense.rows = [];
  rowAbilityState.update = allowed;
  const wrapper = mountPage([]);
  const actions = wrapper.findComponent(CollectionPageStub).props('rowActions')({
    id: 'i1',
    name_lt: 'Taryba',
  });
  expect(actions.some((action) => action.role === 'edit')).toBe(allowed);
  expect(actions.some((action) => action.role === 'open')).toBe(true);
  wrapper.unmount();
});
