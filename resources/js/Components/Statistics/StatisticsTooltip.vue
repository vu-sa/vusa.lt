<template>
  <Teleport to="body">
    <div
      v-if="visible"
      ref="tooltipEl"
      role="status"
      data-slot="statistics-tooltip"
      :class="[
        'pointer-events-none fixed z-50 w-max max-w-[min(22rem,calc(100vw-1rem))] min-w-44',
        'rounded-lg border border-border bg-popover px-3 py-2 text-xs text-popover-foreground',
      ]"
      :style="{ left: `${clampedX}px`, top: `${clampedY}px` }"
    >
      <p class="font-semibold text-foreground">
        {{ title }}
      </p>
      <p v-if="subtitle" class="mt-0.5 text-muted-foreground tabular-nums">
        {{ subtitle }}
      </p>
      <ul v-if="entries.length > 0" class="mt-1.5 space-y-1 border-t border-border pt-1.5">
        <li
          v-for="entry in entries"
          :key="entry.key"
          class="flex items-center justify-between gap-4"
        >
          <span class="flex min-w-0 items-center gap-1.5 text-muted-foreground">
            <span
              v-if="entry.tone || entry.swatchClass"
              :class="[
                'inline-block size-2.5 shrink-0 border',
                entry.tone ? chartTones[entry.tone].swatch : entry.swatchClass,
              ]"
              aria-hidden="true"
            />
            <span class="truncate">{{ entry.label }}</span>
          </span>
          <span class="shrink-0 font-medium text-foreground tabular-nums">
            {{ entry.value }}
            <span v-if="entry.detail" class="font-normal text-muted-foreground">{{
              entry.detail
            }}</span>
          </span>
        </li>
      </ul>
      <div
        v-if="visibleReps.length > 0"
        class="mt-1.5 space-y-1 border-t border-border pt-1.5"
        data-slot="tooltip-representatives"
      >
        <p class="text-2xs font-medium text-muted-foreground">
          {{ $t('visak.statistics.tooltip.reps') }}
        </p>
        <ul class="space-y-1">
          <li v-for="rep in visibleReps" :key="rep.id" class="flex items-center gap-1.5">
            <UserAvatar :user="rep" size="xxs" />
            <span class="truncate text-foreground">{{ rep.name }}</span>
          </li>
          <li v-if="hiddenRepsCount > 0" class="text-2xs text-muted-foreground tabular-nums">
            +{{ hiddenRepsCount }}
          </li>
        </ul>
      </div>
      <p v-if="note" class="mt-1.5 border-t border-border pt-1.5 text-muted-foreground">
        {{ note }}
      </p>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import { placeTooltip } from '@/Utils/tooltipPosition';

import { chartTones } from './chartTones';
import type { ChartPerson, TooltipEntry } from './types';

const MAX_TOOLTIP_REPS = 5;

const props = withDefaults(
  defineProps<{
    visible: boolean;
    x: number;
    y: number;
    title: string;
    subtitle?: string;
    entries?: TooltipEntry[];
    representatives?: ChartPerson[];
    note?: string;
  }>(),
  {
    subtitle: undefined,
    entries: () => [],
    representatives: () => [],
    note: undefined,
  },
);

const visibleReps = computed(() => props.representatives.slice(0, MAX_TOOLTIP_REPS));
const hiddenRepsCount = computed(() =>
  Math.max(0, props.representatives.length - MAX_TOOLTIP_REPS),
);

const tooltipEl = ref<HTMLDivElement | null>(null);
const clampedX = ref(props.x + 12);
const clampedY = ref(props.y + 12);

function position(): void {
  const box = tooltipEl.value?.getBoundingClientRect();
  const placed = placeTooltip({
    x: props.x,
    y: props.y,
    width: box?.width ?? 0,
    height: box?.height ?? 0,
  });
  clampedX.value = placed.x;
  clampedY.value = placed.y;
}

watch(
  () => [
    props.visible,
    props.x,
    props.y,
    props.title,
    props.entries.length,
    props.representatives.length,
  ],
  async () => {
    if (!props.visible) {
      return;
    }
    position();
    await nextTick();
    position();
  },
  { immediate: true },
);
</script>
