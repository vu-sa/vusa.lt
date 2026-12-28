<template>
  <!-- Sits in a line of small caps, so it resets their voice; the negative margin keeps that line's height. -->
  <span
    :class="[
      '-my-1.5 inline-flex h-6 min-w-0 items-center text-xs font-normal tracking-normal text-muted-foreground normal-case',
      keepsWidth && 'max-sm:shrink-0',
    ]"
    data-slot="live-update-mark"
  >
    <span role="status" class="sr-only">{{ announcement }}</span>
    <Transition
      enter-active-class="transition-[opacity,translate,scale] duration-300 ease-out motion-reduce:transition-none"
      enter-from-class="-translate-x-2 scale-90 opacity-0"
      leave-active-class="transition-[opacity,scale] duration-500 motion-reduce:transition-none"
      leave-to-class="scale-95 opacity-0"
    >
      <span
        v-if="change"
        :class="[
          'relative -top-0.5 inline-flex h-6 min-w-0 origin-left items-center gap-1.5 rounded-md border px-1.5 transition-colors duration-300',
          tone,
        ]"
        :title="names || undefined"
        :data-state="state"
        aria-hidden="true"
      >
        <!-- A new key replays the ring for every change that lands. -->
        <span
          v-if="state !== 'waiting'"
          :key="pulse"
          class="pointer-events-none absolute -inset-px rounded-md motion-safe:animate-live-ping"
        />
        <RefreshCw v-if="!change.actors.length && !change.deleted" class="size-3.5 shrink-0" />
        <span v-else-if="change.actors.length" class="flex shrink-0 items-center">
          <UserAvatar
            v-for="(actor, index) in change.actors.slice(0, MAX_AVATARS)"
            :key="actor.id"
            :user="actor"
            size="xxs"
            :class="
              index > 0
                ? '-ml-0.5 [&_[data-slot=avatar]]:bg-background [&_[data-slot=avatar]]:ring-2 [&_[data-slot=avatar]]:ring-background'
                : undefined
            "
          />
        </span>
        <span v-if="label" :class="['truncate font-medium', keepsWidth && 'max-sm:hidden']">{{
          label
        }}</span>
        <span v-if="label && keepsWidth" class="max-w-20 shrink-0 truncate font-medium sm:hidden">{{
          label.split(' ')[0]
        }}</span>
        <span
          v-if="change.deleted"
          class="inline-flex shrink-0 items-center gap-1 font-medium"
          data-testid="live-update-deleted"
        >
          <Trash2 class="size-3 shrink-0" />{{ $t('live.deleted') }}
        </span>
        <span
          v-else-if="waiting"
          class="inline-flex shrink-0 items-center gap-1"
          data-testid="live-update-waiting"
        >
          <Hourglass class="size-3 shrink-0" />{{ $t('live.waiting') }}
        </span>
        <template v-else>
          <span
            v-for="part in tally"
            :key="part.key"
            class="inline-flex shrink-0 items-center gap-0.5 font-medium tabular-nums"
            :data-tally="part.key"
          >
            <component :is="part.icon" class="size-3 shrink-0" />{{ part.count }}
          </span>
          <!-- On a phone the name needs the room more. -->
          <span :class="['shrink-0 text-muted-foreground', keepsWidth && 'max-sm:hidden']">{{
            change.actors.length ? when : $t('live.updated')
          }}</span>
        </template>
      </span>
    </Transition>
  </span>
</template>

<script setup lang="ts">
import { ArrowUpDown, Hourglass, Minus, Pencil, Plus, RefreshCw, Trash2 } from '@lucide/vue';
import { useIntervalFn, useNow } from '@vueuse/core';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import type { LiveChange } from '@/Composables/useLiveChanges';
import { formatNearDate } from '@/Utils/dateTime';

/** Who just changed the record the reader has open. Its place is `RecordPage`'s `eyebrow-action` slot. */
const props = defineProps<{
  change: LiveChange | null;
  /** The change arrived but is held back while the reader types or has a dialog open. */
  waiting?: boolean;
}>();

const MAX_AVATARS = 3;

const state = computed(() => {
  if (props.change?.deleted) return 'deleted';

  return props.waiting ? 'waiting' : 'landed';
});
const tone = computed(
  () =>
    ({
      landed: 'border-foreground/30 bg-foreground/[0.07] text-foreground',
      waiting: 'border-dashed border-foreground/50 text-foreground',
      deleted: 'border-status-danger/50 bg-status-danger/10 text-status-danger',
    })[state.value],
);
const tally = computed(() => {
  const { added = 0, changed = 0, moved = 0, removed = 0 } = props.change?.tally ?? {};

  return [
    { key: 'added', icon: Plus, count: added },
    { key: 'changed', icon: Pencil, count: changed },
    { key: 'moved', icon: ArrowUpDown, count: moved },
    { key: 'removed', icon: Minus, count: removed },
  ].filter(({ count }) => count > 0);
});
/** On a phone a counted change is short enough, with only a first name, to stand beside the eyebrow whole. */
const keepsWidth = computed(() => state.value === 'landed' && tally.value.length > 0);
const pulse = computed(() => `${props.change?.at}-${state.value}`);

const now = useNow({ scheduler: (update) => useIntervalFn(update, 30_000) });
const names = computed(() => (props.change?.actors ?? []).map((actor) => actor.name).join(', '));
/** One person is named; several are told apart by their photos, with the names on hover. */
const label = computed(() => {
  const actors = props.change?.actors ?? [];
  if (actors.length === 1) return actors[0]?.name;

  return actors.length > MAX_AVATARS ? `+${actors.length - MAX_AVATARS}` : null;
});
// The server's clock can run a little ahead of this one.
const when = computed(() => {
  const at = props.change ? new Date(props.change.at) : now.value;

  return formatNearDate(at > now.value ? now.value : at, {
    now: now.value,
    locale: getActiveLanguage(),
  });
});
const announcement = computed(() => {
  if (!props.change) return '';
  if (props.change.deleted)
    return names.value ? $t('live.deleted_by', { names: names.value }) : $t('live.deleted');
  const what = names.value ? $t('live.updated_by', { names: names.value }) : $t('live.updated');

  return props.waiting ? `${what}. ${$t('live.waiting_hint')}` : what;
});
</script>
