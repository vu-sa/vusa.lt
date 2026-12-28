import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import SegmentedToggle from '../SegmentedToggle.vue';

const options = [
  { value: 'rows', label: 'Eilutės' },
  { value: 'table', label: 'Lentelė' },
  { value: 'preview', label: 'Peržiūra', disabled: true },
];

describe('SegmentedToggle', () => {
  it('moves one fill to the chosen segment', async () => {
    const wrapper = mount(SegmentedToggle, {
      props: { modelValue: 'rows', options, label: 'Rodinys' },
    });
    const thumb = () => wrapper.get('[data-slot="segmented-toggle-thumb"]').attributes('style');
    expect(thumb()).toContain('translateX(0%)');

    await wrapper.findAll('[role="radio"]')[1]!.trigger('click');
    expect(wrapper.emitted('update:modelValue')).toEqual([['table']]);

    await wrapper.setProps({ modelValue: 'table' });
    expect(thumb()).toContain('translateX(100%)');
    expect(
      wrapper.findAll('[role="radio"]').map((radio) => radio.attributes('aria-checked')),
    ).toEqual(['false', 'true', 'false']);
  });

  it('keeps a disabled segment unselectable', async () => {
    const wrapper = mount(SegmentedToggle, {
      props: { modelValue: 'rows', options, label: 'Rodinys' },
    });
    await wrapper.findAll('[role="radio"]')[2]!.trigger('click');
    expect(wrapper.emitted('update:modelValue')).toBeUndefined();
  });
});
