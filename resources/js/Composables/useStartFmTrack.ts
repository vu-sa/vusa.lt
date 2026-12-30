import { useDocumentVisibility } from '@vueuse/core';
import { readonly, ref, watch, type Ref } from 'vue';

const STATUS_URL = 'https://eteris.startfm.lt/status-json.xsl';

/** START FM's own page asks as often. Out of sight only the lock screen shows the track. */
export const ASK_EVERY = { visible: 15_000, hidden: 60_000 };
const PATIENCE = 8_000;

interface IcecastSource {
  title?: string;
}

/** "Artist - Title", or whatever else the station has written there; null when it says nothing. */
export function readTrack(status: unknown): string | null {
  const source = (status as { icestats?: { source?: IcecastSource | IcecastSource[] } } | null)
    ?.icestats?.source;
  const titles = [source ?? []]
    .flat()
    .map(({ title }) => (typeof title === 'string' ? title.replace(/^\uFEFF/, '').trim() : ''));
  return titles.find(Boolean) ?? null;
}

export function splitTrack(track: string): { artist: string | null; title: string } {
  const [artist = '', ...rest] = track.split(' - ');
  const title = rest.join(' - ').trim();
  return artist.trim() && title ? { artist: artist.trim(), title } : { artist: null, title: track };
}

export function includesStationName(track: string): boolean {
  return /\bSTART\s+FM\b/i.test(track);
}

/** What START FM is playing, asked for only while `active`. */
export function createStartFmTrack(active: Ref<boolean>): Readonly<Ref<string | null>> {
  const track = ref<string | null>(null);
  const visibility = useDocumentVisibility();

  watch(
    [active, visibility],
    ([isActive, isVisible], _before, onCleanup) => {
      if (!isActive) {
        track.value = null;
        return;
      }
      const stop = new AbortController();
      let timer: ReturnType<typeof setTimeout> | undefined;
      let failures = 0;

      const ask = async () => {
        const request = new AbortController();
        const cancel = () => request.abort();
        const patience = setTimeout(cancel, PATIENCE);
        stop.signal.addEventListener('abort', cancel);
        try {
          // oxlint-disable-next-line no-restricted-globals -- another site's status page, which must not get our headers
          const response = await fetch(STATUS_URL, { signal: request.signal });
          if (!response.ok) throw new Error(String(response.status));
          const next = readTrack(await response.json());
          if (stop.signal.aborted) return;
          failures = 0;
          track.value = next;
        } catch {
          if (stop.signal.aborted) return;
          // One miss is a blip; after two the name may be long out of date.
          if (++failures > 1) track.value = null;
        } finally {
          clearTimeout(patience);
        }
        timer = setTimeout(() => void ask(), ASK_EVERY[isVisible]);
      };
      void ask();
      onCleanup(() => {
        stop.abort();
        clearTimeout(timer);
      });
    },
    { immediate: true },
  );
  return readonly(track);
}
