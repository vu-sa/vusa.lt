import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { MultiSelect } from '@/Components/ui/multi-select';

const options = ['MIF', 'FilF', 'EVAF', 'ChGF'].map((label) => ({ id: label, label }));

describe('MultiSelect', () => {
  it('collapses tags beyond maxVisibleTags into a +N badge that names the hidden ones', () => {
    const wrapper = mount(MultiSelect, {
      props: { modelValue: options, options, maxVisibleTags: 2 },
    });

    expect(wrapper.text()).toContain('MIF');
    expect(wrapper.text()).toContain('FilF');
    expect(wrapper.text()).not.toContain('EVAF');
    const overflow = wrapper.get('[data-slot="multi-select-overflow"]');
    expect(overflow.text()).toBe('+2');
    expect(overflow.attributes('aria-label')).toBe('EVAF, ChGF');
  });

  it('opens the list from anywhere in a one-line field, tags included', async () => {
    const wrapper = mount(MultiSelect, {
      props: { modelValue: options, options, maxVisibleTags: 2 },
      attachTo: document.body,
    });

    expect(wrapper.find('[data-slot="multi-select-overflow"]').exists()).toBe(true);
    expect(document.body.querySelector('[role="listbox"]')).toBeNull();

    await wrapper.get('[data-slot="multi-select-overflow"]').trigger('click');
    await flushPromises();

    expect(document.body.querySelector('[role="listbox"]')?.textContent).toContain('ChGF');
    wrapper.unmount();
  });

  it('offers no way to take off a locked value', () => {
    const wrapper = mount(MultiSelect, {
      props: { modelValue: options.slice(0, 2), options, lockedValues: ['MIF'] },
    });
    const removals = wrapper.findAll('button .sr-only').map((label) => label.text());

    expect(removals.filter((text) => text.includes('MIF'))).toEqual([]);
    expect(removals.filter((text) => text.includes('FilF'))).toHaveLength(1);
  });

  it('wraps every tag when no limit is set', () => {
    const wrapper = mount(MultiSelect, { props: { modelValue: options, options } });

    for (const { label } of options) {
      expect(wrapper.text()).toContain(label);
    }
    expect(wrapper.find('[data-slot="multi-select-overflow"]').exists()).toBe(false);
  });
});
