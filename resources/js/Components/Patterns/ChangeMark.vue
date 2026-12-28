<template>
  <span
    v-if="by"
    :class="[
      'inline-flex shrink-0 items-center text-sm font-medium whitespace-nowrap tabular-nums',
      better ? 'text-status-success' : 'text-status-danger',
    ]"
    :title="words"
    data-slot="change-mark"
    :data-direction="by > 0 ? 'up' : 'down'"
    :data-better="better"
  >
    <component :is="by > 0 ? ArrowUp : ArrowDown" class="size-3.5 shrink-0" aria-hidden="true" />
    <span aria-hidden="true">{{ amount }}</span>
    <span class="sr-only">{{ words }}</span>
  </span>
</template>

<script setup lang="ts">
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

/** An arrow and a number beside a figure; the words are for hover and screen readers. No change draws nothing. */
const props = defineProps<{
  by: number | null | undefined;
  /** `points` for a change between two percentages: 65% to 67% is two points, not 2%. */
  unit?: '%' | 'points';
  /** The earlier count, which adds the change as a percentage of it. */
  from?: number;
  /** For figures such as overdue institutions, where a drop is the good news. */
  lowerIsBetter?: boolean;
  /** What it compares with, e.g. „2025–2026“. */
  against?: string;
}>();

/** From fewer than this, one more or less already reads as a dramatic percentage. */
const MIN_BASE = 10;

const better = computed(() => (props.by ?? 0) > 0 !== props.lowerIsBetter);
const amount = computed(() => {
  const size = Math.abs(props.by ?? 0);
  if (props.unit) {
    return props.unit === '%' ? `${size}%` : `${size} ${$t('charts.points')}`;
  }

  return props.from && props.from >= MIN_BASE
    ? `${size} (${Math.round((size / props.from) * 100)}%)`
    : String(size);
});
const words = computed(() =>
  [
    $t((props.by ?? 0) > 0 ? 'charts.more_by' : 'charts.fewer_by', { count: amount.value }),
    props.against,
  ]
    .filter(Boolean)
    .join(' · '),
);
</script>
