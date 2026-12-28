<template>
  <div class="min-w-0">
    <ul
      :class="[
        'grid gap-x-6 gap-y-5',
        wide ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-[repeat(auto-fill,minmax(7.5rem,1fr))]',
      ]"
      :aria-label="label"
    >
      <li v-for="group in groups" :key="group.key" class="min-w-0">
        <p class="mb-1.5 flex items-baseline justify-between gap-2 text-xs">
          <span class="truncate font-semibold text-foreground">{{ group.label }}</span>
          <span class="shrink-0 text-muted-foreground tabular-nums">{{ group.figure }}</span>
        </p>
        <span
          class="flex flex-wrap gap-[3px]"
          :aria-hidden="group.marks.some((item) => item.href) ? undefined : true"
        >
          <component
            :is="item.href ? Link : 'span'"
            v-for="(item, index) in group.marks"
            :key="index"
            class="block rounded-sm hover:scale-125"
            :href="item.href"
            :aria-label="
              item.href
                ? [
                    item.title,
                    item.note,
                    ...(item.entries ?? []).map((entry) => `${entry.label}: ${entry.value}`),
                  ]
                    .filter(Boolean)
                    .join(', ')
                : undefined
            "
            v-on="mark(item.title, item.note, item.entries)"
          >
            <svg
              :width="size"
              :height="size"
              viewBox="-7 -7 14 14"
              class="block overflow-visible"
              aria-hidden="true"
            >
              <rect x="-8" y="-8" width="16" height="16" fill="transparent" />
              <StateMark :state="item.state" :square :second="item.second" />
            </svg>
          </component>
        </span>
      </li>
    </ul>
    <StatisticsTooltip v-bind="tooltip" />
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import StatisticsTooltip from '../StatisticsTooltip.vue';
import type { TooltipEntry } from '../types';
import type { MarkState, PlotState } from './plotTones';
import StateMark from './StateMark.vue';
import { useMarkTooltip } from './useMarkTooltip';

/** One mark per vote, seat or institution, so the size of a group shows as well as its mix. */
withDefaults(
  defineProps<{
    groups: Array<{
      key: string;
      label: string;
      figure: string;
      marks: Array<{
        state: MarkState;
        title: string;
        note?: string;
        second?: PlotState;
        href?: string;
        entries?: TooltipEntry[];
      }>;
    }>;
    label: string;
    square?: boolean;
    size?: number;
    wide?: boolean;
  }>(),
  { size: 13 },
);

const { tooltip, mark } = useMarkTooltip();
</script>
