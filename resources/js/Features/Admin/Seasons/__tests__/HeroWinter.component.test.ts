import { mount } from '@vue/test-utils';
import { expect, it, vi } from 'vite-plus/test';
import { nextTick, ref } from 'vue';

import type { QuietPhase } from '@/Composables/useQuietMode';

import HeroWinter from '../advent/HeroWinter.vue';

const phase = ref<QuietPhase>('off');
vi.mock('@/Composables/useQuietMode', async (original) => ({
  ...(await original<object>()),
  get quietPhase() {
    return phase;
  },
}));
vi.mock('@/Features/Admin/Appearance/useAppearance', async () => {
  const { ref: value } = await import('vue');
  return { useBackgroundWeather: () => ({ snow: value(2), wind: value(0) }) };
});

it('stops its snow once quiet mode has faded it away', async () => {
  const wrapper = mount(HeroWinter);
  const snows = () => wrapper.find('[data-slot="snow-fall"]').exists();
  expect(snows()).toBe(true);

  phase.value = 'leaving';
  await nextTick();
  expect(snows()).toBe(true);

  phase.value = 'quiet';
  await nextTick();
  expect(snows()).toBe(false);

  phase.value = 'returning';
  await nextTick();
  expect(snows()).toBe(true);
  wrapper.unmount();
});
