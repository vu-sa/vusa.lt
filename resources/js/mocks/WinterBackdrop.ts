import { defineComponent, h } from 'vue';

import ForestBackdrop from '@/Features/Admin/Seasons/weather/ForestBackdrop.vue';
import SkyClouds from '@/Features/Admin/Seasons/weather/SkyClouds.vue';
import SnowFall from '@/Features/Admin/Seasons/weather/SnowFall.vue';

/**
 * `WinterSky.vue` as the admin shell shows it, without its season and preference checks, which each story mocks its own way.
 * `contained` keeps it inside its story on a Docs page; otherwise it fills the window.
 */
export const WinterBackdrop = defineComponent({
  props: { snowing: Boolean, contained: Boolean },
  setup(props) {
    const place = () => (props.contained ? 'absolute overflow-hidden' : 'fixed');

    return () => h('div', { 'aria-hidden': 'true', 'data-slot': 'story-winter' }, [
      h('div', { 'data-slot': 'winter-sky-backdrop', 'class': ['pointer-events-none inset-0 -z-10', place()] }, [
        h(ForestBackdrop, { strength: 'ambient', class: 'absolute inset-0 h-full w-full' }),
        h(SkyClouds, { strength: 'ambient', cover: 60, class: 'absolute inset-x-0 top-12 h-[55vh] w-full md:top-20' }),
      ]),
      h('div', { class: ['pointer-events-none inset-0 -z-10', place()] }, [
        h(SnowFall, { intensity: props.snowing ? 2 : 0, wind: 4, density: 0.4 }),
      ]),
    ]);
  },
});
