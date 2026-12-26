<template>
  <!-- Sits in a line of small caps, so it resets their voice; the negative margin keeps that line's height. -->
  <span class="-my-1.5 inline-flex h-6 min-w-0 items-center text-xs font-normal tracking-normal normal-case text-muted-foreground" data-slot="live-update-mark">
    <span role="status" class="sr-only">{{ announcement }}</span>
    <Transition
      enter-active-class="transition-opacity duration-200 motion-reduce:transition-none"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-500 motion-reduce:transition-none"
      leave-to-class="opacity-0"
    >
      <span v-if="change" class="inline-flex min-w-0 items-center gap-1.5" :title="names || undefined" aria-hidden="true">
        <RefreshCw v-if="!change.actors.length && !change.deleted" class="size-3.5 shrink-0" />
        <span v-else class="flex shrink-0 items-center">
          <UserAvatar
            v-for="(actor, index) in change.actors.slice(0, MAX_AVATARS)"
            :key="actor.id"
            :user="actor"
            size="xxs"
            :class="index > 0 ? '-ml-0.5 [&_[data-slot=avatar]]:ring-2 [&_[data-slot=avatar]]:ring-background' : undefined"
          />
        </span>
        <span v-if="label" class="truncate">{{ label }}</span>
        <span v-if="label" aria-hidden="true">·</span>
        <span v-if="change.deleted" class="inline-flex shrink-0 items-center gap-1 text-foreground" data-testid="live-update-deleted">
          <Trash2 class="size-3 shrink-0" />{{ $t('live.deleted') }}
        </span>
        <span v-else-if="waiting" class="inline-flex shrink-0 items-center gap-1 text-foreground" data-testid="live-update-waiting">
          <Hourglass class="size-3 shrink-0" />{{ $t('live.waiting') }}
        </span>
        <span v-else class="shrink-0">{{ change.actors.length ? when : $t('live.updated') }}</span>
      </span>
    </Transition>
  </span>
</template>

<script setup lang="ts">
import { Hourglass, RefreshCw, Trash2 } from '@lucide/vue';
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

const now = useNow({ scheduler: update => useIntervalFn(update, 30_000) });
const names = computed(() => (props.change?.actors ?? []).map(actor => actor.name).join(', '));
/** One person is named; several are told apart by their photos, with the names on hover. */
const label = computed(() => {
  const actors = props.change?.actors ?? [];
  if (actors.length === 1) return actors[0]?.name;

  return actors.length > MAX_AVATARS ? `+${actors.length - MAX_AVATARS}` : null;
});
// The server's clock can run a little ahead of this one.
const when = computed(() => {
  const at = props.change ? new Date(props.change.at) : now.value;

  return formatNearDate(at > now.value ? now.value : at, { now: now.value, locale: getActiveLanguage() });
});
const announcement = computed(() => {
  if (!props.change) return '';
  if (props.change.deleted) return names.value ? $t('live.deleted_by', { names: names.value }) : $t('live.deleted');
  const what = names.value ? $t('live.updated_by', { names: names.value }) : $t('live.updated');

  return props.waiting ? `${what}. ${$t('live.waiting_hint')}` : what;
});
</script>
