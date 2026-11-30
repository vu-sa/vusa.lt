<template>
  <span
    v-if="badge"
    class="pointer-events-none absolute -right-2 -bottom-1.5 flex items-center justify-center [filter:drop-shadow(0_0_1px_rgb(0_0_0/0.28))] dark:[filter:drop-shadow(0_0_1px_rgb(255_255_255/0.55))]"
    :style="{ width: `${disc}px`, height: `${disc}px` }"
    aria-hidden="true"
    data-slot="avatar-ornament-badge"
    data-seasonal-quiet
    :data-kind="badge.kind"
  >
    <svg viewBox="-30 -6 60 62" class="size-full overflow-visible">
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
/** Just the ornament at the avatar's corner: about half its size, never smaller than a legible 14px. */
const disc = computed(() => Math.max(14, Math.round(props.size * 0.5)));
</script>
