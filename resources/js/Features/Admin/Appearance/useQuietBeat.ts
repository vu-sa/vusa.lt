import { useRafFn } from '@vueuse/core';
import { type MaybeRefOrGetter, toValue, watch } from 'vue';

import { createTurtleNod } from '@/Components/Patterns/turtleNod';
import { useStartFm } from '@/Composables/useStartFm';

export interface QuietFrame {
  /** 0–1, the turtle's nod to the bass. Always 0 without sound levels: a flash out of time with the music only distracts. */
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
  const { hasLevels, readLevels } = useStartFm();
  let time = 0;
  let nextNod = createTurtleNod();
  let draw = begin();

  const { pause, resume } = useRafFn(
    ({ delta }) => {
      time += delta;
      const nod = hasLevels.value ? nextNod(readLevels()?.bass ?? 0, delta) : 0;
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
