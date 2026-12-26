import { onScopeDispose, ref } from 'vue';

import { createLiveTransport, type LiveActor } from '@/Plugins/inertiaLive';

export interface LiveEdit<T> {
  label: string;
  actor: LiveActor;
  /** What the server holds afterwards. */
  apply?: (props: T) => T;
  deletes?: boolean;
}

type Transport = Parameters<typeof createLiveTransport>[0];

const RELOAD_MS = 250;

/**
 * A server with one record on it. Edits are saved there first; the page gets them through the app's own
 * live transport, so waiting while the reader types works as it does in production. Only Echo is faked.
 */
export function createLiveRecord<T>(channel: string) {
  let deliver: (payload: unknown) => void = () => {};
  const echoChannel = {
    listen: (_event: string, handler: typeof deliver) => {
      deliver = handler;
    },
    stopListening: () => {},
    error: () => {},
  };
  const echo = {
    private: () => echoChannel,
    leaveChannel: () => {},
    socketId: () => null,
    connector: { connectionStatus: () => 'connected', onConnectionChange: () => () => {} },
  };

  const saved = ref<LiveEdit<T>[]>([]);
  const loaded = ref(0);
  let reload: ReturnType<typeof setTimeout> | undefined;

  const transport = createLiveTransport((async () => ({ initEcho: () => echo })) as unknown as Transport);
  const leave = transport.subscribe({ type: 'private', name: channel }, 'record.updated', () => {
    clearTimeout(reload);
    reload = setTimeout(() => {
      loaded.value = saved.value.length;
    }, RELOAD_MS);
  });

  onScopeDispose(() => {
    clearTimeout(reload);
    leave();
  });

  return {
    /** How many edits the server has, and how many of them the page shows. */
    saved,
    loaded,
    save(edit: LiveEdit<T>): void {
      saved.value = [...saved.value, edit];
      deliver({ actor: edit.actor, at: new Date().toISOString(), deleted: edit.deletes ?? false });
    },
    pageProps: (props: T): T => saved.value.slice(0, loaded.value).reduce((current, edit) => edit.apply?.(current as never) as T ?? current, props),
  };
}
