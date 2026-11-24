import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { usePreferredReducedMotion } from '@vueuse/core';

import { useUIPreferences } from '@/Composables/useUIPreferences';
import type { ActiveSeason, PageProps } from '@/Types';

export function useSeason() {
  const page = usePage<PageProps>();
  const { seasonalDecorations, seasonalWeather } = useUIPreferences();
  const preferredReducedMotion = usePreferredReducedMotion();
  const season = computed<ActiveSeason | null>(() => page.props.season ?? null);
  const decorationsOn = computed(() => season.value !== null && seasonalDecorations.value);
  /** The winter background (sky and real snow); its own switch, independent of the decorations. */
  const weatherOn = computed(() => season.value !== null && seasonalWeather.value);
  const reducedMotion = computed(() => preferredReducedMotion.value === 'reduce');

  return { season, decorationsOn, weatherOn, reducedMotion };
}
