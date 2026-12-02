export { ADVENT_ANCHORS } from './advent';
/**
 * The winter season's public face: the only module the rest of the app may import from this
 * feature (ESLint `import-x/no-restricted-paths`). Each export is a single seam in shared code;
 * anything heavy is lazy, so a dormant season costs the shared bundles next to nothing.
 */
import { defineAsyncComponent } from 'vue';

export { default as SeasonalRoot } from './SeasonalRoot.vue';
export { default as SeasonalAnchor } from './SeasonalAnchor.vue';
export { default as SeasonAccountMenuItems } from './SeasonAccountMenuItems.vue';
export { default as SeasonSettingsButton } from './SeasonSettingsButton.vue';
export { default as SeasonProfileFields } from './SeasonProfileFields.vue';
export { useSeason } from './useSeason';
/** The ornament someone hung this season, in the corner of their avatar. */
export const SeasonAvatarBadge = defineAsyncComponent(() => import('./avatar/AvatarOrnamentBadge.vue'));
export type { SeasonTreeSummary } from './SeasonTreeCard.vue';

/** Pradžia's tree: the card on phones and the hero's tree on wider screens, loaded only in season. */
export const SeasonTreeCard = defineAsyncComponent(() => import('./SeasonTreeCard.vue'));
export const SeasonTreeHero = defineAsyncComponent(() => import('./SeasonTreeHero.vue'));
/** The winter background's weather beside Pradžia's date, with the city to choose. */
export const SeasonHeroWeather = defineAsyncComponent(() => import('./weather/HeroWeather.vue'));
/** The week before the season on Pradžia: the time left. */
export const SeasonCountdown = defineAsyncComponent(() => import('./countdown/SeasonCountdown.vue'));

/** The fir's snowfall: a shared flag the countdown toggles, and the shell's one layer that answers it across pages. */
export { useSeasonSnow } from './useSeasonSnow';
export const SeasonSnowGust = defineAsyncComponent(() => import('./snow/SnowGust.vue'));
