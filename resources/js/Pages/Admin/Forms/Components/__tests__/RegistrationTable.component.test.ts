import { router, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import DataTableFilter from '@/Components/ui/data-table/DataTableFilter.vue';
import RegistrationTable from '@/Pages/Admin/Forms/Components/RegistrationTable.vue';
import type { FormRecord, RegistrationPanel } from '@/Pages/Admin/Forms/formRecord';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const form = {
  id: 'form-1',
  form_fields: [
    { id: 1, type: 'string', label: 'Vardas', options: [] },
    {
      id: 2,
      type: 'enum',
      label: 'Kursas',
      options: [
        { value: 'a', label: 'Pirmas' },
        { value: 'b', label: 'Antras' },
      ],
    },
  ],
} as unknown as FormRecord;

const names = Array.from({ length: 15 }, (_, index) => `Narys ${index + 1}`);
const panel: RegistrationPanel = {
  total: 17,
  latest_at: '2026-07-14T06:00:00Z',
  rows: names.map((name, index) => ({
    id: index + 1,
    created_at: '2026-07-14T06:00:00Z',
    answers: { 1: name, 2: 'a' },
  })),
  matching: 17,
  page: 1,
  per_page: 15,
  search: '',
  sort: { id: 'created_at', desc: true },
  filters: {},
  institutions: [],
};

let wrapper: ReturnType<typeof mountTable>;
const mountTable = (overrides: Partial<RegistrationPanel> = {}, canDelete = false) =>
  mount(RegistrationTable, {
    props: { form, panel: { ...panel, ...overrides }, canDelete },
    slots: { empty: '<p data-testid="empty">Tuščia</p>' },
    global: { stubs: { ...commonStubs, DataTableFilter: true } },
  });
const requested = () =>
  (vi.mocked(router.reload).mock.lastCall![0] as { data: Record<string, unknown> }).data;
const shownNames = () => wrapper.findAll('tbody tr').map((row) => row.findAll('td')[3]!.text());
const pageButton = (key: string) =>
  wrapper.findAll('button').find((button) => button.text().includes(key))!;

describe('RegistrationTable', () => {
  const scrollTo = Object.getOwnPropertyDescriptor(HTMLDivElement.prototype, 'scrollTo');

  beforeEach(() => {
    HTMLDivElement.prototype.scrollTo = vi.fn();
    vi.mocked(router.reload).mockClear();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { locale: 'lt' } }));
    wrapper = mountTable();
  });

  afterEach(() => {
    wrapper.unmount();
    if (scrollTo) Object.defineProperty(HTMLDivElement.prototype, 'scrollTo', scrollTo);
    else Reflect.deleteProperty(HTMLDivElement.prototype, 'scrollTo');
  });

  it('shows the rows it was sent and asks for the next page', async () => {
    expect(shownNames()).toEqual(names);
    expect(wrapper.text().replace(/\s+/g, ' ')).toContain('1 – 15 / 17');

    await pageButton('tables.next_page').trigger('click');

    expect(requested()).toMatchObject({ page: 2, sort: 'created_at:desc' });
    expect(router.reload).toHaveBeenCalledWith(
      expect.objectContaining({ only: ['registrationPanel'], replace: true }),
    );
  });

  it('sorts by an answer and starts again at the first page', async () => {
    wrapper.unmount();
    wrapper = mountTable({ page: 2, sort: { id: '1', desc: false } });
    const header = wrapper.findAll('th')[3]!;
    expect(header.attributes('aria-sort')).toBe('ascending');

    await header.get('button').trigger('click');

    expect(requested()).toMatchObject({ page: undefined, sort: '1:desc' });
  });

  it('searches once typing stops, keeping the filters', async () => {
    vi.useFakeTimers();
    wrapper.unmount();
    wrapper = mountTable({ page: 2, filters: { 2: ['b'] } });
    await wrapper.get('input').setValue('narys');
    await wrapper.get('input').setValue('narys 1');
    await vi.advanceTimersByTimeAsync(1000);
    vi.useRealTimers();

    expect(router.reload).toHaveBeenCalledTimes(1);
    expect(requested()).toMatchObject({
      page: undefined,
      search: 'narys 1',
      filters: '{"2":["b"]}',
    });
  });

  it('filters by the answer to a choice field', () => {
    wrapper.findComponent(DataTableFilter).vm.$emit('update:value', ['b']);

    expect(requested()).toMatchObject({ filters: '{"2":["b"]}' });
  });

  it('opens the answers of the chosen registration', async () => {
    await wrapper.findAll('tbody tr')[1]!.get('button').trigger('click');

    expect(document.body.textContent + wrapper.text()).toContain(
      'forms.registrations.details_hint',
    );
  });

  it('deletes one answer after confirming, and only for those who may', async () => {
    vi.stubGlobal(
      'route',
      (name: string, params: Record<string, unknown>) =>
        `${name}/${params.form}/${params.registration}`,
    );
    await wrapper.findAll('tbody tr')[1]!.get('button').trigger('click');
    expect(wrapper.find('[data-testid="delete-registration"]').exists()).toBe(false);
    wrapper.unmount();

    wrapper = mountTable({}, true);
    await wrapper.findAll('tbody tr')[1]!.get('button').trigger('click');
    await wrapper.get('[data-testid="delete-registration"]').trigger('click');
    expect(router.delete).not.toHaveBeenCalled();
    wrapper.getComponent({ name: 'ConfirmDialog' }).vm.$emit('confirm');

    expect(router.delete).toHaveBeenCalledWith(
      'forms.registrations.destroy/form-1/2',
      expect.objectContaining({ only: ['registrationPanel', 'flash'] }),
    );
  });

  it('tells nobody registered apart from nothing found', () => {
    wrapper.unmount();
    wrapper = mountTable({ rows: [], matching: 0, total: 0 });
    expect(wrapper.find('[data-testid="empty"]').exists()).toBe(true);
    wrapper.unmount();

    wrapper = mountTable({ rows: [], matching: 0 });
    expect(wrapper.find('[data-testid="empty"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="empty-state"]').exists()).toBe(true);
  });
});
