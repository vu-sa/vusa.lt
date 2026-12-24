<template>
  <div :class="flush ? undefined : 'border-t border-border pt-4'" data-slot="overview-numbers">
    <ul :class="['grid grid-cols-2 gap-x-6 gap-y-4', twoColumns ? 'lg:grid-cols-2' : 'lg:grid-cols-4']">
      <li v-for="number in numbers" :key="number.key">
        <component
          :is="number.href.startsWith('#') ? 'a' : Link"
          :href="number.href"
          :class="[
            'group flex min-h-11 flex-col gap-1 underline-offset-4 hover:underline focus-visible:underline',
            'pointer-coarse:min-h-11',
          ]"
          :data-number="number.key"
        >
          <span :class="['text-3xl font-semibold tabular-nums leading-none', toneClass(number)]">
            {{ number.value }}
          </span>
          <span class="text-sm text-muted-foreground group-hover:text-foreground">
            {{ number.label }}
          </span>
          <span v-if="hasDetails" class="min-h-4 text-xs text-muted-foreground tabular-nums">
            {{ number.detail }}
          </span>
          <span v-if="number.change" class="mt-0.5 inline-flex items-center gap-1 text-sm font-medium text-foreground tabular-nums" data-slot="number-change">
            <component :is="changeIcons[number.change.direction]" class="size-3.5 shrink-0" aria-hidden="true" />
            {{ number.change.text }}
          </span>
        </component>
      </li>
    </ul>
    <p v-if="footnote" class="mt-4 text-xs text-muted-foreground" data-slot="numbers-footnote">
      {{ footnote }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, ArrowUp } from '@lucide/vue';
import { computed } from 'vue';

import type { StatusRole } from '@/Constants/statuses';

export interface OverviewNumberChange {
  direction: 'up' | 'down' | 'flat';
  /** Says the direction in words too, e.g. „8 p. daugiau“. */
  text: string;
}

export interface OverviewNumberItem {
  key: string;
  label: string;
  value: number | string;
  /** The counts behind a rate, e.g. „153 iš 227“. */
  detail?: string;
  /** Against what `footnote` names. */
  change?: OverviewNumberChange;
  /** Every number is a link to the corresponding detail. */
  href: string;
  /** Only lit while the number is non-zero: a healthy zero is not painted. */
  tone?: StatusRole;
}

const props = defineProps<{
  numbers: OverviewNumberItem[];
  twoColumns?: boolean;
  /** Without the rule above, right under tabs that already draw one. */
  flush?: boolean;
  /** Said once under the row, e.g. what the changes compare with. */
  footnote?: string;
}>();

/** Kept for every number once one has it, so the changes line up. */
const hasDetails = computed(() => props.numbers.some(number => number.detail));

const changeIcons = { up: ArrowUp, down: ArrowDown, flat: ArrowRight };

const toneClasses: Record<StatusRole, string> = {
  neutral: 'text-status-neutral',
  info: 'text-status-info',
  progress: 'text-status-progress',
  attention: 'text-status-attention',
  success: 'text-status-success',
  danger: 'text-status-danger',
};

function toneClass(number: OverviewNumberItem): string {
  if (!number.tone || Number(number.value) === 0) {
    return 'text-foreground';
  }

  return toneClasses[number.tone];
}
</script>
