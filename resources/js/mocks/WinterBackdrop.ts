import { defineComponent, h } from 'vue';

import RainFall from '@/Features/Admin/Appearance/falling/RainFall.vue';
import SnowFall from '@/Features/Admin/Appearance/falling/SnowFall.vue';
import WinterScene from '@/Features/Admin/Appearance/scenes/WinterScene.vue';

/**
 * `AppBackground.vue` as the admin shell shows it, without its preference checks, which each story mocks its own way.
 * `contained` keeps it inside its story on a Docs page; otherwise it fills the window.
 */
export const WinterBackdrop = defineComponent({
  props: { falling: { type: String, default: 'winter' }, contained: Boolean },
  setup(props) {
    const place = () => (props.contained ? 'absolute overflow-hidden' : 'fixed');

    return () =>
      h('div', { 'aria-hidden': 'true', 'data-slot': 'story-winter' }, [
        h(
          'div',
          {
            'data-slot': 'app-background-scene',
            class: ['pointer-events-none inset-0 -z-10', place()],
          },
          [h(WinterScene, { cloudCover: 60 })],
        ),
        h('div', { class: ['pointer-events-none inset-0 -z-10', place()] }, [
          h(SnowFall, { intensity: props.falling === 'snow' ? 2 : 0, wind: 4, density: 0.4 }),
          h(RainFall, { intensity: props.falling === 'rain' ? 2 : 0, wind: 4, density: 0.4 }),
        ]),
      ]);
  },
});
