import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import DataTableFilter from '@/Components/ui/data-table/DataTableFilter.vue';
import RegistrationTable from '@/Pages/Admin/Forms/Components/RegistrationTable.vue';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const form = {
  id: 'form-1',
  form_fields: [
    { id: 1, type: 'string', label: 'Vardas' },
    { id: 2, type: 'enum', label: 'Kursas', options: [{ value: 'a', label: 'Pirmas' }, { value: 'b', label: 'Antras' }] },
  ],
} as unknown as App.Entities.Form;

const names = Array.from({ length: 17 }, (_, index) => `Narys ${String(17 - index).padStart(2, '0')}`);
const registrations = names.map((name, index) => ({
  id: index + 1,
  created_at: '2026-07-14T06:00:00Z',
  field_responses: [
    { form_field_id: 1, response: { value: name } },
    { form_field_id: 2, response: { value: index === 16 ? 'b' : 'a' } },
  ],
})) as unknown as App.Entities.Registration[];

let wrapper: ReturnType<typeof mountTable>;
const mountTable = (rows = registrations, canDelete = false) => mount(RegistrationTable, {
  props: { form, registrations: rows, institutions: [], canDelete },
  slots: { empty: '<p data-testid="empty">Tuščia</p>' },
  global: { stubs: { ...commonStubs, DataTableFilter: true } },
});
const shownNames = () => wrapper.findAll('tbody tr').map(row => row.findAll('td')[3]!.text());
const pageButton = (key: string) => wrapper.findAll('button').find(button => button.text().includes(key))!;

describe('RegistrationTable', () => {
  const scrollTo = Object.getOwnPropertyDescriptor(HTMLDivElement.prototype, 'scrollTo');

  beforeEach(() => {
    HTMLDivElement.prototype.scrollTo = vi.fn();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
    wrapper = mountTable();
  });

  afterEach(() => {
    wrapper.unmount();
    if (scrollTo) Object.defineProperty(HTMLDivElement.prototype, 'scrollTo', scrollTo);
    else Reflect.deleteProperty(HTMLDivElement.prototype, 'scrollTo');
  });

  it('shows fifteen rows a page and scrolls to the top of the next one', async () => {
    expect(shownNames()).toEqual(names.slice(0, 15));

    await pageButton('tables.next_page').trigger('click');

    expect(shownNames()).toEqual(names.slice(15));
    expect(HTMLDivElement.prototype.scrollTo).toHaveBeenCalled();
  });

  it('sorts a form field once per press of its header', async () => {
    const header = () => wrapper.findAll('th')[3]!;

    await header().get('button').trigger('click');
    expect(header().attributes('aria-sort')).toBe('ascending');
    expect(shownNames()[0]).toBe('Narys 01');

    await header().get('button').trigger('click');
    expect(header().attributes('aria-sort')).toBe('descending');
    expect(shownNames()[0]).toBe('Narys 17');
  });

  it('searches the rows from any page and starts again at the first one', async () => {
    await pageButton('tables.next_page').trigger('click');
    await wrapper.get('input').setValue('narys 1');

    expect(shownNames()).toEqual(names.slice(0, 8));
  });

  it('filters by the answer to a choice field', async () => {
    wrapper.findComponent(DataTableFilter).vm.$emit('update:value', ['b']);
    await wrapper.vm.$nextTick();

    expect(shownNames()).toEqual(['Narys 01']);
  });

  it('opens the answers of the chosen registration', async () => {
    await wrapper.findAll('tbody tr')[1]!.get('button').trigger('click');

    expect(document.body.textContent + wrapper.text()).toContain('forms.registrations.details_hint');
  });

  it('deletes one answer after confirming, and only for those who may', async () => {
    vi.stubGlobal('route', (name: string, params: Record<string, unknown>) => `${name}/${params.form}/${params.registration}`);
    await wrapper.findAll('tbody tr')[1]!.get('button').trigger('click');
    expect(wrapper.find('[data-testid="delete-registration"]').exists()).toBe(false);
    wrapper.unmount();

    wrapper = mountTable(registrations, true);
    await wrapper.findAll('tbody tr')[1]!.get('button').trigger('click');
    await wrapper.get('[data-testid="delete-registration"]').trigger('click');
    expect(router.delete).not.toHaveBeenCalled();
    wrapper.getComponent({ name: 'ConfirmDialog' }).vm.$emit('confirm');

    expect(router.delete).toHaveBeenCalledWith('forms.registrations.destroy/form-1/2', expect.objectContaining({ only: ['registrationPanel', 'flash'] }));
  });

  it('shows the empty slot when nobody has registered', () => {
    wrapper.unmount();
    wrapper = mountTable([]);

    expect(wrapper.find('[data-testid="empty"]').exists()).toBe(true);
  });
});
