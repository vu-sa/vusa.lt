/**
 * The tree's presence channel: who is looking, ornaments others hang or move (broadcast by the server),
 * and the momentary things that are never stored — someone carrying an ornament, a poke — as whispers.
 *
 * @see routes/channels.php (season-tree.{year})
 */

import { useThrottleFn } from '@vueuse/core';
import type Echo from 'laravel-echo';
import { onUnmounted, ref } from 'vue';

import type { EmblemTexts } from '../ornament/ornamentText';
import type { CarriedOrnament, TreeOrnamentData } from './types';

export interface TreeMember {
  id: string;
  name: string;
  profile_photo_path: string | null;
  alias?: boolean;
}

type SavedOrnament = TreeOrnamentData & { emblem_locales?: EmblemTexts };

export interface SeasonTreeChannelHandlers {
  onSaved?: (ornament: SavedOrnament) => void;
  onHearts?: (update: { id: string; hearts: number }) => void;
  onCarry?: (carried: CarriedOrnament) => void;
  onDrop?: (userId: string) => void;
  onPoke?: (poke: { id: string; direction: number; by?: string; alias?: boolean }) => void;
}

/**
 * Whispers fan out to everyone, so a crowded tree whispers less often; remote carries are eased on
 * arrival, so even 5 a second still follows a hand smoothly.
 */
export function carryInterval(watchers: number): number {
  if (watchers <= 50) {
    return 50;
  }
  return watchers <= 150 ? 100 : 200;
}

export function useSeasonTreeChannel(year: number, handlers: SeasonTreeChannelHandlers = {}) {
  const members = ref<TreeMember[]>([]);
  const isConnected = ref(false);

  let echo: Echo<'reverb'> | null = null;
  let channel: ReturnType<Echo<'reverb'>['join']> | null = null;
  let connectionRevision = 0;
  let carryRevision = 0;
  const channelName = `season-tree.${year}`;

  async function connect(asTurtle: boolean, retry = true) {
    if (channel) {
      return;
    }
    const revision = ++connectionRevision;
    try {
      const { initEcho } = await import('@/echo');
      if (revision !== connectionRevision) {
        return;
      }
      echo = initEcho();
      channel = echo
        .join(channelName)
        .on(
          'pusher:subscription_succeeded',
          ({
            me,
            members: subscribedMembers,
          }: {
            me: { id: string; info: TreeMember } | null;
            members: Record<string, TreeMember>;
          }) => {
            if (revision !== connectionRevision) {
              return;
            }
            isConnected.value =
              me !== null && me.id === me.info.id && (me.info.alias === true) === asTurtle;
            members.value = Object.values(subscribedMembers);
            if (!isConnected.value && retry) {
              // Pusher can reuse a pending authorization from before the switch.
              queueMicrotask(() => {
                if (revision === connectionRevision) {
                  disconnect();
                  void connect(asTurtle, false);
                }
              });
            }
          },
        )
        .joining((user: TreeMember) => {
          members.value = [...members.value.filter((member) => member.id !== user.id), user];
        })
        .leaving((user: TreeMember) => {
          members.value = members.value.filter((member) => member.id !== user.id);
          handlers.onDrop?.(user.id);
        })
        .listen('.ornament.saved', (ornament: SavedOrnament) => handlers.onSaved?.(ornament))
        .listen('.ornament.hearts', (update: { id: string; hearts: number }) =>
          handlers.onHearts?.(update),
        )
        .listenForWhisper('carry', (carried: CarriedOrnament) => handlers.onCarry?.(carried))
        .listenForWhisper('drop', ({ userId }: { userId: string }) => handlers.onDrop?.(userId))
        .listenForWhisper(
          'poke',
          (poke: { id: string; direction: number; by?: string; alias?: boolean }) =>
            handlers.onPoke?.(poke),
        );
    } catch (error) {
      console.error('[Reverb] Failed to join the tree channel:', error);
    }
  }

  function disconnect() {
    connectionRevision++;
    carryRevision++;
    if (echo && channel) {
      echo.leave(channelName);
      channel = null;
      isConnected.value = false;
      members.value = [];
    }
  }

  const subscribedChannel = () =>
    isConnected.value && channel?.subscription.subscribed ? channel : null;
  const sendCarry = useThrottleFn(
    (carried: CarriedOrnament, revision: number) => {
      if (revision === carryRevision) {
        subscribedChannel()?.whisper('carry', carried);
      }
    },
    () => carryInterval(members.value.length),
    true,
  );
  const whisperCarry = (carried: CarriedOrnament) => sendCarry(carried, carryRevision);
  const whisperDrop = (userId: string) => {
    carryRevision++;
    subscribedChannel()?.whisper('drop', { userId });
  };
  /** `by` puts a face to the poke on the others' screens; `alias` makes that face the turtle. */
  const whisperPoke = (id: string, direction: number, by: string, alias = false) =>
    subscribedChannel()?.whisper('poke', { id, direction, by, ...(alias ? { alias } : {}) });
  const socketId = (): string | null => echo?.socketId() ?? null;

  onUnmounted(disconnect);

  return {
    members,
    isConnected,
    connect,
    disconnect,
    whisperCarry,
    whisperDrop,
    whisperPoke,
    socketId,
  };
}
