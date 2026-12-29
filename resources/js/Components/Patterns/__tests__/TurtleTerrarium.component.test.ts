import { mount } from '@vue/test-utils';
import { expect, it } from 'vite-plus/test';
import { defineComponent, h, nextTick } from 'vue';

import { createStartFmProvider, type StartFmContext } from '@/Composables/useStartFm';

import TurtleTerrarium from '../TurtleTerrarium.vue';

it('wears headphones and nods only while the radio can be heard', async () => {
  let radio!: StartFmContext;
  const wrapper = mount(
    defineComponent({
      setup() {
        radio = createStartFmProvider();
        return () => h(TurtleTerrarium);
      },
    }),
  );
  const headphones = () => wrapper.find('[data-slot="turtle-headphones"]').exists();
  const nod = () => wrapper.get('svg.turtle').attributes('data-nod');

  expect(headphones()).toBe(false);
  expect(nod()).toBeUndefined();

  radio.status.value = 'playing';
  await nextTick();
  expect(headphones()).toBe(true);
  expect(nod()).toBe('steady');

  // A short rebuffering doesn't take them off.
  radio.isOpen.value = true;
  radio.onWaiting();
  await nextTick();
  expect(radio.status.value).toBe('connecting');
  expect(headphones()).toBe(true);

  radio.toggleMute();
  await nextTick();
  expect(headphones()).toBe(false);
  expect(nod()).toBeUndefined();
  wrapper.unmount();
});
