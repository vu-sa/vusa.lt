import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import type { QuietPhase } from '@/Composables/useQuietMode';

import TurtleTerrarium from '../TurtleTerrarium.vue';

const phase = ref<QuietPhase>('off');
vi.mock('@/Composables/useQuietMode', async (original) => ({
  ...(await original<object>()),
  get quietPhase() {
    return phase;
  },
}));

it('takes no lettuce in quiet mode, without the still lamp of reduced motion', async () => {
  const wrapper = mount(TurtleTerrarium);
  const scene = wrapper.get('[data-slot="turtle-terrarium"]');
  scene.element.getBoundingClientRect = () => ({ left: 0, width: 288 }) as DOMRect;
  const leaves = () => wrapper.findAll('[data-slot="turtle-leaf"]').length;

  phase.value = 'quiet';
  await nextTick();
  await scene.trigger('click', { clientX: 10 });
  expect(leaves()).toBe(0);
  // Its styles would lower the lamp at once and only then fade it.
  expect(scene.attributes()).not.toHaveProperty('data-calm');

  phase.value = 'off';
  await nextTick();
  await scene.trigger('click', { clientX: 10 });
  expect(leaves()).toBe(1);
  wrapper.unmount();
});
