<template>
  <section
    :class="['flex min-w-0 flex-col u-panel', props.class]"
    data-slot="statistics-panel"
    :data-collapsed="collapsible && !isOpen ? 'true' : undefined"
  >
    <header
      class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-border px-4 py-3 sm:px-5"
    >
      <div class="flex min-w-0 items-center gap-2">
        <component :is="icon" v-if="icon" class="size-4 shrink-0 text-brand" aria-hidden="true" />
        <component :is="headingTag" class="min-w-0 text-base font-semibold text-foreground">
          {{ title }}
        </component>
        <span
          v-if="badge"
          class="shrink-0 rounded-sm border border-border bg-secondary px-1.5 py-0.5 text-2xs font-medium text-muted-foreground"
          data-slot="statistics-panel-badge"
        >
          {{ badge }}
        </span>
        <InfoHint v-if="$slots.info" :title>
          <slot name="info" />
        </InfoHint>
      </div>

      <div
        v-if="$slots.actions || collapsible"
        class="flex max-w-full flex-wrap items-center gap-2 sm:justify-end"
      >
        <slot name="actions" />
        <Button
          v-if="collapsible"
          variant="ghost"
          size="sm"
          voice="sentence"
          :aria-expanded="isOpen"
          data-slot="statistics-panel-toggle"
          @click="toggleOpen"
        >
          <span>{{
            isOpen ? $t('visak.statistics.collapse_details') : $t('visak.statistics.expand_details')
          }}</span>
          <ChevronDown
            :class="['size-4 transition-transform', isOpen ? 'rotate-180' : '']"
            aria-hidden="true"
          />
        </Button>
      </div>
    </header>

    <div
      v-if="collapsible && !isOpen"
      class="flex flex-wrap items-baseline gap-x-3 gap-y-1 px-4 py-3 sm:px-5"
      data-slot="statistics-panel-collapsed-summary"
    >
      <span
        v-if="headline"
        :class="['text-xl leading-none font-semibold tabular-nums', headlineClass]"
        data-slot="statistics-panel-headline"
      >
        {{ headline }}
      </span>
      <p
        v-if="summary"
        class="min-w-0 flex-1 text-sm text-muted-foreground"
        data-testid="chart-summary"
      >
        {{ summary }}
      </p>
    </div>

    <div
      v-else
      class="flex flex-1 flex-col gap-3 px-4 py-4 sm:px-5"
      data-slot="statistics-panel-body"
    >
      <span
        v-if="headline"
        :class="['text-2xl leading-none font-semibold tabular-nums', headlineClass]"
        data-slot="statistics-panel-headline"
      >
        {{ headline }}
      </span>

      <!-- The sentence repeated what the chart, its legend and totals already print, so only screen readers get it. -->
      <OverviewChart v-if="summary" :summary placement="hidden">
        <slot />
      </OverviewChart>

      <slot v-else />
    </div>

    <footer
      v-if="(!collapsible || isOpen) && ($slots.footer || footnote)"
      class="mt-auto rounded-b-lg border-t border-border bg-(--inset) px-4 py-2.5 text-xs text-muted-foreground sm:px-5"
      data-slot="statistics-panel-footer"
    >
      <slot name="footer">
        <p>{{ footnote }}</p>
      </slot>
    </footer>
  </section>
</template>

<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type Component, type HTMLAttributes } from 'vue';

import OverviewChart from '@/Components/Overview/OverviewChart.vue';
import InfoHint from '@/Components/Patterns/InfoHint.vue';
import { Button } from '@/Components/ui/button';

import { chartTones } from './chartTones';
import type { ChartTone } from './types';

const props = withDefaults(
  defineProps<{
    title: string;
    /** `h2` for a panel that stands outside the page's chapters. */
    headingTag?: 'h2' | 'h3';
    icon?: Component;
    badge?: string;
    headline?: string;
    headlineTone?: ChartTone;
    /** The chart's message in words (O17): for screen readers, and shown only while the panel is collapsed. */
    summary?: string;
    /** Only context without which the figures would be misread, in a few words; explanations go in the `info` slot. */
    footnote?: string;
    collapsible?: boolean;
    startCollapsed?: boolean;
    /** Controlled open state for collapsible panels (e.g. expanding on jump-to-section). */
    open?: boolean | null;
    class?: HTMLAttributes['class'];
  }>(),
  {
    headingTag: 'h3',
    icon: undefined,
    badge: undefined,
    headline: undefined,
    headlineTone: undefined,
    summary: undefined,
    footnote: undefined,
    open: null,
    class: undefined,
  },
);

const emit = defineEmits<{
  'update:open': [open: boolean];
}>();

const internalOpen = ref(!props.startCollapsed);
const isOpen = computed(() => (props.open !== null ? props.open : internalOpen.value));

function toggleOpen(): void {
  const next = !isOpen.value;
  internalOpen.value = next;
  emit('update:open', next);
}

const headlineClass = computed(() =>
  props.headlineTone ? chartTones[props.headlineTone].text : 'text-foreground',
);
</script>
