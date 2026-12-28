import { CircleCheck, CircleDot } from '@lucide/vue';
import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import RecordStatusMenu from '@/Components/Patterns/RecordStatusMenu.vue';
import { commonStubs } from '@/tests/stubs';

const mountMenu = (props: Record<string, unknown> = {}) =>
  mount(RecordStatusMenu, {
    props: {
      label: 'Būsena',
      value: 'open',
      options: [
        { value: 'open', status: { label: 'Atvira', role: 'attention', icon: CircleDot } },
        { value: 'resolved', status: { label: 'Išspręsta', role: 'success', icon: CircleCheck } },
      ],
      editable: true,
      ...props,
    },
    global: { stubs: commonStubs },
  });

describe('RecordStatusMenu', () => {
  it('emits a newly picked status, but not the current one', async () => {
    const wrapper = mountMenu();

    await wrapper.get('[data-status-option="open"]').trigger('click');
    expect(wrapper.emitted('change')).toBeUndefined();

    await wrapper.get('[data-status-option="resolved"]').trigger('click');
    expect(wrapper.emitted('change')).toEqual([['resolved']]);
  });

  it('is plain text for a reader', () => {
    const wrapper = mountMenu({ editable: false });

    expect(wrapper.get('[data-slot="record-status"]').text()).toBe('Atvira');
    expect(wrapper.find('button').exists()).toBe(false);
  });

  it('ignores another pick while a change is saving, keeping the trigger focusable', async () => {
    const wrapper = mountMenu({ pending: true });

    expect(wrapper.get('[data-slot="record-status-menu"]').attributes('disabled')).toBeUndefined();
    await wrapper.get('[data-status-option="resolved"]').trigger('click');
    expect(wrapper.emitted('change')).toBeUndefined();
  });
});
