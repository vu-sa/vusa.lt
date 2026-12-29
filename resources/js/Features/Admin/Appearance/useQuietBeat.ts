import { type MaybeRefOrGetter, toValue, watch } from 'vue';

import { useEffectFrames } from '@/Composables/useEffectFrames';
import { useStartFm } from '@/Composables/useStartFm';

export interface QuietFrame {
  /** 0–1, a flash with each nod of the turtle. 0 without a clear beat: one out of time with the music only distracts. */
  light: number;
  /** 0–1: how hard the kick or the bass, and the hi-hats, hit since the last frame. */
  low: number;
  high: number;
  delta: number;
  /** In ms since it began. */
  time: number;
}

/** Calls `draw` on every frame while `active`, starting over each time. */
export function useQuietBeat(
  active: MaybeRefOrGetter<boolean>,
  begin: () => (frame: QuietFrame) => void,
): void {
  const { hasLevels, readMusic } = useStartFm();
  let time = 0;
  let draw = begin();

  const { pause, resume } = useEffectFrames(({ delta }) => {
    time += delta;
    const music = hasLevels.value ? readMusic() : null;
    const hardest = (band: 0 | 2) =>
      Math.max(0, ...(music?.sounds.map(({ hits }) => hits[band]) ?? []));
    draw({
      light: music?.light ?? 0,
      low: hardest(0),
      high: hardest(2),
      delta,
      time,
    });
  });
  watch(
    () => toValue(active),
    (now) => {
      if (!now) return pause();
      time = 0;
      draw = begin();
      resume();
    },
    { immediate: true },
  );
}
