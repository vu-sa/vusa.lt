import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import { h } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { NumberField } from '@/Components/ui/number-field';

describe('useFieldLabel', () => {
  it('names a control without an id after the surrounding field', () => {
    const wrapper = mount(FormFieldWrapper, {
      props: { id: 'capacity', label: 'Kiekis' },
      slots: { default: () => h(NumberField, { modelValue: 1 }) },
    });

    const labelId = wrapper.get('input').attributes('aria-labelledby');

    expect(labelId).toBeTruthy();
    expect(wrapper.get(`[id="${labelId}"]`).text()).toContain('Kiekis');
  });

  it('leaves a control with its own id to the label', () => {
    const wrapper = mount(FormFieldWrapper, {
      props: { id: 'capacity', label: 'Kiekis' },
      slots: { default: () => h(NumberField, { modelValue: 1, id: 'capacity' }) },
    });

    expect(wrapper.get('input').attributes('aria-labelledby')).toBeUndefined();
    expect(wrapper.get('label').attributes('for')).toBe('capacity');
  });
});
