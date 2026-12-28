import type { LiveTransport } from '@inertiajs/core';
import { createEchoTransport } from '@inertiajs/core/echo';
import { ref } from 'vue';

import { sendSocketIdFrom } from '@/Composables/apiRequest';

export interface LiveActor {
  id: string;
  name: string;
  profile_photo_path?: string | null;
}

export interface LiveUpdate {
  /** Without Echo's `private-` prefix, e.g. `records.meeting.01abc`. */
  channel: string;
  /** `null` when a job or a command made the change. */
  actor: LiveActor | null;
  at: string;
  /** The record is gone, so there is nothing left to refresh. */
  deleted?: boolean;
}

/** Updates have arrived but wait until the reader stops typing or closes the open dialog. */
export const liveUpdatesHeld = ref(false);

const RECHECK_MS = 400;
/** Popovers share the dialog role, but leave the page usable and can stay open for long. */
const OPEN_OVERLAY =
  ':is([role="dialog"], [role="alertdialog"])[data-state="open"]:not([data-slot="popover-content"])';
/** Unsaved work kept in the page itself, such as a new order of rows. */
const UNSAVED_DRAFT = '[data-dirty]';
const TYPING_TARGET =
  'textarea, input:not([type="checkbox"], [type="radio"], [type="button"], [type="search"]), [contenteditable="true"]';

const listeners = new Set<(update: LiveUpdate) => void>();
const held = new Map<string, () => void>();
let recheck: ReturnType<typeof setTimeout> | null = null;

export function isReaderBusy(): boolean {
  return (
    document.querySelector(`${OPEN_OVERLAY}, ${UNSAVED_DRAFT}`) !== null ||
    document.activeElement?.matches(TYPING_TARGET) === true
  );
}

function releaseWhenFree(): void {
  recheck = setTimeout(() => {
    if (isReaderBusy()) {
      releaseWhenFree();
      return;
    }
    recheck = null;
    const refreshes = [...held.values()];
    held.clear();
    liveUpdatesHeld.value = false;
    refreshes.forEach((refresh) => refresh());
  }, RECHECK_MS);
}

/** A refresh replaces props that open forms read, so it waits for them; repeats under one key collapse. */
function refreshWhenFree(key: string, refresh: () => void): void {
  if (!isReaderBusy()) {
    refresh();
    return;
  }
  held.set(key, refresh);
  liveUpdatesHeld.value = true;
  if (recheck === null) releaseWhenFree();
}

function dropHeld(key: string): void {
  held.delete(key);
  liveUpdatesHeld.value = held.size > 0;
  if (held.size === 0 && recheck !== null) {
    clearTimeout(recheck);
    recheck = null;
  }
}

/** Hears every update as it arrives, before the page refreshes. */
export function onLiveUpdate(listener: (update: LiveUpdate) => void): () => void {
  listeners.add(listener);

  return () => listeners.delete(listener);
}

function announce(
  channel: string,
  { actor = null, at = new Date().toISOString(), deleted = false }: Partial<LiveUpdate>,
): void {
  listeners.forEach((listener) => listener({ channel, actor, at, deleted }));
}

/** Inertia's Echo transport, loading Echo with the first page that has live props. */
export function createLiveTransport(loadEcho = () => import('@/echo')): LiveTransport {
  let echoModule: Awaited<ReturnType<typeof loadEcho>> | null = null;
  let onStatus: ((connected: boolean) => void) | null = null;
  let connectedBefore = false;
  let dropped = false;
  const deletedChannels = new Set<string>();
  const inner = createEchoTransport({
    echo: () => echoModule!.initEcho(),
    echoIsConfigured: () => echoModule !== null,
  });

  const socketId = () => inner.socketId?.() ?? null;
  sendSocketIdFrom(socketId);

  function reportStatus(connected: boolean): void {
    if (!connected) {
      dropped ||= connectedBefore;
      dropHeld('reconnect');
      onStatus?.(false);
      return;
    }
    connectedBefore = true;
    if (!dropped) {
      onStatus?.(true);
      return;
    }
    // Inertia now refreshes every live prop, so a reconnect waits for the reader and skips a deleted record.
    if (deletedChannels.size > 0) return;
    refreshWhenFree('reconnect', () => {
      dropped = false;
      onStatus?.(true);
    });
  }

  return {
    subscribe(channel, event, handler) {
      const key = `${channel.name}:${event}`;
      let unsubscribe: (() => void) | null = null;
      let left = false;

      void loadEcho()
        .then((module) => {
          if (left) return;
          echoModule = module;
          unsubscribe = inner.subscribe(channel, event, (payload) => {
            const update = (payload ?? {}) as Partial<LiveUpdate>;
            announce(channel.name, update);
            // Reloading a deleted record would open its 404 page over the reader's work.
            if (update.deleted) {
              deletedChannels.add(channel.name);
              dropHeld(key);
              dropHeld('reconnect');
              return;
            }
            deletedChannels.delete(channel.name);
            refreshWhenFree(key, () => handler(payload));
          });
          // Echo reports only later changes, and notifications usually connected it on an earlier page.
          if (!connectedBefore && module.initEcho().connector.connectionStatus() === 'connected')
            reportStatus(true);
        })
        .catch((error: unknown) => {
          console.warn(`Live updates are off for "${channel.name}".`, error);
        });

      return () => {
        left = true;
        deletedChannels.delete(channel.name);
        dropHeld(key);
        unsubscribe?.();
      };
    },
    socketId,
    onStatusChange(callback) {
      onStatus = callback;

      return inner.onStatusChange!(reportStatus);
    },
  };
}
