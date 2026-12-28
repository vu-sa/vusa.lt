import { mount } from '@vue/test-utils';
import { afterEach, expect, it, vi } from 'vite-plus/test';
import { defineComponent, h, nextTick, ref } from 'vue';

import { useHangingOrnament } from '../ornament/useHangingOrnament';

afterEach(() => vi.useRealTimers());

it('stops scheduling frames when the ornament is put down', async () => {
  vi.useFakeTimers({ toFake: ['requestAnimationFrame', 'cancelAnimationFrame'] });
  const wrapper = mount(
    defineComponent({
      setup() {
        return useHangingOrnament(ref<SVGGraphicsElement | null>(null));
      },
      render: () => h('div'),
    }),
  );

  wrapper.vm.pickUp();
  expect(vi.getTimerCount()).toBe(0);

  wrapper.vm.moveTo({ x: 100, y: 100 });
  vi.advanceTimersToNextFrame();
  expect(wrapper.vm.weight).not.toBeNull();
  expect(vi.getTimerCount()).toBe(1);

  wrapper.vm.putDown();
  expect(vi.getTimerCount()).toBe(0);
  wrapper.vm.length += 1;
  await nextTick();
  expect(vi.getTimerCount()).toBe(0);
  wrapper.unmount();
});
