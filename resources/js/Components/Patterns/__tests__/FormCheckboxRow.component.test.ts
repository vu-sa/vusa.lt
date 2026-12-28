import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import FormCheckboxRow from '@/Components/Patterns/FormCheckboxRow.vue';

describe('FormCheckboxRow', () => {
  it('renders a checkbox with label and hint and emits boolean updates on toggle', async () => {
    const wrapper = mount(FormCheckboxRow, {
      props: {
        modelValue: false,
        label: 'Rodyti puslapio kelią',
        hint: 'Navigacija viršuje.',
      },
      global: {
        stubs: {
          Checkbox: {
            props: ['modelValue', 'disabled'],
            emits: ['update:modelValue'],
            template:
              '<button type="button" role="checkbox" :aria-checked="modelValue" :disabled="disabled" @click="$emit(\'update:modelValue\', !modelValue)" />',
          },
        },
      },
    });

    expect(wrapper.text()).toContain('Rodyti puslapio kelią');
    expect(wrapper.text()).toContain('Navigacija viršuje.');
    const checkbox = wrapper.get('[role="checkbox"]');
    expect(checkbox.attributes('aria-checked')).toBe('false');

    await checkbox.trigger('click');
    expect(wrapper.emitted('update:modelValue')).toEqual([[true]]);
  });
});
