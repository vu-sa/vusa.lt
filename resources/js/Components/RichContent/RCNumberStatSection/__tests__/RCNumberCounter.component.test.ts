import { mount } from '@vue/test-utils';
import { useTransition } from '@vueuse/core';
import { describe, expect, it, vi } from 'vite-plus/test';
import { nextTick, type Ref } from 'vue';

let intersectionCallback: ((entries: { isIntersecting: boolean }[]) => void) | undefined;

vi.mock('@vueuse/core', async (importOriginal) => ({
  ...(await importOriginal<typeof import('@vueuse/core')>()),
  TransitionPresets: { easeOutCubic: undefined },
  useIntersectionObserver: (
    _target: unknown,
    callback: (entries: { isIntersecting: boolean }[]) => void,
  ) => {
    intersectionCallback = callback;
    return { stop: vi.fn() };
  },
  useTransition: vi.fn((source: Ref<number>) => source),
}));

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';

import { STATIC_PREVIEW_KEY } from '../../Editor/staticPreview';
import RCNumberCounter from '../RCNumberCounter.vue';

describe('RCNumberCounter', () => {
  it('disables interpolation when the motion preference changes', async () => {
    const preferences = useAccessibilityPreferences();
    preferences.reset();
    const wrapper = mount(RCNumberCounter, { props: { endNumber: 42 } });
    const options = vi.mocked(useTransition).mock.calls.at(-1)![1];
    expect(options).toHaveProperty('disabled.value', false);
    preferences.reduceMotion.value = true;
    await nextTick();
    expect(options).toHaveProperty('disabled.value', true);
    expect(wrapper.text()).toBe('42');
    wrapper.unmount();
    preferences.reset();
  });

  it('shows the final figure at once in a scaled preview, without waiting to be seen', () => {
    const wrapper = mount(RCNumberCounter, {
      props: { endNumber: 1500, showPlus: true },
      global: { provide: { [STATIC_PREVIEW_KEY as symbol]: true } },
    });

    expect(wrapper.text()).toBe('1500+');
  });

  it('updates an already-visible figure when its value changes', async () => {
    const wrapper = mount(RCNumberCounter, { props: { endNumber: 5 } });

    intersectionCallback?.([{ isIntersecting: true }]);
    await nextTick();
    await wrapper.setProps({ endNumber: 42 });

    expect(wrapper.text()).toBe('42');
  });
});
