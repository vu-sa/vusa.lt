import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import IconPicker from '@/Components/AdminForms/IconPicker.vue';

vi.mock('@iconify/vue', () => ({ Icon: { props: ['icon'], template: '<i :data-icon="icon" />' } }));

describe('IconPicker.vue', () => {
  it('shows the chosen icon once, by a readable name, and clears it', async () => {
    const wrapper = mount(IconPicker, { props: { icon: 'people-team-16-filled' } });

    expect(wrapper.findAll('[data-icon="fluent:people-team-16-filled"]')).toHaveLength(1);
    expect(wrapper.text()).toContain('People team');

    await wrapper.get('[data-testid="icon-picker-clear"]').trigger('click');
    expect(wrapper.emitted('update:icon')).toEqual([[null]]);
    wrapper.unmount();
  });
});
