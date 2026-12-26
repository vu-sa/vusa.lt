import { useDocumentVisibility } from '@vueuse/core';
import { computed, onScopeDispose, ref, shallowRef, watch } from 'vue';

import { liveUpdatesHeld, onLiveUpdate, type LiveActor } from '@/Plugins/inertiaLive';

export interface LiveChange {
  actors: LiveActor[];
  at: string;
  deleted?: boolean;
}

export interface LiveRow {
  id: string;
}

const MARK_MS = 10_000;
/** Matches `--animate-live-wash`. */
const WASH_MS = 2400;

/**
 * Who changed this record while it was open, and which of its rows changed. Feeds
 * `LiveUpdateMark` and the rows' `LIVE_WASH_CLASS`; the reader's own saves mark nothing.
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
    const others = (change.value?.actors ?? []).filter(actor => actor.id !== update.actor?.id);
    change.value = { actors: update.actor ? [update.actor, ...others] : others, at: update.at };
    awaitingRefresh.value = true;
    fadeMark();
  });

  watch(channel, clear);
  watch(rows, (now, before) => {
    // Rows that change while updates are held come from the reader's own save.
    if (!awaitingRefresh.value || liveUpdatesHeld.value) return;
    awaitingRefresh.value = false;
    const known = new Map(before.map(row => [row.id, JSON.stringify(row)]));
    changedIds.value = new Set(now.filter(row => known.get(row.id) !== JSON.stringify(row)).map(row => row.id));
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
    waiting: computed(() => change.value !== null && !change.value.deleted && liveUpdatesHeld.value),
  };
}
