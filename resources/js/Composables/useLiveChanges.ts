import { useDocumentVisibility } from '@vueuse/core';
import { computed, onScopeDispose, ref, shallowRef, watch } from 'vue';

import { liveUpdatesHeld, onLiveUpdate, type LiveActor } from '@/Plugins/inertiaLive';

export interface LiveChange {
  actors: LiveActor[];
  at: string;
  deleted?: boolean;
  /** What the last refresh did to the rows. */
  tally?: { added: number; changed: number; moved: number; removed: number };
}

export interface LiveRow {
  id: string;
}

/** The fewest rows that had to move: everything outside the longest run that kept its order. */
function movedIds(before: readonly LiveRow[], now: readonly LiveRow[]): Set<string> {
  const was = new Map(before.map((row, index) => [row.id, index]));
  const kept = now.filter((row) => was.has(row.id));
  const runs: string[][] = [];
  kept.forEach((row, index) => {
    const best = runs
      .slice(0, index)
      .filter((_, other) => was.get(kept[other]!.id)! < was.get(row.id)!)
      .reduce<string[]>((longest, run) => (run.length > longest.length ? run : longest), []);
    runs.push([...best, row.id]);
  });
  const still = new Set(
    runs.reduce<string[]>((longest, run) => (run.length > longest.length ? run : longest), []),
  );

  return new Set(kept.filter((row) => !still.has(row.id)).map((row) => row.id));
}

const MARK_MS = 10_000;
/** Matches `--animate-live-wash`. */
const WASH_MS = 2400;

/**
 * Who changed this record while it was open, and which of its rows changed. Feeds
 * `LiveUpdateMark` and the rows' `LIVE_WASH_CLASS`; the reader's own saves mark nothing. Give `rows` in the
 * order they are shown, without a position field, or one move marks every row after it.
 */
export function useLiveChanges(channel: () => string, rows: () => readonly LiveRow[] = () => []) {
  const visibility = useDocumentVisibility();
  const change = shallowRef<LiveChange | null>(null);
  const changedIds = shallowRef<ReadonlySet<string>>(new Set());
  const awaitingRefresh = ref(false);
  let markTimer: ReturnType<typeof setTimeout> | undefined;
  let washTimer: ReturnType<typeof setTimeout> | undefined;

  function clear(): void {
    clearTimeout(markTimer);
    clearTimeout(washTimer);
    change.value = null;
    changedIds.value = new Set();
    awaitingRefresh.value = false;
  }

  /** Nobody has seen the mark while the tab is hidden or the change is still held back. */
  function fadeMark(): void {
    clearTimeout(markTimer);
    markTimer = setTimeout(() => {
      if (liveUpdatesHeld.value || visibility.value === 'hidden') fadeMark();
      else change.value = null;
    }, MARK_MS);
  }

  const stopListening = onLiveUpdate((update) => {
    if (update.channel !== channel()) return;
    if (update.deleted) {
      clear();
      change.value = { actors: update.actor ? [update.actor] : [], at: update.at, deleted: true };
      return;
    }
    const others = (change.value?.actors ?? []).filter((actor) => actor.id !== update.actor?.id);
    change.value = { actors: update.actor ? [update.actor, ...others] : others, at: update.at };
    awaitingRefresh.value = true;
    fadeMark();
  });

  watch(channel, clear);
  watch(rows, (now, before) => {
    // Rows that change while updates are held come from the reader's own save.
    if (!awaitingRefresh.value || liveUpdatesHeld.value) return;
    awaitingRefresh.value = false;
    const known = new Map(before.map((row) => [row.id, JSON.stringify(row)]));
    const changed = now.filter((row) => known.get(row.id) !== JSON.stringify(row));
    const added = changed.filter((row) => !known.has(row.id)).length;
    const kept = new Set(now.map((row) => row.id));
    const moved = movedIds(before, now);
    changedIds.value = new Set([...changed.map((row) => row.id), ...moved]);
    if (change.value) {
      change.value = {
        ...change.value,
        tally: {
          added,
          changed: changed.length - added,
          moved: moved.size,
          removed: before.filter((row) => !kept.has(row.id)).length,
        },
      };
    }
    clearTimeout(washTimer);
    washTimer = setTimeout(() => {
      changedIds.value = new Set();
    }, WASH_MS);
    fadeMark();
  });

  onScopeDispose(() => {
    stopListening();
    clear();
  });

  return {
    change,
    changedIds,
    /** The change is known but held back until the reader is done typing. */
    waiting: computed(
      () => change.value !== null && !change.value.deleted && liveUpdatesHeld.value,
    ),
  };
}
