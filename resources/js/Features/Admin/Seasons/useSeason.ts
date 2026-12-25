import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useUIPreferences } from '@/Composables/useUIPreferences';

import type { ActiveSeason, PageProps } from '@/Types';

export function useSeason() {
  const page = usePage<PageProps>();
  const { seasonalDecorations } = useUIPreferences();
  const { isReducedMotion } = useAccessibilityPreferences();
  const season = computed<ActiveSeason | null>(() => page.props.season ?? null);
  const decorationsOn = computed(() => season.value !== null && seasonalDecorations.value);
  const reducedMotion = computed(() => isReducedMotion.value);

  return { season, decorationsOn, reducedMotion };
}
