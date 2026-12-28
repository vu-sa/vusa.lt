import type * as Inertia from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import StudyProgramForm from '@/Components/AdminForms/StudyProgramForm.vue';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.stubGlobal('route', (name?: string, id?: string | number) =>
  name === undefined ? { current: () => false } : `/mocked/${name}${id ? `/${id}` : ''}`,
);

const stubs = {
  ...commonStubs,
  FormPage: {
    name: 'FormPage',
    props: ['title', 'barTitle', 'mode'],
    emits: ['submit'],
    template:
      '<form data-testid="form-page" :data-mode="mode" @submit.prevent="$emit(\'submit\')"><h1>{{ title }}</h1><slot /><slot name="aside" /><slot name="danger-zone" /></form>',
  },
  FormPanel: {
    props: ['title'],
    template: '<div data-testid="form-panel" :data-title="title"><slot /></div>',
  },
  FormSection: { props: ['title'], template: '<section :data-section="title"><slot /></section>' },
  FormFieldWrapper: { props: ['id'], template: '<div :data-field="id"><slot /></div>' },
  MultiLocaleInput: { name: 'MultiLocaleInput', template: '<div />' },
  ConfirmDialog: true,
  CollectionSelectDialog: {
    name: 'CollectionSelectDialog',
    props: ['baseFilterBy', 'initialHits'],
    emits: ['confirm'],
    template: '<div><slot name="trigger" /></div>',
  },
};

const mountForm = (props: Record<string, unknown> = {}) =>
  mount(StudyProgramForm, {
    props: {
      studyProgram: {
        name: { lt: 'Informatika', en: 'Informatics' },
        degree: 'BA',
        tenant_id: 1,
      } as unknown as App.Entities.StudyProgram,
      tenants: [
        { id: 1, shortname: 'MIF' },
        { id: 2, shortname: 'FF' },
      ],
      ...props,
    },
    global: { stubs },
  });

describe('StudyProgramForm.vue', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('updates the draft headline while keeping the saved title in the top bar', async () => {
    const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
    vi.mocked(useForm).mockImplementationOnce(actual.useForm);
    const wrapper = mountForm({
      studyProgram: {
        id: 3,
        name: { lt: 'Informatika', en: 'Informatics' },
        degree: 'BA',
        tenant_id: 1,
      },
    });
    const barTitle = wrapper.findComponent({ name: 'FormPage' }).props('barTitle');
    wrapper
      .findComponent({ name: 'MultiLocaleInput' })
      .vm.$emit('update:input', { lt: 'Fizika', en: 'Physics' });
    await wrapper.vm.$nextTick();
    expect(wrapper.findComponent({ name: 'FormPage' }).props('title')).toBe('Fizika');
    expect(wrapper.findComponent({ name: 'FormPage' }).props('barTitle')).toBe(barTitle);
    expect(barTitle).not.toBe('Fizika');
    wrapper.unmount();
  });

  it('limits the committee picker to committee types in reachable units and submits the chosen ids', async () => {
    const actual = await vi.importActual<typeof Inertia>('@inertiajs/vue3');
    const form = { current: undefined as unknown as ReturnType<typeof actual.useForm> };
    vi.mocked(useForm).mockImplementationOnce(((...args: Parameters<typeof actual.useForm>) => {
      form.current = actual.useForm(...args);
      return form.current;
    }) as typeof useForm);
    const wrapper = mountForm({
      committees: [{ id: 'c1', name: 'Fizikos SPK' }],
      committeeTypeIds: [13, 14],
      committeeTenantIds: [1, 5],
    });
    const picker = wrapper.findComponent({ name: 'CollectionSelectDialog' });

    expect(picker.props('baseFilterBy')).toBe('type_ids:[13,14] && tenant_ids:[1,5]');
    expect(picker.props('initialHits')[0]).toMatchObject({ recordId: 'c1', title: 'Fizikos SPK' });

    picker.vm.$emit('confirm', [{ recordId: 'c2', title: 'Chemijos SPK' }]);
    await wrapper.vm.$nextTick();
    expect(wrapper.get('[data-title="Studijų programos komitetai"]').text()).toContain(
      'Chemijos SPK',
    );
    expect(form.current.data()).toMatchObject({ committees: [{ id: 'c2', name: 'Chemijos SPK' }] });
    wrapper.unmount();
  });

  it('offers no committee picker when no type is set up', () => {
    expect(mountForm().find('[data-title="Studijų programos komitetai"]').exists()).toBe(false);
  });

  it('renders in edit mode and shows danger zone when enabled', () => {
    const wrapper = mountForm({
      enableDelete: true,
      studyProgram: {
        id: 3,
        name: { lt: 'Informatika', en: 'Informatics' },
        degree: 'BA',
        tenant_id: 1,
      },
    });

    expect(wrapper.find('[data-testid="form-page"]').attributes('data-mode')).toBe('edit');
    expect(wrapper.text()).toContain('entity_actions.delete:studyProgram');
  });

  it('does not offer deletion while the programme is in use', () => {
    const wrapper = mountForm({
      enableDelete: true,
      inUse: true,
      studyProgram: {
        id: 3,
        name: { lt: 'Informatika', en: 'Informatics' },
        degree: 'BA',
        tenant_id: 1,
      },
    });

    expect(wrapper.text()).not.toContain('entity_actions.delete:studyProgram');
  });

  it('renders in create mode when rememberKey is provided', () => {
    const wrapper = mountForm({
      rememberKey: 'CreateStudyProgram',
      studyProgram: { name: { lt: '', en: '' }, degree: 'BA', tenant_id: 1, languages: null },
    });

    expect(wrapper.find('[data-testid="form-page"]').attributes('data-mode')).toBe('create');
    expect(wrapper.text()).toContain('entity_actions.new:studyProgram');
  });

  it.each([
    [null, 'other', ['other']],
    [['en'], 'lt', ['lt', 'en']],
    [['en'], 'en', null],
  ])('toggles teaching languages: %j, %s → %j', async (languages, toggled, saved) => {
    const wrapper = mountForm({
      studyProgram: { name: { lt: 'Medicina', en: '' }, degree: 'BA', tenant_id: 1, languages },
    });
    const form = vi.mocked(useForm).mock.results.at(-1)!.value as { languages: string[] | null };

    await wrapper.get(`[data-language="${toggled}"]`).trigger('click');

    expect(form.languages).toEqual(saved);
  });

  it('leaves out the committees panel without committees and picks degree and tenant with native selects', () => {
    const wrapper = mountForm();

    expect(wrapper.find('[data-testid="study-program-committees"]').exists()).toBe(false);

    const degreeSelect = wrapper.find('select#degree');
    expect(degreeSelect.exists()).toBe(true);
    expect(degreeSelect.element.value).toBe('BA');

    const tenantSelect = wrapper.find('select#tenant_id');
    expect(tenantSelect.exists()).toBe(true);
    expect(tenantSelect.element.value).toBe('1');
  });

  it('checks the name again when the state code changes, as a code allows repeated names', async () => {
    const wrapper = mountForm();
    const form = vi.mocked(useForm).mock.results.at(-1)!.value;

    await wrapper.get('#state_code').trigger('change');

    expect(form.validate).toHaveBeenCalledWith({ only: ['state_code', 'name.lt'] });
    wrapper.unmount();
  });
});
