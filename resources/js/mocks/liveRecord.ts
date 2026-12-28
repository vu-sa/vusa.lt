import { computed, defineComponent, h, onScopeDispose, provide, ref, type PropType } from 'vue';

import { Button } from '@/Components/ui/button';
import { RECORD_PROPS_PATCH } from '@/Pages/Admin/recordPageStory';
import { createLiveTransport, liveUpdatesHeld, type LiveActor } from '@/Plugins/inertiaLive';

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
  // Its own list, so a save alone does not redraw the page before it has reloaded.
  const loaded = ref<LiveEdit<T>[]>([]);
  let reload: ReturnType<typeof setTimeout> | undefined;

  const transport = createLiveTransport((async () => ({
    initEcho: () => echo,
  })) as unknown as Transport);
  const leave = transport.subscribe({ type: 'private', name: channel }, 'record.updated', () => {
    clearTimeout(reload);
    reload = setTimeout(() => {
      loaded.value = [...saved.value];
    }, RELOAD_MS);
  });

  onScopeDispose(() => {
    clearTimeout(reload);
    leave();
  });

  return {
    /** The edits the server has, and those the page shows. */
    saved,
    loaded,
    save(edit: LiveEdit<T>): void {
      saved.value = [...saved.value, edit];
      deliver({ actor: edit.actor, at: new Date().toISOString(), deleted: edit.deletes ?? false });
    },
    pageProps: (props: T): T =>
      loaded.value.reduce(
        (current, edit) => (edit.apply?.(current as never) as T) ?? current,
        props,
      ),
  };
}

const PLAY_EVERY_MS = 4000;

const LiveRecordStage = defineComponent({
  props: {
    page: { type: Object as PropType<object>, required: true },
    channel: { type: String, required: true },
    edits: { type: Array as PropType<LiveEdit<never>[]>, required: true },
  },
  emits: ['restart'],
  setup(props, { emit }) {
    const record = createLiveRecord<never>(props.channel);
    provide(RECORD_PROPS_PATCH, (pageProps) => record.pageProps(pageProps as never));

    const playing = ref(false);
    let timer: ReturnType<typeof setInterval> | undefined;
    const stop = () => {
      clearInterval(timer);
      playing.value = false;
    };
    onScopeDispose(stop);

    const deleted = computed(() => record.saved.value.some((edit) => edit.deletes));
    const save = (edit: LiveEdit<never>) => {
      record.save(edit);
      if (deleted.value) stop();
    };
    const next = () => {
      const edit = props.edits.find((candidate) => !record.saved.value.includes(candidate));
      if (edit) save(edit);
    };
    const play = () => {
      playing.value = true;
      timer = setInterval(next, PLAY_EVERY_MS);
    };
    const pageState = computed(() => {
      if (deleted.value) return 'record deleted';
      if (liveUpdatesHeld.value) return 'waiting until you finish';

      return record.loaded.value.length < record.saved.value.length ? 'refreshing' : 'up to date';
    });

    return () =>
      h('div', [
        // Pressing a button here is someone else's click, so it leaves your focus where it was.
        h(
          'section',
          {
            'aria-label': 'Other people',
            class: 'border-b border-border bg-card px-4 py-3 text-sm text-foreground',
            onMousedown: (event: MouseEvent) => event.preventDefault(),
          },
          [
            h('div', { class: 'flex flex-wrap items-center gap-2' }, [
              h(
                Button,
                { voice: 'sentence', disabled: playing.value || deleted.value, onClick: play },
                () => 'Play all, one every 4 s',
              ),
              ...props.edits.map((edit) =>
                h(
                  Button,
                  {
                    key: edit.label,
                    variant: 'outline',
                    voice: 'sentence',
                    disabled: deleted.value || record.saved.value.includes(edit),
                    onClick: () => save(edit),
                  },
                  () => edit.label,
                ),
              ),
              h(
                Button,
                { variant: 'ghost', voice: 'sentence', onClick: () => emit('restart') },
                () => 'Start over',
              ),
            ]),
            h(
              'p',
              { class: 'mt-2 tabular-nums', 'data-testid': 'live-state' },
              `Saved by others ${record.saved.value.length} · Your page: ${pageState.value}`,
            ),
          ],
        ),
        h(props.page),
      ]);
  },
});

/** Draws a record page from its own stories, under a bar that plays the other people's edits. */
export const liveRecordStage = <T>(page: object, channel: string, edits: LiveEdit<T>[]) => ({
  setup() {
    const round = ref(0);

    return () =>
      h(LiveRecordStage, {
        key: round.value,
        page,
        channel,
        edits: edits as unknown as LiveEdit<never>[],
        onRestart: () => round.value++,
      });
  },
});
