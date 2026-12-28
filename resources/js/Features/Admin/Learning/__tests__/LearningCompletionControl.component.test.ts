import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';
import { LearningImportance } from '@/Types/enums';

import LearningCompletionControl from '../LearningCompletionControl.vue';
import { step } from './fixtures';

describe('LearningCompletionControl', () => {
  it('celebrates only the moment something is marked done', async () => {
    const wrapper = mount(LearningCompletionControl, { props: { step: step(), modelValue: true } });
    expect(wrapper.find('[data-celebrating]').exists()).toBe(false);
    await wrapper.setProps({ modelValue: false });
    await wrapper.setProps({ modelValue: true });
    expect(wrapper.get('[role="checkbox"]').attributes('data-celebrating')).toBe('true');
    expect(wrapper.find('.learning-check-burst').exists()).toBe(true);
    expect(wrapper.get('[role="checkbox"]').classes()).toContain('border-2');
    wrapper.unmount();
  });

  it('uses a dashed optional outline and keeps the pointer on the visible control', async () => {
    const wrapper = mount(LearningCompletionControl, {
      props: { step: step({ importance: LearningImportance.Optional }), modelValue: false },
    });
    const checkbox = wrapper.get('[role="checkbox"]');
    expect(checkbox.classes()).toContain('border-dashed');
    expect(checkbox.classes()).toContain('cursor-pointer');
    expect(checkbox.classes()).toContain('pointer-coarse:before:-inset-3');
    expect(wrapper.classes()).not.toContain('cursor-pointer');
    expect(checkbox.classes()).toContain('enabled:hover:bg-muted');
    await checkbox.trigger('click');
    expect(wrapper.emitted('update:modelValue')).toEqual([[true]]);
    wrapper.unmount();
  });

  it.each([false, true])(
    'shows automatic tracking inside pending and completed controls: %s',
    async (checked) => {
      const wrapper = mount(LearningCompletionControl, {
        props: {
          step: step({ automaticallyTracked: true, autoCompleted: checked }),
          modelValue: checked,
        },
        global: { stubs: commonStubs },
      });
      expect(wrapper.get('[role="img"]').attributes('aria-label')).toBe(
        checked ? 'learning.path.auto_help' : 'learning.path.auto_pending',
      );
      expect(wrapper.get('[role="checkbox"]').attributes('aria-checked')).toBe(String(checked));
      expect(wrapper.get('[role="img"]').classes()).not.toContain('fill-current');
      expect(wrapper.get('[role="checkbox"]').attributes('aria-readonly')).toBe('true');
      expect(wrapper.find('[data-slot="checkbox-indicator"]').exists()).toBe(false);
      await wrapper.get('[role="checkbox"]').trigger('click');
      expect(wrapper.emitted('update:modelValue')).toBeUndefined();
      wrapper.unmount();
    },
  );

  it('keeps essential outlines distinct and automatic completion in success colors', async () => {
    const wrapper = mount(LearningCompletionControl, {
      props: {
        step: step({ importance: LearningImportance.Essential, automaticallyTracked: true }),
        modelValue: false,
      },
      global: { stubs: commonStubs },
    });
    expect(wrapper.get('[role="checkbox"]').classes()).toContain('text-brand');
    await wrapper.setProps({ modelValue: true });
    expect(wrapper.get('[role="checkbox"]').classes()).toContain('bg-status-success-surface');
    expect(wrapper.get('[role="checkbox"]').classes()).toContain('text-status-success');
    await wrapper.setProps({ step: step({ importance: LearningImportance.Essential }) });
    expect(wrapper.get('[role="checkbox"]').classes()).toContain(
      'data-[state=checked]:bg-brand-fill',
    );
    wrapper.unmount();
  });

  it('renders the normal check icon for completed manual steps', () => {
    const wrapper = mount(LearningCompletionControl, { props: { step: step(), modelValue: true } });
    expect(wrapper.find('[data-slot="checkbox-indicator"] svg').exists()).toBe(true);
    expect(wrapper.find('[role="img"]').exists()).toBe(false);
    wrapper.unmount();
  });
});
