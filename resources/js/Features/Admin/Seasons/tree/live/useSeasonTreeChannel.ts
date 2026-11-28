/**
 * The tree's presence channel: who is looking, ornaments others hang or move (broadcast by the server),
 * and the momentary things that are never stored — someone carrying an ornament, a poke — as whispers.
 *
 * @see routes/channels.php (season-tree.{year})
 */

import { useThrottleFn } from '@vueuse/core';
import { onUnmounted, ref } from 'vue';
import type Echo from 'laravel-echo';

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
  const channelName = `season-tree.${year}`;

  async function connect() {
    if (channel) {
      return;
    }
    try {
      const { initEcho } = await import('@/echo');
      echo = initEcho();
      channel = echo.join(channelName)
        .here((users: TreeMember[]) => {
          members.value = users;
        })
        .joining((user: TreeMember) => {
          members.value = [...members.value.filter(member => member.id !== user.id), user];
        })
        .leaving((user: TreeMember) => {
          members.value = members.value.filter(member => member.id !== user.id);
          handlers.onDrop?.(user.id);
        })
        .listen('.ornament.saved', (ornament: SavedOrnament) => handlers.onSaved?.(ornament))
        .listen('.ornament.hearts', (update: { id: string; hearts: number }) => handlers.onHearts?.(update))
        .listenForWhisper('carry', (carried: CarriedOrnament) => handlers.onCarry?.(carried))
        .listenForWhisper('drop', ({ userId }: { userId: string }) => handlers.onDrop?.(userId))
        .listenForWhisper('poke', (poke: { id: string; direction: number; by?: string; alias?: boolean }) => handlers.onPoke?.(poke));
      isConnected.value = true;
    }
    catch (error) {
      console.error('[Reverb] Failed to join the tree channel:', error);
    }
  }

  function disconnect() {
    if (echo && channel) {
      echo.leave(channelName);
      channel = null;
      isConnected.value = false;
      members.value = [];
    }
  }

  const whisperCarry = useThrottleFn((carried: CarriedOrnament) => channel?.whisper('carry', carried), () => carryInterval(members.value.length), true);
  const whisperDrop = (userId: string) => channel?.whisper('drop', { userId });
  /** `by` puts a face to the poke on the others' screens; `alias` makes that face the turtle. */
  const whisperPoke = (id: string, direction: number, by: string, alias = false) => channel?.whisper('poke', { id, direction, by, ...(alias ? { alias } : {}) });
  const socketId = (): string | null => echo?.socketId() ?? null;

  onUnmounted(disconnect);

  return { members, isConnected, connect, disconnect, whisperCarry, whisperDrop, whisperPoke, socketId };
}
