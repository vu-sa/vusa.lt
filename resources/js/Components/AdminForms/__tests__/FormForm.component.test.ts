import { mount } from '@vue/test-utils';
import { describe, it, expect, beforeEach, afterEach, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import FormForm from '@/Components/AdminForms/FormForm.vue';

describe('FormForm.vue', () => {
  let wrapper: ReturnType<typeof mount>;

  const defaultProps = {
    form: {
      id: 1,
      name: { lt: 'Test forma', en: 'Test Form' },
      description: { lt: 'Aprašymas', en: 'Description' },
      path: { lt: 'testas', en: 'test' },
      tenant_id: 1,
      publish_time: null,
      registrations_count: 0,
      form_fields: [],
    },
    assignableTenants: [
      { id: 1, shortname: 'VU SA' },
      { id: 2, shortname: 'VU IF' },
    ],
    fieldModelOptions: [{ value: 'App\\Models\\User', label: 'User' }],
    fieldModelFields: [{ value: 'name', label: 'Name' }],
  };

  interface FormFormVm {
    form: {
      patch: unknown;
      post: unknown;
      data: unknown;
      name: Record<'lt' | 'en', string>;
      path: Record<'lt' | 'en', string>;
      form_fields: Array<{
        id: string;
        type: string;
        label: Record<string, string>;
        order: number;
        is_required: boolean;
      }>;
    };
    showFormFieldModal: boolean;
    pathChangedOnExistingForm: boolean;
    selectedFormField: { id: string; label: Record<string, string> };
    onPathInput: (locale: 'lt' | 'en', value: string) => void;
    handleDeleteFormField: (field: { id: string }) => void;
    handleEditFormField: (field: unknown) => void;
    handleNewFormFieldCreate: () => void;
  }

  const createWrapper = (props = {}) => {
    return mount(FormForm, {
      props: {
        ...defaultProps,
        ...props,
      },
      global: {
        stubs: {
          // Complex third-party components that may break in jsdom
          TiptapEditor: {
            template:
              '<textarea :value="modelValue" @input="$emit(\'update:modelValue\', $event.target.value)"></textarea>',
            props: ['modelValue'],
          },
          FormFieldForm: {
            props: ['open'],
            template:
              '<form v-if="open" class="card-modal" @submit.prevent="$emit(\'submit\', { id: \'new-id\', type: \'string\', label: { lt: \'New\' } })"><button type="submit">Submit Field</button></form>',
          },
          // Icons: stubbed to reduce noise and avoid auto-import complexity
          IFluentAdd24Filled: {
            template: '<span class="icon-add" />',
          },
          IFluentEdit24Filled: {
            template: '<span class="icon-edit" />',
          },
          IFluentDelete24Filled: {
            template: '<span class="icon-delete" />',
          },
          IFluentTextT24Regular: {
            template: '<span class="icon-text" />',
          },
          IFluentTextAsterisk20Filled: {
            template: '<span class="icon-asterisk" />',
          },
        },
      },
    });
  };

  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  describe('rendering', () => {
    it('renders form with name input', () => {
      wrapper = createWrapper();

      expect(wrapper.find('section').exists()).toBe(true);
      expect(wrapper.find('input').exists()).toBe(true);
    });

    it('renders tenant select when assignable tenants exist', () => {
      wrapper = createWrapper();

      const selects = wrapper.findAll('select');
      expect(selects.length).toBeGreaterThan(0);
    });

    it('shows an empty state without fields', () => {
      wrapper = createWrapper();

      expect(wrapper.get('[data-slot="empty-state"]').text()).toContain('forms.no_fields');
    });

    it('displays registration count', () => {
      wrapper = createWrapper();

      // $t is mocked to return the key, so assert the i18n key renders.
      expect(wrapper.text()).toContain('forms.helpers.registrations_count');
    });
  });

  describe('form fields', () => {
    it('opens modal when add button is clicked', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as FormFormVm;

      const addButton = wrapper.findAll('button').find((b) => b.text().includes('common.add'));
      expect(addButton).toBeDefined();

      await addButton!.trigger('click');
      await nextTick();

      expect(vm.showFormFieldModal).toBe(true);
      expect(wrapper.find('.card-modal').exists()).toBe(true);
    });

    it('does not allow adding fields when there are registrations', async () => {
      const formWithRegistrations = {
        ...defaultProps.form,
        registrations_count: 5,
      };
      wrapper = createWrapper({ form: formWithRegistrations });

      const addButton = wrapper.findAll('button').find((b) => b.text().includes('common.add'));
      expect(addButton).toBeUndefined();
    });

    it('renders existing form fields in the table', () => {
      const formWithFields = {
        ...defaultProps.form,
        form_fields: [
          { id: 'field-1', type: 'string', label: { lt: 'Field 1' }, order: 1, is_required: false },
        ],
      };
      wrapper = createWrapper({ form: formWithFields });

      expect(
        wrapper.findAll('[data-slot="collection-row-list"] [data-collection-row]'),
      ).toHaveLength(1);
      expect(wrapper.text()).toContain('Field 1');
    });

    it('removes a form field when handleDeleteFormField is called', async () => {
      const formWithFields = {
        ...defaultProps.form,
        form_fields: [
          { id: 'field-1', type: 'string', label: { lt: 'Field 1' }, order: 1, is_required: false },
        ],
      };
      wrapper = createWrapper({ form: formWithFields });
      const vm = wrapper.vm as unknown as FormFormVm;

      expect(vm.form.form_fields).toHaveLength(1);

      // Call the component method directly (DOM event bubbling through stubs is unreliable)
      vm.handleDeleteFormField({ id: 'field-1' });
      await nextTick();

      expect(vm.form.form_fields).toHaveLength(0);
    });
  });

  describe('answers', () => {
    it('asks for a closing message only once a closing time is set', async () => {
      wrapper = createWrapper();
      expect(wrapper.find('#form-closed-message').exists()).toBe(false);
      wrapper.unmount();

      wrapper = createWrapper({
        form: { ...defaultProps.form, close_time: '2026-12-31T10:00:00Z', closed_message: null },
      });
      expect(wrapper.find('#form-closed-message').exists()).toBe(true);
    });

    it('shows the closing time in Vilnius time and keeps the moment', () => {
      wrapper = createWrapper({
        form: { ...defaultProps.form, close_time: '2026-12-31T10:00:00Z', closed_message: null },
      });
      const picker = wrapper
        .findAllComponents({ name: 'DateTimePicker' })
        .find((item) => item.props('id') === 'form-close-time');

      expect(picker?.props('timeZone')).toBe('Europe/Vilnius');
      expect(picker?.props('modelValue')).toEqual(new Date('2026-12-31T10:00:00Z'));
    });

    it.each([
      [0, false],
      [5, true],
    ])('with %s answers, locks anonymity: %s', (count, locked) => {
      wrapper = createWrapper({ form: { ...defaultProps.form, registrations_count: count } });

      expect(wrapper.getComponent({ name: 'FormCheckboxRow' }).props('disabled')).toBe(locked);
    });
  });

  describe('URL generation', () => {
    const blankPathForm = {
      ...defaultProps.form,
      id: undefined,
      name: { lt: '', en: '' },
      path: { lt: '', en: '' },
    };

    it('generates the path from the name when the path is empty', async () => {
      wrapper = createWrapper({ form: blankPathForm });
      const vm = wrapper.vm as unknown as FormFormVm;

      vm.form.name.lt = 'Narių registracija';
      vm.form.name.en = 'Member registration';
      await nextTick();

      expect(vm.form.path.lt).toBe('nariu-registracija');
      expect(vm.form.path.en).toBe('member-registration');
    });

    it('stops generating once the user edits the path', async () => {
      wrapper = createWrapper({ form: blankPathForm });
      const vm = wrapper.vm as unknown as FormFormVm;

      vm.form.name.lt = 'Narių registracija';
      await nextTick();
      expect(vm.form.path.lt).toBe('nariu-registracija');

      vm.onPathInput('lt', 'mano-nuoroda');
      vm.form.name.lt = 'Visai kitas pavadinimas';
      await nextTick();

      expect(vm.form.path.lt).toBe('mano-nuoroda');
    });

    it('never overwrites a path an existing form already has', async () => {
      // defaultProps.form arrives with path { lt: 'testas', en: 'test' }
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as FormFormVm;

      vm.form.name.lt = 'Visiškai naujas pavadinimas';
      await nextTick();

      expect(vm.form.path.lt).toBe('testas');
    });

    it('adds no address when a saved form without one is renamed', async () => {
      wrapper = createWrapper({ form: { ...defaultProps.form, path: { lt: '', en: '' } } });
      const vm = wrapper.vm as unknown as FormFormVm;

      vm.form.name.lt = 'Naujas pavadinimas';
      await nextTick();

      expect(vm.form.path.lt).toBe('');
    });

    it('warns only after the path of an existing form is changed', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as FormFormVm;

      expect(vm.pathChangedOnExistingForm).toBe(false);

      vm.onPathInput('lt', 'kita-nuoroda');
      await nextTick();

      expect(vm.pathChangedOnExistingForm).toBe(true);
    });
  });

  describe('form field editing', () => {
    it('hands the modal a clone so a dismissed edit does not mutate the form', async () => {
      const formWithFields = {
        ...defaultProps.form,
        form_fields: [
          { id: 'field-1', type: 'string', label: { lt: 'Field 1' }, order: 1, is_required: false },
        ],
      };
      wrapper = createWrapper({ form: formWithFields });
      const vm = wrapper.vm as unknown as FormFormVm;

      vm.handleEditFormField(vm.form.form_fields[0]);
      vm.selectedFormField.label.lt = 'Discarded edit';
      await nextTick();

      expect(vm.form.form_fields[0].label.lt).toBe('Field 1');
    });

    it('gives each new field its own object rather than the shared template', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as FormFormVm;

      vm.handleNewFormFieldCreate();
      const first = vm.selectedFormField;
      first.label.lt = 'First field';

      vm.handleNewFormFieldCreate();
      await nextTick();

      expect(vm.selectedFormField.label.lt).toBe('');
      expect(vm.selectedFormField.id).not.toBe(first.id);
      expect(vm.selectedFormField.id).toMatch(/^new-/);
    });
  });

  describe('emits', () => {
    it('hands the form to the page on submit', async () => {
      wrapper = createWrapper();
      const vm = wrapper.vm as unknown as FormFormVm;

      const formPage = wrapper.findComponent({ name: 'FormPage' });
      expect(formPage.exists()).toBe(true);
      await formPage.vm.$emit('submit');

      expect(wrapper.emitted('submit:form')).toBeTruthy();
      expect(wrapper.emitted('submit:form')?.[0]?.[0]).toBe(vm.form);
    });

    it('forwards delete event from ConfirmDialog', async () => {
      wrapper = createWrapper({ enableDelete: true });

      const confirmDialog = wrapper.findComponent({ name: 'ConfirmDialog' });
      expect(confirmDialog.exists()).toBe(true);
      await confirmDialog.vm.$emit('confirm');

      expect(wrapper.emitted('delete')).toBeTruthy();
    });
  });
});
