import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import CollectionResults from '../CollectionResults.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const items = [
  { id: 'a', name: 'Projektorius' },
  { id: 'b', name: 'Palapinė' },
];

const mountResults = (view: 'cards' | 'rows') =>
  mount(CollectionResults, {
    props: {
      collection: 'resources',
      view,
      items,
      itemKey: (item: { id: string }) => item.id,
      isLoading: false,
      isLoadingMore: false,
      hasSearched: true,
      hasMore: false,
      error: null,
      isFiltered: false,
      selectedKey: null,
      total: items.length,
    } as never,
    slots: {
      card: '<template #card="{ item }"><div class="card">{{ item.name }}</div></template>',
      row: '<template #row="{ item, index }"><div class="row" :data-index="index">{{ item.name }}</div></template>',
      'table-action':
        '<template #table-action="{ item }"><button data-testid="table-action">{{ item.name }}</button></template>',
    },
  });

describe('CollectionResults', () => {
  it('omits the action column when every row has no actions and restores it reactively', async () => {
    const wrapper = mountResults('rows');
    await wrapper.setProps({
      view: 'table',
      columns: [{ key: 'name', label: 'Vardas' }],
      rowActions: () => [],
    } as never);
    expect(wrapper.findAll('th').map((header) => header.text())).not.toContain('common.actions');
    await wrapper.setProps({
      rowActions: () => [
        { key: 'open', role: 'open', label: 'common.open', href: '/mano/items/1' },
      ],
    } as never);
    expect(wrapper.findAll('th').at(-1)?.text()).toBe('common.actions');
  });

  it('freezes columns without their own width while another column is resized', async () => {
    localStorage.clear();
    const wrapper = mountResults('rows');
    await wrapper.setProps({
      view: 'table',
      tableFixed: true,
      columns: [
        { key: 'name', label: 'Vardas' },
        { key: 'id', label: 'ID', class: 'w-40' },
      ],
    } as never);
    const [flexible, fixed] = wrapper.findAll('th');
    vi.spyOn(flexible!.element, 'getBoundingClientRect').mockReturnValue({ width: 320 } as DOMRect);
    vi.spyOn(fixed!.element, 'getBoundingClientRect').mockReturnValue({ width: 160 } as DOMRect);

    await fixed!.get('[role="separator"]').trigger('keydown', { key: 'ArrowRight' });

    expect(JSON.parse(localStorage.getItem('admin-collection-widths:resources') ?? '{}')).toEqual({
      name: 320,
      id: 176,
    });
  });

  it('gives the spare width to the first column when every column is fixed', async () => {
    localStorage.clear();
    const wrapper = mountResults('rows');
    await wrapper.setProps({
      view: 'table',
      tableFixed: true,
      columns: [
        { key: 'name', label: 'Vardas', class: 'w-40' },
        { key: 'id', label: 'ID', class: 'w-40' },
      ],
    } as never);
    const heads = wrapper.findAll('th');
    expect(heads.map((head) => head.element.style.width)).toEqual(['auto', '']);
    heads.forEach((head) =>
      vi.spyOn(head.element, 'getBoundingClientRect').mockReturnValue({ width: 400 } as DOMRect),
    );

    await heads[1]!.get('[role="separator"]').trigger('keydown', { key: 'ArrowRight' });

    expect(JSON.parse(localStorage.getItem('admin-collection-widths:resources') ?? '{}')).toEqual({
      name: 400,
      id: 416,
    });
    expect(heads.map((head) => head.element.style.width)).toEqual(['400px', '416px']);
  });

  it('forwards a table link navigation with its row and key', async () => {
    const wrapper = mountResults('rows');
    await wrapper.setProps({
      view: 'table',
      columns: [{ key: 'name', label: 'Vardas' }],
      rowActions: () => [
        { key: 'open', role: 'open', label: 'common.open', href: '/mano/items/1' },
      ],
    } as never);
    await wrapper.get('[data-action="open"]').trigger('click');
    expect(wrapper.emitted('rowNavigate')?.[0]).toEqual([items[0], 'open']);
  });

  it('shows supplementary controls in the sticky actions column without record actions', async () => {
    const wrapper = mountResults('rows');
    await wrapper.setProps({
      view: 'table',
      columns: [{ key: 'name', label: 'Vardas' }],
      canShowTableAction: (item: { id: string }) => item.id === 'a',
    } as never);

    expect(wrapper.findAll('th').at(-1)?.text()).toBe('common.actions');
    const controls = wrapper.findAll('[data-testid="table-action"]');
    expect(controls.map((control) => control.text())).toEqual(['Projektorius']);
    expect(controls[0]?.element.closest('td')?.classList.contains('sticky')).toBe(true);

    await wrapper.setProps({ canShowTableAction: () => false } as never);
    expect(wrapper.findAll('th').map((header) => header.text())).not.toContain('common.actions');
  });

  it('renders the built-in sticky actions last and leaves pinned data columns in flow', () => {
    const wrapper = mount(CollectionResults, {
      props: {
        collection: 'sticky-actions',
        view: 'table',
        items,
        itemKey: (item: { id: string }) => item.id,
        columns: [
          { key: 'name', label: 'Pavadinimas', pinned: true },
          { key: 'id', label: 'ID' },
        ],
        rowActions: () => [
          { key: 'open', label: 'common.open', role: 'open', href: '/mano/resources/a' },
        ],
        isLoading: false,
        isLoadingMore: false,
        hasSearched: true,
        hasMore: false,
        error: null,
        isFiltered: false,
        selectedKey: null,
        total: 2,
      } as never,
      slots: { cell: '<template #cell="{ item, column }">{{ item[column.key] }}</template>' },
    });
    const headers = wrapper.findAll('th');
    expect(headers.at(-1)?.text()).toBe('common.actions');
    expect(headers.at(-1)?.classes()).toEqual(expect.arrayContaining(['sticky', 'right-0']));
    expect(headers[0].classes()).not.toContain('sticky');
    const cells = wrapper.findAll('tbody tr')[0].findAll('td');
    expect(cells.at(-1)?.classes()).toEqual(
      expect.arrayContaining(['sticky', 'right-0', 'whitespace-nowrap']),
    );
    expect(cells[0].classes()).not.toContain('sticky');
    expect(wrapper.get('[data-slot="collection-table"]').classes()).toContain('overflow-x-auto');
    // The glass is a sibling: a filter around the scroller would break the blur of the pinned column.
    expect(wrapper.get('[data-slot="table-ground"]').classes()).toContain('u-panel-ground');
    expect(wrapper.find('[data-slot="table-ground"] [data-slot="collection-table"]').exists()).toBe(
      false,
    );
  });

  it('lays the items out as cards in the cards view', () => {
    const wrapper = mountResults('cards');

    expect(wrapper.find('[data-slot="collection-cards"]').classes()).toContain('xl:grid-cols-4');
    expect(wrapper.findAll('.card').map((card) => card.text())).toEqual([
      'Projektorius',
      'Palapinė',
    ]);
    expect(wrapper.find('.row').exists()).toBe(false);
  });

  it('keeps rows in the rows view', () => {
    const wrapper = mountResults('rows');

    expect(wrapper.find('[data-slot="collection-cards"]').exists()).toBe(false);
    expect(wrapper.findAll('.row')).toHaveLength(2);
    expect(wrapper.findAll('.row').map((row) => row.attributes('data-index'))).toEqual(['0', '1']);
  });

  it('renders a danger RecordAlert with retry when a request fails', async () => {
    const wrapper = mountResults('rows');
    await wrapper.setProps({ error: 'Nepavyko įkelti sąrašo.', items: [] } as never);

    const alert = wrapper.get('[data-slot="record-alert-message"]');
    expect(alert.attributes('data-tone')).toBe('danger');
    expect(alert.attributes('role')).toBe('alert');
    expect(alert.text()).toContain('Nepavyko įkelti sąrašo.');

    await alert.get('button').trigger('click');
    expect(wrapper.emitted('retry')).toHaveLength(1);
  });
});
