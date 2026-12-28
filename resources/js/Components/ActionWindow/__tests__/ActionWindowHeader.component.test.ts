import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { ModelEnum } from '@/Types/enums';

import ActionWindowHeader from '../ActionWindowHeader.vue';

const identity = { entity: ModelEnum.MEETING, label: 'action_window.flows.new_meeting' };

describe('ActionWindowHeader', () => {
  it('names the job and marks only the current step in brand', () => {
    const wrapper = mount(ActionWindowHeader, {
      props: { identity, progress: { step: 3, total: 5 }, canGoBack: true },
    });

    expect(wrapper.text()).toContain('action_window.flows.new_meeting');
    expect(wrapper.text()).toContain('action_window.common.step 3 / 5');
    const current = wrapper
      .findAll('[data-slot="action-window-progress"] > span')
      .map((step) => step.find('.bg-brand-fill').exists());
    expect(current).toEqual([false, false, true, false, false]);
  });

  it('splits the current step when a screen was opened within it', () => {
    const wrapper = mount(ActionWindowHeader, {
      props: { identity, progress: { step: 2, total: 3, parts: 2 } },
    });

    const steps = wrapper.findAll('[data-slot="action-window-progress"] > span');
    expect(steps.map((step) => step.findAll('span').length)).toEqual([1, 2, 1]);
    expect(
      steps[1]!.findAll('span').map((part) => part.classes().includes('bg-brand-fill')),
    ).toEqual([false, true]);
  });

  it('can always be closed, and goes back only when there is somewhere to go', async () => {
    const wrapper = mount(ActionWindowHeader, { props: { canGoBack: false } });
    expect(wrapper.findAll('button')).toHaveLength(1);
    await wrapper.get('[aria-label="common.close"]').trigger('click');
    expect(wrapper.emitted('close')).toHaveLength(1);

    await wrapper.setProps({ canGoBack: true });
    await wrapper.get('[aria-label="common.back"]').trigger('click');
    expect(wrapper.emitted('back')).toHaveLength(1);
  });
});
