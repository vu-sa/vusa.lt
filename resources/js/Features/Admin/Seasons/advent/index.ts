import { defineAsyncComponent, h, type Component } from 'vue';

import type { SeasonalAnchorName } from '../anchors';

/** The winter pack, one lazy chunk per piece so a quiet page loads none of it. */
export const ADVENT_ANCHORS: Record<SeasonalAnchorName, Component> = {
  'section-tabs': defineAsyncComponent(() => import('./TabsGarland.vue')),
  'context-bar': defineAsyncComponent(() => import('./ContextBarOrnament.vue')),
  'home-hero': defineAsyncComponent(() => import('./HeroWinter.vue')),
  'winter-sky': defineAsyncComponent(() => import('./WinterSky.vue')),
  'login-photo': defineAsyncComponent(() => import('./LoginWinter.vue').then(m => ({ render: () => h(m.default, { place: 'photo' }) }))),
  'login-corner': defineAsyncComponent(() => import('./LoginWinter.vue').then(m => ({ render: () => h(m.default, { place: 'corner' }) }))),
};
