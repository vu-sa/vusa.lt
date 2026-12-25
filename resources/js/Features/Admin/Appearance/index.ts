/**
 * How Mano VU SA looks for one person: the only module shared code may import from this feature
 * (ESLint `import-x/no-restricted-paths`). Anything heavy is lazy, so a plain page loads none of it.
 */
import { defineAsyncComponent } from 'vue';

export { default as AppBackground } from './AppBackground.vue';
/** The chosen city's weather beside Pradžia's date. */
export const HeroWeather = defineAsyncComponent(() => import('./weather/HeroWeather.vue'));
