<template>
  <!-- A mouse resting on a heart count shows who left them; touch keeps the list in the ornament dialog. -->
  <HoverCard v-if="hearts > 0 && load" :open-delay="250" :close-delay="100" @update:open="onOpen">
    <HoverCardTrigger as-child>
      <slot />
    </HoverCardTrigger>
    <HoverCardContent
      side="top"
      align="end"
      :side-offset="6"
      class="w-auto max-w-64 p-2.5"
      data-slot="heart-givers-card"
    >
      <p class="flex items-center gap-1.5 text-xs font-semibold text-foreground">
        <Heart class="size-3.5 fill-brand text-brand" aria-hidden="true" />
        <span class="tabular-nums">{{ hearts }}</span>
      </p>
      <p
        v-if="givers"
        class="mt-1 text-xs leading-relaxed text-muted-foreground"
        data-slot="heart-givers-names"
      >
        {{ names }}
      </p>
      <span v-else class="mt-1.5 block h-3 w-32 animate-pulse bg-muted" aria-hidden="true" />
    </HoverCardContent>
  </HoverCard>
  <slot v-else />
</template>

<script setup lang="ts">
import { Heart } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { HoverCard, HoverCardContent, HoverCardTrigger } from '@/Components/ui/hover-card';

import type { HeartGiver } from '../live/types';

const props = defineProps<{
  ornamentId: string;
  hearts: number;
  load?: (id: string) => Promise<HeartGiver[]>;
}>();

/** More than this reads as a wall of names; the dialog has the full list. */
const MAX_NAMES = 8;

const givers = ref<HeartGiver[] | null>(null);
const open = ref(false);
let request = 0;

const fetchGivers = async () => {
  if (!props.load) {
    return;
  }
  const current = ++request;
  try {
    const users = await props.load(props.ornamentId);
    if (current === request) {
      givers.value = users;
    }
  } catch {
    // The count is still on the button; the card just stays without names.
  }
};

const onOpen = (value: boolean) => {
  open.value = value;
  if (value) {
    fetchGivers();
  }
};

// Someone hearts it while the card is up: the names follow.
watch(
  () => props.hearts,
  () => {
    if (open.value) {
      fetchGivers();
    }
  },
);

const names = computed(() => {
  const all = (givers.value ?? []).map((giver) => giver.name);
  const rest = all.length - MAX_NAMES;
  const shown = all.slice(0, MAX_NAMES).join(', ');
  return rest > 0
    ? $t('season.tree.hearts_list_more', { names: shown, count: String(rest) })
    : shown;
});
</script>
