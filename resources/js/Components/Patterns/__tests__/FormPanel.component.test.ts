import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import FormPanel from '@/Components/Patterns/FormPanel.vue';

const mountPanel = (props = {}) =>
  mount(FormPanel, {
    props: { title: 'Nustatymai', ...props },
    slots: { default: '<input id="organizer">', action: '<button data-testid="action" />' },
    attachTo: document.body,
  });

describe('FormPanel.vue', () => {
  it('has no toggle unless collapsible', () => {
    const wrapper = mountPanel();

    expect(wrapper.find('[data-slot="form-panel-trigger"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="action"]').exists()).toBe(true);
    expect(wrapper.find('#organizer').exists()).toBe(true);
    wrapper.unmount();
  });

  it('starts closed with its summary, keeps its fields mounted and opens on click', async () => {
    const wrapper = mountPanel({ collapsible: true, summary: 'VU SA · Tik LT' });
    const trigger = wrapper.get('[data-slot="form-panel-trigger"]');

    expect(trigger.attributes('aria-expanded')).toBe('false');
    expect(wrapper.get('[data-slot="form-panel-summary"]').text()).toBe('VU SA · Tik LT');
    expect(wrapper.find('#organizer').exists()).toBe(true);
    expect(wrapper.find('[data-testid="action"]').exists()).toBe(false);

    await trigger.trigger('click');

    expect(trigger.attributes('aria-expanded')).toBe('true');
    expect(wrapper.find('[data-slot="form-panel-summary"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="action"]').exists()).toBe(true);
    expect(trigger.find('[data-testid="action"]').exists()).toBe(false);
    wrapper.unmount();
  });

  it('opens when a field inside fails', async () => {
    const wrapper = mountPanel({ collapsible: true });
    await wrapper.setProps({ invalid: true });

    expect(wrapper.get('[data-slot="form-panel-trigger"]').attributes('aria-expanded')).toBe(
      'true',
    );
    wrapper.unmount();
  });
});
