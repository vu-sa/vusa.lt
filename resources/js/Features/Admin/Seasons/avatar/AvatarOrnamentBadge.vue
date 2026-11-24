<template>
  <span
    v-if="badge"
    class="pointer-events-none absolute -right-1 -bottom-1 flex items-center justify-center rounded-full bg-background ring-1 ring-border"
    :style="{ width: `${disc}px`, height: `${disc}px` }"
    aria-hidden="true"
    data-slot="avatar-ornament-badge"
    :data-kind="badge.kind"
  >
    <svg viewBox="-30 -6 60 62" class="size-full overflow-visible p-px">
      <TreeOrnament
        :anchor="{ x: 0, y: 0 }"
        :thread="1"
        :kind="badge.kind"
        :color="badge.color ?? undefined"
        :second-color="badge.second_color ?? undefined"
        :finish="badge.finish"
        :spin="0.4"
      />
    </svg>
  </span>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue';

import TreeOrnament from '../tree/ornament/TreeOrnament.vue';

import { useOrnamentBadges } from './useOrnamentBadges';

const props = defineProps<{
  userId: string;
  /** The avatar's size in pixels. */
  size: number;
}>();

const badges = useOrnamentBadges(ref(true));
const badge = computed(() => badges.value[props.userId] ?? null);
/** About two fifths of the avatar, never smaller than a legible 14px. */
const disc = computed(() => Math.max(14, Math.round(props.size * 0.42)));
</script>
