<template>
  <div class="min-w-0" role="img" :aria-label="summary">
    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] gap-x-3 sm:gap-x-5">
      <p class="pb-2 text-right text-xs text-muted-foreground">
        {{ from }}
      </p>
      <span />
      <p class="pb-2 text-xs text-muted-foreground">
        {{ to }}
      </p>
      <template v-for="row in rows" :key="row.state">
        <div class="flex min-h-14 items-center justify-end gap-3 border-t border-border py-2">
          <span class="flex max-w-80 flex-wrap justify-end gap-[3px]"
            ><svg
              v-for="n in row.before"
              :key="n"
              :width="size"
              :height="size"
              viewBox="-7 -7 14 14"
              class="opacity-45"
            >
              <StateMark :state="row.state" square /></svg
          ></span>
          <span class="w-7 text-right text-sm text-muted-foreground tabular-nums">{{
            row.before
          }}</span>
        </div>
        <div
          class="flex min-h-14 w-24 flex-col items-center justify-center border-t border-border py-2 text-center sm:w-32"
        >
          <span class="text-sm font-semibold">{{ row.label }}</span>
          <span class="text-xs text-muted-foreground">{{ change(row) }}</span>
        </div>
        <div class="flex min-h-14 items-center gap-3 border-t border-border py-2">
          <span class="w-7 text-sm font-semibold tabular-nums">{{ row.now }}</span>
          <span class="flex max-w-80 flex-wrap gap-[3px]"
            ><svg v-for="n in row.now" :key="n" :width="size" :height="size" viewBox="-7 -7 14 14">
              <StateMark :state="row.state" square /></svg
          ></span>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { MarkState } from './plotTones';
import StateMark from './StateMark.vue';

interface Row {
  state: 'good' | 'mid' | 'bad' | 'open';
  label: string;
  before: number;
  now: number;
}

/** Then on the left, now on the right, one state per line: each pair is compared across the middle. */
const props = defineProps<{ rows: Row[]; from: string; to: string }>();

const size = computed(() =>
  Math.max(...props.rows.flatMap((row) => [row.before, row.now])) > 40 ? 9 : 18,
);
const change = (row: Row) =>
  row.now === row.before
    ? $t('charts.unchanged')
    : `${row.now > row.before ? '+' : '−'}${Math.abs(row.now - row.before)}`;
const summary = computed(() =>
  props.rows.map((row) => `${row.label}: ${row.before}, ${props.to} ${row.now}`).join('; '),
);
</script>
