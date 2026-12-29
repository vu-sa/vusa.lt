import { useDark } from '@vueuse/core';
import { computed } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { quietPhase } from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';

/** Whether the dark scene may light up with the music: once quiet mode has emptied the page, while the sound can be read. */
export function useNightMusic() {
  const dark = useDark();
  const { isListening, hasLevels } = useStartFm();
  const { isReducedMotion } = useAccessibilityPreferences();

  return computed(
    () =>
      dark.value &&
      quietPhase.value === 'quiet' &&
      isListening.value &&
      hasLevels.value &&
      !isReducedMotion.value,
  );
}
