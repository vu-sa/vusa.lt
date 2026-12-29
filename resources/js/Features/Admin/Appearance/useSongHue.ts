import { computed, watch } from 'vue';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { useEffectFrames } from '@/Composables/useEffectFrames';
import { quietPhase } from '@/Composables/useQuietMode';
import { useStartFm } from '@/Composables/useStartFm';

/** Blue, teal, green, violet, plum and amber. No red, which reads as a warning. */
export const SONG_HUES = [247, 205, 165, 290, 330, 65];

/** The same song always gets the same colour, unless the one before it had it. */
export function hueOf(track: string, present?: number): number {
  let sum = 0;
  for (const letter of track) sum = (sum * 31 + letter.codePointAt(0)!) % 1_000_003;
  const index = sum % SONG_HUES.length;
  return SONG_HUES[index] === present
    ? SONG_HUES[(index + 1) % SONG_HUES.length]!
    : SONG_HUES[index]!;
}

/** The station names a song somewhat before or after it is heard. In ms. */
const AROUND = 20_000;

/** Finds the moment for the next song's colour: when its beat is learnt, or once there seems to be none to learn. */
export function createSongTurn() {
  let named: number | null = null;
  let learnt = -Infinity;
  /** Unknown at first: a beat known from the start wasn't learnt just then. */
  let knew: boolean | undefined;

  return {
    name(now: number) {
      named = now;
    },
    /** For every frame; true once for each named song. */
    isDue(nodding: boolean, now: number): boolean {
      if (nodding && knew === false) learnt = now;
      knew = nodding;
      if (named === null || (learnt < named - AROUND && now < named + AROUND)) return false;
      named = null;
      return true;
    },
  };
}

/** Gives quiet mode the colour of the song that plays. `admin/quiet.css` says how slowly it turns. */
export function useSongHue(): void {
  const { track, hasLevels, readMusic } = useStartFm();
  const { isReducedMotion } = useAccessibilityPreferences();
  const turn = createSongTurn();
  let shown: string | undefined;
  let next: string | undefined;
  let hue: number | undefined;

  function show() {
    if (!next || next === shown) return;
    shown = next;
    hue = hueOf(next, hue);
    document.documentElement.style.setProperty('--song-hue', String(hue));
  }

  const { pause, resume } = useEffectFrames(() => {
    if (turn.isDue(readMusic()?.nodding ?? false, performance.now())) show();
  });
  const followsBeat = computed(
    () => quietPhase.value === 'quiet' && hasLevels.value && !isReducedMotion.value,
  );
  watch(
    followsBeat,
    (follows) => {
      if (follows) return resume();
      pause();
      show();
    },
    { immediate: true },
  );
  watch(
    track,
    (song) => {
      // Without a name it stays as it is: the station often just hasn't said it yet.
      if (!song || song === next) return;
      next = song;
      if (followsBeat.value) turn.name(performance.now());
      else show();
    },
    { immediate: true },
  );
}
