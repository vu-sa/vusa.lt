import { useForm } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { stubSheetForm } from '@/tests/stubs';

import FormFieldForm from '../FormFieldForm.vue';

const real = await vi.importActual<{ useForm: typeof useForm }>('@inertiajs/vue3');
const wrappers: ReturnType<typeof mount>[] = [];

function createWrapper(overrides = {}, hasRegistrations = false) {
  const wrapper = mount(FormFieldForm, {
    props: {
      open: true,
      formField: {
        id: 'new-1',
        type: 'string',
        subtype: null,
        label: { lt: 'Klausimas', en: 'Question' },
        description: { lt: '', en: '' },
        options: [],
        is_required: false,
        use_model_options: false,
        option_source: null,
        default_value: { lt: '', en: '' },
        placeholder: { lt: '', en: '' },
        ...overrides,
      },
      hasRegistrations,
      savedField: hasRegistrations ? { is_required: false, ...overrides } : undefined,
      fieldModels: [
        { value: 'tenant', label: 'Padaliniai' },
        { value: 'institution', label: 'Institucijos' },
      ],
    },
    global: {
      stubs: {
        SheetForm: stubSheetForm,
        TiptapEditor: {
          props: ['modelValue'],
          template: '<textarea data-testid="description" :value="modelValue" />',
        },
      },
    },
  });
  wrappers.push(wrapper);
  return wrapper;
}

beforeEach(() => vi.mocked(useForm).mockImplementation(real.useForm));
afterEach(() => {
  wrappers.splice(0).forEach((wrapper) => wrapper.unmount());
  vi.restoreAllMocks();
});

describe('form field native selects', () => {
  it('edits the field type and nullable subtype through native controls', async () => {
    const wrapper = createWrapper();
    await wrapper.get('select#subtype').setValue('email');
    const submit = wrapper.get('form');
    await submit.trigger('submit');
    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({ type: 'string', subtype: 'email' });
    await wrapper.get('select#subtype').setValue('');
    await submit.trigger('submit');
    expect(wrapper.emitted('submit')?.[1]?.[0]).toMatchObject({ subtype: null });
    await wrapper.get('select#type').setValue('number');
    await flushPromises();
    expect(wrapper.find('select#subtype').exists()).toBe(false);
  });

  it('edits model option sources with a native select', async () => {
    const wrapper = createWrapper({ type: 'enum', use_model_options: true });
    await wrapper.find('button[aria-expanded]').trigger('click');
    await wrapper.get('select#option_source').setValue('institution');
    const submit = wrapper.get('form');
    await submit.trigger('submit');
    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({ option_source: 'institution' });
  });

  it('saves checkbox values and associates their labels', async () => {
    const wrapper = createWrapper({ type: 'enum' });
    await wrapper.find('button[aria-expanded]').trigger('click');
    await wrapper.get('#use_model_options').trigger('click');
    await wrapper.get('#is_required').trigger('click');
    expect(wrapper.get('label[for="use_model_options"]').exists()).toBe(true);
    expect(wrapper.get('label[for="is_required"]').exists()).toBe(true);

    const submit = wrapper.get('form');
    await submit.trigger('submit');
    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({
      use_model_options: true,
      is_required: true,
    });
  });

  it('keeps field types locked once registrations exist', () => {
    const wrapper = createWrapper({}, true);
    expect(wrapper.get('select#type').attributes('disabled')).toBeDefined();
    expect(wrapper.get('select#subtype').attributes('disabled')).toBeDefined();
  });

  it('keeps saved option values and lets new choices remain editable before saving the form', async () => {
    const wrapper = createWrapper(
      {
        type: 'enum',
        options: [{ value: 'original', label: { lt: 'Pirmas', en: 'First' } }],
      },
      true,
    );

    expect(wrapper.get('#is_required').attributes('disabled')).toBeDefined();
    expect(wrapper.find('[data-dynamic-list-row] button').exists()).toBe(false);
    expect(wrapper.get('[data-dynamic-list] input').attributes('disabled')).toBeDefined();

    await wrapper.get('[data-dynamic-list] > button').trigger('click');
    await wrapper.findAll('[data-dynamic-list] input')[2]!.setValue('new');
    await wrapper.get('form').trigger('submit');
    const draft = wrapper.emitted('submit')?.[0]?.[0] as Record<string, unknown>;
    expect(draft.options).toMatchObject([{ value: 'original' }, { value: 'new' }]);

    await wrapper.setProps({ open: false, formField: draft });
    await wrapper.setProps({ open: true });
    const inputs = wrapper.findAll('[data-dynamic-list] input');
    expect(inputs[0]?.attributes('disabled')).toBeDefined();
    expect(inputs[2]?.attributes('disabled')).toBeUndefined();
    expect(wrapper.findAll('[data-dynamic-list-row] button')).toHaveLength(1);
  });

  it('locks one draft choice per equivalent saved value', async () => {
    const label = { lt: 'Pasirinkimas', en: 'Choice' };
    const wrapper = createWrapper(
      {
        type: 'enum',
        options: [
          { value: '1', label },
          { value: '', label },
          { value: '1', label },
        ],
      },
      true,
    );

    await wrapper.setProps({
      open: false,
      savedField: {
        options: [
          { value: 1, label },
          { value: null, label },
        ],
      },
    });
    await wrapper.setProps({ open: true });

    const inputs = wrapper.findAll('[data-dynamic-list] input');
    expect(inputs[0]?.attributes('disabled')).toBeDefined();
    expect(inputs[2]?.attributes('disabled')).toBeDefined();
    expect(inputs[4]?.attributes('disabled')).toBeUndefined();
  });

  it('locks the model source on an answered field', async () => {
    const wrapper = createWrapper(
      { type: 'enum', use_model_options: true, option_source: 'institution' },
      true,
    );
    await wrapper.get('button[aria-expanded]').trigger('click');

    expect(wrapper.get('#use_model_options').attributes('disabled')).toBeDefined();
    expect(wrapper.get('select#option_source').attributes('disabled')).toBeDefined();
  });

  it('edits every translatable text in the language the sheet switch shows', async () => {
    const wrapper = createWrapper({
      type: 'enum',
      options: [{ value: 'a', label: { lt: 'Taip', en: '' } }],
      placeholder: null,
    });

    await wrapper.get('[data-testid="form-locale-en"]').trigger('click');
    await wrapper.get('#form-field-label').setValue('Question?');
    await wrapper.get('#placeholder').setValue('Type here');
    await wrapper.get('#option-label-0').setValue('Yes');
    await wrapper.get('form').trigger('submit');

    expect(wrapper.emitted('submit')?.[0]?.[0]).toMatchObject({
      label: { lt: 'Klausimas', en: 'Question?' },
      placeholder: { lt: '', en: 'Type here' },
      options: [{ value: 'a', label: { lt: 'Taip', en: 'Yes' } }],
    });
  });
});
