import { router } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { computed, ref } from 'vue';

import CollectionConfirmAction from '@/Components/Collection/CollectionConfirmAction.vue';
import CollectionResults from '@/Components/Collection/CollectionResults.vue';
import type { CollectionSource } from '@/Composables/useCollectionSource';
import { defaultPageProps } from '@/mocks/defaultPageProps';
import { commonStubs } from '@/tests/stubs';

import CollectionPage from '../CollectionPage.vue';

const media = vi.hoisted(() => ({ md: true, xl: false }));

vi.mock('@vueuse/core', async (importOriginal) => {
  const actual = await importOriginal<Record<string, unknown>>();
  const { computed: vueComputed } = await import('vue');

  return {
    ...actual,
    useMediaQuery: (query: string) =>
      vueComputed(() =>
        query === '(min-width: 48rem)' ? media.md : query === '(min-width: 80rem)' && media.xl,
      ),
  };
});

const trashAbilities = ref<Record<string, { restore: boolean; forceDelete: boolean }>>({});

vi.mock('@/Composables/useBatchedAbilities', () => ({
  useBatchedAbilities: () => ({
    can: (id: string, ability: 'restore' | 'forceDelete') =>
      trashAbilities.value[id]?.[ability] === true,
    isResolved: (id: string) => Object.hasOwn(trashAbilities.value, id),
    invalidate: vi.fn(),
  }),
}));

interface Item {
  id: string;
  name: string;
}

function makeSource(overrides: Partial<Record<keyof CollectionSource<Item>, unknown>> = {}) {
  const spies = {
    search: vi.fn(),
    toggleFilter: vi.fn(),
    setFilter: vi.fn(),
    clearFilters: vi.fn(),
    clearChip: vi.fn(),
    setSortBy: vi.fn(),
    loadMore: vi.fn(),
    refresh: vi.fn(),
  };

  const source = {
    items: ref<Item[]>([
      { id: 'a', name: 'Pirmas' },
      { id: 'b', name: 'Antras' },
    ]),
    total: ref(2),
    isLoading: ref(false),
    isLoadingMore: ref(false),
    hasMore: ref(false),
    hasSearched: ref(true),
    error: ref<string | null>(null),
    query: ref(''),
    filters: ref({}),
    facets: computed(() => []),
    chips: computed(() => []),
    activeFilterCount: ref(0),
    sortBy: ref('start_time:desc'),
    sortOptions: computed(() => [
      { value: 'start_time:desc', label: 'Naujausi pirmi' },
      { value: 'start_time:asc', label: 'Seniausi pirmi' },
    ]),
    ...spies,
    ...overrides,
  } as unknown as CollectionSource<Item>;

  return { source, spies };
}

const mounted: { unmount: () => void }[] = [];

afterEach(() => {
  mounted.splice(0).forEach((wrapper) => {
    try {
      wrapper.unmount();
    } catch {
      // Already unmounted by the test itself.
    }
  });
});

function mountPage(
  source: CollectionSource<Item>,
  extra: Record<string, unknown> = {},
  slots: Record<string, string | undefined> = {},
) {
  const wrapper = mount(CollectionPage as never, {
    props: {
      source,
      collection: 'test',
      eyebrow: 'ViSAK · Posėdžiai',
      title: 'Posėdžiai',
      defaultView: 'rows',
      itemKey: (item: Item) => item.id,
      columns: [{ key: 'name', label: 'Pavadinimas' }],
      ...extra,
    },
    slots: Object.fromEntries(
      Object.entries({
        row: '<template #row="{ item }"><a data-collection-open :href="`/x/${item.id}`" class="row">{{ item.name }}</a></template>',
        cell: '<template #cell="{ item }"><span class="cell">{{ item.name }}</span></template>',
        preview:
          '<template #preview="{ item }"><p class="preview">Peržiūra: {{ item.name }}</p></template>',
        ...slots,
      }).filter(([, slot]) => slot !== undefined),
    ) as Record<string, string>,
    global: { stubs: { ...commonStubs, Teleport: true } },
    attachTo: document.body,
  });
  mounted.push(wrapper);

  return wrapper;
}

beforeEach(() => {
  media.md = true;
  media.xl = false;
  window.history.replaceState({}, '', '/mano/meetings');
  localStorage.clear();
  sessionStorage.clear();
});

it('renders a custom lead with a navigation link instead of the plain lead', () => {
  const { source } = makeSource();
  const wrapper = mountPage(
    source,
    { lead: 'Plain lead' },
    {
      lead: '<p>Internal support: <a href="/support">Open support</a></p>',
    },
  );

  const titleBand = wrapper.get('[data-slot="collection-title-band"]');
  expect(titleBand.text()).not.toContain('Plain lead');
  expect(titleBand.get('a[href="/support"]').text()).toBe('Open support');
  wrapper.unmount();
});

describe('CollectionPage', () => {
  it('adds the record dates as hidden columns and renders them itself', () => {
    const { source } = makeSource();
    const wrapper = mountPage(source, { defaultView: 'table', recordDates: true });

    const { columns } = wrapper.findComponent(CollectionResults).props() as unknown as {
      columns: { key: string; defaultHidden?: boolean }[];
    };
    expect(columns.map((column) => [column.key, Boolean(column.defaultHidden)])).toEqual([
      ['name', false],
      ['created_at', true],
      ['updated_at', true],
    ]);
  });

  it('leaves a compact list without a view toggle, record dates or columns to hide', () => {
    const { source } = makeSource();
    localStorage.setItem('admin-collection-view:1:test', 'rows');
    const wrapper = mountPage(source, { compact: true, recordDates: true });

    expect(wrapper.find('[data-slot="collection-view-toggle"]').exists()).toBe(false);
    expect(wrapper.find('table').exists()).toBe(true);
    const { columns } = wrapper.findComponent(CollectionResults).props() as unknown as {
      columns: unknown[];
    };
    expect(columns).toEqual([expect.objectContaining({ key: 'name', pinned: true })]);
  });

  it('forwards link navigation with the row and action key', () => {
    const { source } = makeSource();
    const wrapper = mountPage(source);
    wrapper.findComponent(CollectionResults).vm.$emit('rowNavigate', source.items.value[0], 'open');
    expect(wrapper.emitted('rowNavigate')).toEqual([[source.items.value[0], 'open']]);
  });

  it('states where the person is', () => {
    const { source } = makeSource();
    const wrapper = mountPage(source);

    expect(wrapper.text()).toContain('ViSAK · Posėdžiai');
    expect(wrapper.find('h1').text()).toBe('Posėdžiai');
  });

  it('renders one row per item through the row slot', () => {
    const { source } = makeSource();
    const wrapper = mountPage(source);

    expect(wrapper.findAll('.row').map((row) => row.text())).toEqual(['Pirmas', 'Antras']);
  });

  it('shows a skeleton until the first request has come back, not an empty state', () => {
    const { source } = makeSource({ items: ref([]), hasSearched: ref(false), total: ref(0) });
    const wrapper = mountPage(
      source,
      {},
      { empty: '<template #empty><p class="custom-empty" /></template>' },
    );

    expect(wrapper.find('.custom-empty').exists()).toBe(false);
    expect(wrapper.find('[data-slot="collection-skeleton"]').exists()).toBe(true);
    expect(wrapper.find('.row').exists()).toBe(false);
  });

  it('tells a truly empty collection apart from a filtered one that found nothing', async () => {
    const empty = makeSource({ items: ref([]), total: ref(0) });
    const first = mountPage(
      empty.source,
      {},
      { empty: '<template #empty><p class="custom-empty" /></template>' },
    );
    expect(first.find('.custom-empty').exists()).toBe(true);

    const filtered = makeSource({ items: ref([]), total: ref(0), query: ref('nėra tokio') });
    const second = mountPage(
      filtered.source,
      {},
      { empty: '<template #empty><p class="custom-empty" /></template>' },
    );
    expect(second.find('.custom-empty').exists()).toBe(false);

    const clear = second
      .findAll('button')
      .find((button) => button.text().includes('common.clear_filters'));
    await clear?.trigger('click');
    expect(filtered.spies.clearFilters).toHaveBeenCalled();
    expect(filtered.spies.search).toHaveBeenCalledWith('', true);
  });

  it('offers "common.show_more" only while there is more, and asks the source for it', async () => {
    const { source, spies } = makeSource({ hasMore: ref(true) });
    const wrapper = mountPage(source);

    const more = wrapper
      .findAll('button')
      .find((button) => button.text().includes('common.show_more'));
    expect(more).toBeDefined();

    await more!.trigger('click');
    expect(spies.loadMore).toHaveBeenCalledTimes(1);

    const done = mountPage(makeSource({ hasMore: ref(false) }).source);
    expect(
      done.findAll('button').some((button) => button.text().includes('common.show_more')),
    ).toBe(false);
  });

  it('lists active filters as chips that can be removed one by one or all at once', async () => {
    const { source, spies } = makeSource({
      chips: computed(() => [
        { id: 'year:2026', label: 'Metai: 2026' },
        {
          id: 'tenant:VU SA',
          label: 'Padalinys: VU SA',
          facet: { field: 'tenant', label: 'Padalinys', value: 'VU SA' },
        },
      ]),
      activeFilterCount: ref(2),
    });
    const wrapper = mountPage(source);

    expect(wrapper.text()).toContain('Metai: 2026');
    const tenantMark = wrapper.get(
      '[data-slot="collection-active-chips"] [data-entity-type="tenant"]',
    );
    expect(tenantMark.text()).toBe('');
    expect(tenantMark.element.parentElement?.querySelector('.sr-only')?.textContent).toContain(
      'Padalinys',
    );
    const removeTenant = wrapper.findAll('[data-slot="collection-active-chips"] button')[1]!;
    expect(removeTenant.attributes('aria-label')).toBe('Šalinti filtrą :name');
    await removeTenant.trigger('click');
    expect(spies.clearChip).toHaveBeenCalledWith('tenant:VU SA');
    expect(wrapper.find('[data-slot="collection-results-toolbar"]').text()).toContain('Rasta 2');

    await wrapper.findAll('[data-slot="collection-active-chips"] button')[0].trigger('click');
    expect(spies.clearChip).toHaveBeenCalledWith('year:2026');

    const clearAll = wrapper
      .findAll('[data-slot="collection-active-chips"] button')
      .find((button) => button.text().includes('Išvalyti visus'));
    await clearAll!.trigger('click');
    expect(spies.clearFilters).toHaveBeenCalled();
  });

  it('shows the filter count on the Filtrai button and toggles the inline filter row from md', async () => {
    const facet = {
      field: 'year',
      label: 'Metai',
      type: 'year-pills',
      values: [{ value: '2026', label: '2026', count: 4, isSelected: false }],
    };
    const { source } = makeSource({ facets: computed(() => [facet]), activeFilterCount: ref(3) });
    const wrapper = mountPage(source);

    const filters = wrapper.findAll('button').find((button) => button.text().includes('Filtrai'));
    expect(filters!.text()).toContain('3');
    expect(wrapper.find('[data-slot="collection-filter-bar"]').exists()).toBe(false);

    await filters!.trigger('click');
    expect(wrapper.find('[data-slot="collection-filter-bar"]').exists()).toBe(true);
  });

  it('sends typed text to the source and keeps the attribute the `/` shortcut looks for', async () => {
    const { source, spies } = makeSource();
    const wrapper = mountPage(source);

    const input = wrapper.find('input[data-admin-collection-search]');
    expect(input.exists()).toBe(true);

    await input.setValue('senatas');
    expect(spies.search).toHaveBeenCalledWith('senatas', undefined);
  });

  it('reports quick filter clicks and reflects which are active', async () => {
    const { source } = makeSource();
    const wrapper = mountPage(source, {
      quickFilters: [
        { id: 'mine', label: 'Mano institucijos', active: true },
        { id: 'this_year', label: 'Šie metai', active: false },
      ],
    });

    const buttons = wrapper.findAll('[data-slot="collection-quick-filters"] button');
    expect(buttons.map((button) => button.attributes('aria-pressed'))).toEqual(['true', 'false']);

    await buttons[1].trigger('click');
    expect(wrapper.emitted('quickFilter')).toEqual([['this_year']]);
  });

  it('puts quick filters at the top of the phone filter sheet, even without facets', async () => {
    media.md = false;
    const wrapper = mountPage(makeSource().source, {
      quickFilters: [
        { id: 'mine', label: 'Mano institucijos', active: true },
        { id: 'this_year', label: 'Šie metai', active: false },
      ],
    });

    expect(wrapper.find('[data-slot="collection-quick-filters"]').exists()).toBe(false);

    await wrapper.get('[data-slot="collection-filters-toggle"]').trigger('click');

    const filterBar = wrapper.findComponent({ name: 'CollectionFilterBar' });
    expect(filterBar.props('sheetOpen')).toBe(true);
    expect(filterBar.props('quickFilters')).toEqual([
      { id: 'mine', label: 'Mano institucijos', active: true },
      { id: 'this_year', label: 'Šie metai', active: false },
    ]);

    filterBar.vm.$emit('quickFilter', 'this_year');
    expect(wrapper.emitted('quickFilter')).toEqual([['this_year']]);
  });

  describe('views', () => {
    it('offers rows and table at md, and adds the preview pane only from xl', () => {
      const { source } = makeSource();
      expect(
        mountPage(source)
          .findAll('[role="radio"]')
          .map((radio) => radio.attributes('aria-label')),
      ).toEqual(['Eilutės', 'Lentelė']);

      media.xl = true;
      expect(
        mountPage(source)
          .findAll('[role="radio"]')
          .map((radio) => radio.attributes('aria-label')),
      ).toEqual(['Eilutės', 'Lentelė', 'Peržiūra']);
    });

    it('never offers the preview pane to a collection without a preview', () => {
      media.xl = true;
      window.history.replaceState({}, '', '/mano/meetings?view=preview');
      const wrapper = mountPage(makeSource().source, {}, { preview: undefined });

      expect(
        wrapper.findAll('[role="radio"]').map((radio) => radio.attributes('aria-label')),
      ).toEqual(['Eilutės', 'Lentelė']);
      expect(wrapper.find('[data-slot="collection-preview"]').exists()).toBe(false);
    });

    it('is rows only on a phone, with no toggle to choose from', () => {
      media.md = false;
      const wrapper = mountPage(makeSource().source);

      expect(wrapper.find('[data-slot="collection-view-toggle"]').exists()).toBe(false);
      expect(wrapper.find('.row').exists()).toBe(true);
    });

    it('switches to the table, remembers the choice and puts it in the URL', async () => {
      const wrapper = mountPage(makeSource().source);

      await wrapper
        .findAll('[role="radio"]')
        .find((radio) => radio.attributes('aria-label') === 'Lentelė')!
        .trigger('click');

      expect(wrapper.findAll('table td .cell').map((cell) => cell.text())).toEqual([
        'Pirmas',
        'Antras',
      ]);
      expect(wrapper.find('th').text()).toBe('Pavadinimas');
      expect(new URLSearchParams(window.location.search).get('view')).toBe('table');
      expect(
        localStorage.getItem(`admin-collection-view:${defaultPageProps().auth?.user?.id}:test`),
      ).toBe('table');
    });

    it('lets the URL win over the remembered view (U1)', () => {
      window.history.replaceState({}, '', '/mano/meetings?view=table');
      const wrapper = mountPage(makeSource().source);

      expect(wrapper.find('table').exists()).toBe(true);
    });

    it('drops the default view from the URL instead of pinning it there', async () => {
      window.history.replaceState({}, '', '/mano/meetings?view=table');
      const wrapper = mountPage(makeSource().source);

      await wrapper
        .findAll('[role="radio"]')
        .find((radio) => radio.attributes('aria-label') === 'Eilutės')!
        .trigger('click');

      expect(new URLSearchParams(window.location.search).has('view')).toBe(false);
    });
  });

  describe('preview pane', () => {
    beforeEach(() => {
      media.xl = true;
      window.history.replaceState({}, '', '/mano/meetings?view=preview');
    });

    it('opens on the first item and records it in the URL', async () => {
      const wrapper = mountPage(makeSource().source);
      await flushPromises();

      expect(wrapper.find('.preview').text()).toBe('Peržiūra: Pirmas');
      expect(new URLSearchParams(window.location.search).get('item')).toBe('a');
    });

    it('restores the item named in the URL', async () => {
      window.history.replaceState({}, '', '/mano/meetings?view=preview&item=b');
      const wrapper = mountPage(makeSource().source);
      await flushPromises();

      expect(wrapper.find('.preview').text()).toBe('Peržiūra: Antras');
    });

    it('selects on a plain click of a row link instead of navigating', async () => {
      const wrapper = mountPage(makeSource().source);
      await flushPromises();

      const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0 });
      wrapper.findAll('a.row')[1].element.dispatchEvent(event);
      await flushPromises();

      expect(event.defaultPrevented).toBe(true);
      expect(wrapper.find('.preview').text()).toBe('Peržiūra: Antras');
    });

    it('walks the rows with the arrow keys and opens the record on Enter', async () => {
      const wrapper = mountPage(makeSource().source);
      await flushPromises();

      document.body.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true, cancelable: true }),
      );
      await flushPromises();
      expect(wrapper.find('.preview').text()).toBe('Peržiūra: Antras');
      expect(new URLSearchParams(window.location.search).get('item')).toBe('b');

      document.body.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }),
      );
      expect(router.visit).toHaveBeenCalledWith('/x/b');
    });

    it('leaves modified clicks to the browser so a row can still open in a new tab', async () => {
      const wrapper = mountPage(makeSource().source);
      await flushPromises();

      const event = new MouseEvent('click', {
        bubbles: true,
        cancelable: true,
        button: 0,
        ctrlKey: true,
      });
      wrapper.findAll('a.row')[1].element.dispatchEvent(event);
      await flushPromises();

      expect(event.defaultPrevented).toBe(false);
      expect(wrapper.find('.preview').text()).toBe('Peržiūra: Pirmas');
    });
  });

  it('pins recently changed rows ahead of the results, once', () => {
    const { source } = makeSource();
    const wrapper = mountPage(source, {
      pinnedItems: [
        { id: 'z', name: 'Ką tik sukurtas' },
        { id: 'a', name: 'Pirmas' },
      ],
    });

    // "a" is already in the results, so only the genuinely new one is pinned.
    expect(wrapper.findAll('.row').map((row) => row.text())).toEqual([
      'Ką tik sukurtas',
      'Pirmas',
      'Antras',
    ]);
  });

  it('does not claim "Rasta 0" next to an error — the count is unknown, not zero', () => {
    const { source } = makeSource({
      error: ref('Paieška nepavyko.'),
      items: ref([]),
      total: ref(0),
    });

    expect(mountPage(source).find('[data-slot="collection-results-toolbar"]').text()).not.toContain(
      'Rasta',
    );
  });

  it('shows the source error with a way to retry', async () => {
    const { source, spies } = makeSource({ error: ref('Paieška nepavyko. Bandyk dar kartą.') });
    const wrapper = mountPage(source);

    expect(wrapper.find('[role="alert"]').text()).toContain('Paieška nepavyko');

    await wrapper.find('[role="alert"] button').trigger('click');
    expect(spies.refresh).toHaveBeenCalled();
  });

  it('restores the scroll position saved when the person left', async () => {
    const scroller = document.createElement('main');
    document.body.appendChild(scroller);
    scroller.scrollTo = vi.fn() as never;
    sessionStorage.setItem('admin-collection-scroll:/mano/meetings', '480');

    const { source } = makeSource({ hasSearched: ref(false) });
    const wrapper = mount(CollectionPage as never, {
      props: {
        source,
        collection: 'test',
        eyebrow: 'e',
        title: 't',
        defaultView: 'rows',
        itemKey: (item: Item) => item.id,
      },
      slots: { row: '<template #row="{ item }"><span>{{ item.name }}</span></template>' },
      global: { stubs: { ...commonStubs, Teleport: true } },
      attachTo: scroller,
    });

    (source.hasSearched as unknown as { value: boolean }).value = true;
    await flushPromises();

    expect(scroller.scrollTo).toHaveBeenCalledWith({ top: 480 });
    wrapper.unmount();
  });

  it('offers the trash as a control over the same page and leaves it the same way', async () => {
    const { source } = makeSource();
    const wrapper = mountPage(source, { trash: { resource: 'news', count: 3, active: false } });

    await wrapper.get('[data-slot="collection-filters-toggle"]').trigger('click');

    const control = wrapper
      .findAll('[data-slot="collection-filter-bar"] button')
      .find((button) => button.text().includes('trash.title'));
    expect(control?.text()).toContain('3');

    await control?.trigger('click');
    expect(vi.mocked(router.visit)).toHaveBeenLastCalledWith(
      `${window.location.origin}/mano/meetings?showDeleted=true`,
    );
  });

  it('keeps server-scope params, and only those, across the trash toggle', async () => {
    window.history.replaceState({}, '', '/mano/quickLinks?tenant=3&lang=en&search=stip');
    const { source } = makeSource();
    const wrapper = mountPage(source, {
      trash: { resource: 'news', count: 1, active: false },
      keepParams: ['tenant', 'lang'],
    });

    wrapper.findComponent({ name: 'CollectionFilterBar' }).vm.$emit('toggleTrash');
    await flushPromises();

    expect(vi.mocked(router.visit)).toHaveBeenLastCalledWith(
      `${window.location.origin}/mano/quickLinks?tenant=3&lang=en&showDeleted=true`,
    );
  });

  it.each(['rows', 'table'])(
    'reserves selection before trash abilities resolve in %s view',
    async (defaultView) => {
      trashAbilities.value = {};
      const wrapper = mountPage(makeSource().source, {
        defaultView,
        trash: { resource: 'news', count: 2, active: true },
      });
      const rowCheckboxes = () =>
        wrapper.findAll('[data-collection-key] [role="checkbox"], tbody [role="checkbox"]');

      const before = rowCheckboxes();
      expect(before).toHaveLength(2);
      expect(before.every((checkbox) => checkbox.attributes('disabled') !== undefined)).toBe(true);
      expect(
        wrapper.get('[aria-label="Pažymėti visus rodomus"]').attributes('disabled'),
      ).toBeDefined();
      const cell = before[1]!.element.parentElement!;

      trashAbilities.value = {
        a: { restore: true, forceDelete: false },
        b: { restore: false, forceDelete: false },
      };
      await flushPromises();

      const after = rowCheckboxes();
      expect(after).toHaveLength(1);
      expect(after[0]!.element).toBe(before[0]!.element);
      expect(after[0]!.attributes('disabled')).toBeUndefined();
      expect(document.body.contains(cell)).toBe(true);
      expect(cell.querySelector('[role="checkbox"]')).toBeNull();
    },
  );

  it('offers restore and permanent delete on the trashed rows that allow them', async () => {
    trashAbilities.value = {
      a: { restore: true, forceDelete: true },
      b: { restore: true, forceDelete: false },
      c: { restore: false, forceDelete: false },
    };
    const { source, spies } = makeSource({
      items: ref([
        { id: 'a', name: 'Pirmas' },
        { id: 'b', name: 'Antras' },
        { id: 'c', name: 'Svetimas' },
      ]),
    });
    const wrapper = mountPage(
      source,
      { trash: { resource: 'news', count: 3, active: true } },
      {
        'bulk-actions': '<button class="merge">Sujungti</button>',
      },
    );
    await flushPromises();

    const boxes = wrapper.findAll('[data-collection-key] [role="checkbox"]');
    expect(boxes).toHaveLength(2);
    for (const box of boxes) await box.trigger('click');

    expect(wrapper.find('.merge').exists()).toBe(false);
    expect(wrapper.get('[data-slot="collection-trash-restore"]').text()).toBe('common.restore');
    expect(wrapper.get('[data-slot="collection-trash-delete"]').text()).toContain('(1)');

    vi.mocked(router.delete).mockClear();
    await wrapper.get('[data-slot="collection-trash-delete"]').trigger('click');
    expect(router.delete).not.toHaveBeenCalled();
    wrapper
      .findAllComponents(CollectionConfirmAction)
      .forEach((dialog) => dialog.vm.$emit('confirm'));

    expect(router.delete).toHaveBeenCalledWith(
      expect.anything(),
      expect.objectContaining({ data: { ids: ['a'] } }),
    );
    const visit = vi.mocked(router.delete).mock.calls[0]?.[1] as unknown as {
      onSuccess: () => void;
      onFinish: () => void;
    };
    visit.onSuccess();
    visit.onFinish();
    await flushPromises();
    expect(spies.refresh).toHaveBeenCalledOnce();
    expect(wrapper.find('[data-slot="collection-selection-bar"]').exists()).toBe(false);
  });

  it('says when each record was deleted, in rows and as a table column, only in the trash', async () => {
    const items = ref([{ id: 'a', name: 'Pirmas', deleted_at: '2026-12-20T10:00:00Z' }]);
    const active = { resource: 'news', count: 1, active: true };

    const rows = mountPage(makeSource({ items }).source, { trash: active });
    expect(rows.get('[data-slot="collection-deleted-at"]').text()).toContain('2026');

    const table = mountPage(makeSource({ items }).source, {
      trash: active,
      defaultView: 'table',
      collection: 'trash-table',
    });
    expect(table.findAll('th').map((header) => header.text())).toContain('Ištrinta');
    expect(table.text()).toContain('2026');

    const live = mountPage(makeSource({ items }).source, { trash: { ...active, active: false } });
    expect(live.find('[data-slot="collection-deleted-at"]').exists()).toBe(false);
  });

  it('hides the trash control when there is nothing to restore', () => {
    const { source } = makeSource();
    const wrapper = mountPage(source, { trash: { resource: 'news', count: 0, active: false } });

    expect(wrapper.find('[data-slot="collection-control-row"]').text()).not.toContain(
      'trash.title',
    );
  });

  it('hands the selected rows to the bulk actions and clears them when the result set changes', async () => {
    const { source } = makeSource();
    const wrapper = mountPage(
      source,
      { selectable: true },
      {
        'bulk-actions':
          '<template #bulk-actions="{ selected }"><span class="bulk">{{ selected.map(item => item.name).join(",") }}</span></template>',
      },
    );

    await wrapper
      .findAll('[data-slot="collection-rows"] button[role="checkbox"]')[1]
      .trigger('click');
    await flushPromises();

    expect(wrapper.find('.bulk').text()).toBe('Antras');

    (source.query as unknown as { value: string }).value = 'kita';
    await flushPromises();

    expect(wrapper.find('.bulk').exists()).toBe(false);
  });
});
