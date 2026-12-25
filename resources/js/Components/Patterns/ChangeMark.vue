<template>
  <span v-if="by" class="inline-flex shrink-0 items-center text-sm font-medium tabular-nums" :title="words" data-slot="change-mark" :data-direction="by > 0 ? 'up' : 'down'">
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
  unit?: string;
  /** What it compares with, e.g. „2025–2026“. */
  against?: string;
}>();

const amount = computed(() => `${Math.abs(props.by ?? 0)}${props.unit ?? ''}`);
const words = computed(() => [
  $t((props.by ?? 0) > 0 ? 'charts.more_by' : 'charts.fewer_by', { count: amount.value }),
  props.against,
].filter(Boolean).join(' · '));
</script>
