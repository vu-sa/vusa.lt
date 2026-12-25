<template>
  <div :class="['relative', flush ? '' : 'border-t border-border pt-4']" data-slot="overview-numbers">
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
          <span class="flex items-baseline gap-1.5">
            <span :class="['text-3xl font-semibold tabular-nums leading-none', toneClass(number)]">{{ number.value }}</span>
            <ChangeMark v-if="number.change" :by="number.change.by" :unit="number.change.unit" :against />
          </span>
          <span class="text-sm text-muted-foreground group-hover:text-foreground">
            {{ number.label }}
          </span>
        </component>
      </li>
    </ul>
    <div v-if="$slots.info" class="absolute -top-1 right-0">
      <InfoHint :title="infoTitle ?? ''">
        <slot name="info" />
      </InfoHint>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import ChangeMark from '@/Components/Patterns/ChangeMark.vue';
import InfoHint from '@/Components/Patterns/InfoHint.vue';
import type { StatusRole } from '@/Constants/statuses';

export interface OverviewNumberItem {
  key: string;
  label: string;
  value: number | string;
  /** Drawn as an arrow and a number beside the value. */
  change?: { by: number; unit?: '%' | 'points' };
  /** Every number is a link to the corresponding detail. */
  href: string;
  /** Only lit while the number is non-zero: a healthy zero is not painted. */
  tone?: StatusRole;
}

defineProps<{
  numbers: OverviewNumberItem[];
  twoColumns?: boolean;
  /** Without the rule above, right under tabs that already draw one. */
  flush?: boolean;
  /** What the changes compare with, for hover and screen readers. */
  against?: string;
  /** Names the `info` slot's button. */
  infoTitle?: string;
}>();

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
