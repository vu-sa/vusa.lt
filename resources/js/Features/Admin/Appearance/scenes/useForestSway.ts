import { computed, type Ref, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useEffectFrames } from '@/Composables/useEffectFrames';
import { quietPhase } from '@/Composables/useQuietMode';

import { tipShift } from './firSway';
import type { ForestRow } from './forest';

// Module state: firs drawn twice, behind the glow and before it, have to sway as one.
let since: number | undefined;
let quietTime = 0;

/** Sways the firs in quiet mode, each group from its base, so the trunks stay where they are. */
export function useForestSway(
  firs: Readonly<Ref<SVGPathElement[] | null>>,
  rows: ForestRow[],
  wind: () => number,
): void {
  const { isReducedMotion } = useAccessibilityPreferences();
  const isAway = computed(() => quietPhase.value === 'leaving' || quietPhase.value === 'quiet');
  const groups = rows.flatMap((row) => row.paths.map((_, group) => ({ row, group })));
  /** 1 while it is quiet, back to 0 as the page returns, so no fir jumps upright. */
  let hold = 0;

  // So slow a sway needs no more frames, and each one repaints the forest.
  const { pause, resume } = useEffectFrames(
    ({ delta, time }) => {
      if (isAway.value) quietTime = time - (since ??= time);
      else hold = Math.max(0, hold - delta / 600);
      leanAll();
      if (hold === 0) pause();
    },
    { every: 3 },
  );
  watch(quietPhase, (phase) => {
    if (phase === 'leaving') since = undefined;
  });
  watch(
    () => isAway.value && !isReducedMotion.value,
    (sways) => {
      if (!sways) return;
      hold = 1;
      resume();
    },
    { immediate: true },
  );

  /** Written directly: a re-render compares every star. */
  function leanAll() {
    groups.forEach(({ row, group }, index) => {
      const slope = (tipShift(row.depth, group, quietTime, wind()) * hold) / row.height;
      const element = firs.value?.[index];
      if (slope === 0) element?.removeAttribute('transform');
      else {
        element?.setAttribute(
          'transform',
          `matrix(1 0 ${(-slope).toFixed(5)} 1 ${(slope * row.base).toFixed(3)} 0)`,
        );
      }
    });
  }
}
