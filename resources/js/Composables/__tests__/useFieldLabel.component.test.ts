import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { Field, FieldLabel } from '@/Components/ui/field';
import { Input } from '@/Components/ui/input';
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

  it('names a bare input after its Field, unless it names itself', () => {
    const wrapper = mount(Field, {
      slots: {
        default: () => [
          h(FieldLabel, () => 'Pavadinimas'),
          h(Input, { placeholder: 'pvz. Stipendijos' }),
          h(Input, { 'aria-label': 'Paantraštė' }),
        ],
      },
    });
    const [named, selfNamed] = wrapper.findAll('input');

    expect(wrapper.get('label').attributes('id')).toBeTruthy();
    expect(named!.attributes('aria-labelledby')).toBe(wrapper.get('label').attributes('id'));
    expect(selfNamed!.attributes('aria-labelledby')).toBeUndefined();
  });
});
