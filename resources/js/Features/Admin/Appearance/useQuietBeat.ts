import { useRafFn } from '@vueuse/core';
import { type MaybeRefOrGetter, toValue, watch } from 'vue';

import { createTurtleNod } from '@/Components/Patterns/turtleNod';
import { useStartFm } from '@/Composables/useStartFm';

/** Without sound levels, as on phones: in step with the turtle's own slow nod. */
const STEADY_BEAT = 1300;

export interface QuietFrame {
  /** 0–1, the turtle's nod; still while nothing is heard. */
  nod: number;
  delta: number;
  /** In ms since it began. */
  time: number;
}

/** Calls `draw` on every frame while `active`, starting over each time. */
export function useQuietBeat(
  active: MaybeRefOrGetter<boolean>,
  begin: () => (frame: QuietFrame) => void,
): void {
  const { isListening, hasLevels, readLevels } = useStartFm();
  let time = 0;
  let nextNod = createTurtleNod();
  let draw = begin();

  const { pause, resume } = useRafFn(
    ({ delta }) => {
      time += delta;
      const steady = isListening.value ? (1 - Math.cos((time / STEADY_BEAT) * 2 * Math.PI)) / 2 : 0;
      const nod = hasLevels.value ? nextNod(readLevels()?.bass ?? 0, delta) : steady;
      draw({ nod, delta, time });
    },
    { immediate: false },
  );
  watch(
    () => toValue(active),
    (now) => {
      if (!now) return pause();
      time = 0;
      nextNod = createTurtleNod();
      draw = begin();
      resume();
    },
    { immediate: true },
  );
}
