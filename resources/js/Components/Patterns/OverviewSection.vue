<template>
  <!-- Inside an OverviewPage an empty section moves to the page's status list; elsewhere it
       collapses to one line (visual budget 7). -->
  <section v-if="!(empty && statusRegistry)" :class="['flex flex-col', SECTION_BODY_GAP_CLASS]" data-slot="overview-section">
    <p v-if="empty" :class="['flex items-center gap-2 text-sm text-muted-foreground', variant === 'home' ? 'border-b border-border pb-3' : 'border-t border-border pt-3']">
      <component :is="icon" v-if="icon && variant !== 'editorial'" class="size-4 shrink-0 text-brand" aria-hidden="true" />
      <span>
        <span :class="variant === 'home' ? 'font-semibold uppercase tracking-[0.06em] text-foreground' : 'font-medium text-foreground'">{{ title }}</span>
        <span v-if="emptyText"> — {{ emptyText }}</span>
      </span>
    </p>

    <template v-else>
      <header :class="['flex flex-wrap items-center justify-between gap-x-4 gap-y-2', headerRuleClass]">
        <h2 class="flex items-center gap-2 font-semibold text-foreground" :class="headingClasses[variant]">
          <component :is="icon" v-if="icon && variant !== 'editorial'" class="size-4 shrink-0 text-brand" aria-hidden="true" />
          {{ title }}
          <span
            v-if="count !== undefined && count !== null"
            class="text-xs font-normal tracking-normal text-muted-foreground"
            :class="variant === 'editorial' && 'rounded-sm bg-foreground/[0.07] px-2 py-0.5 tabular-nums'"
            data-slot="overview-section-count">
            {{ count }}
          </span>
        </h2>
        <SectionHeaderAction v-if="href && variant !== 'default'" :tone="variant === 'editorial' ? 'muted' : 'brand'" :href :label="hrefLabel" />
        <Link
          v-else-if="href"
          :href
          class="text-sm text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
        >
          {{ hrefLabel }}
        </Link>
        <div v-else-if="$slots.actions" class="flex max-w-full flex-wrap items-center gap-x-4 gap-y-2 sm:justify-end">
          <slot name="actions" />
        </div>
      </header>
      <slot />
    </template>
  </section>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, inject, onBeforeUnmount, useId, watchEffect, type Component } from 'vue';

import { OVERVIEW_STATUS_KEY, type OverviewStatusEntry } from './overviewStatus';
import SectionHeaderAction from './SectionHeaderAction.vue';
import { SECTION_BODY_GAP_CLASS } from './sectionSpacing';

const props = withDefaults(defineProps<{
  title: string;
  icon?: Component;
  variant?: 'default' | 'home' | 'editorial';
  empty?: boolean;
  emptyText?: string;
  /** Offered in the status list in place of `emptyText`, e.g. to fill the section. */
  emptyAction?: OverviewStatusEntry['action'];
  href?: string;
  hrefLabel?: string;
  count?: number | null;
  /** The content draws its own rules (a bordered list, tiles), so the heading drops its hairline. */
  contentRuled?: boolean;
}>(), {
  icon: undefined,
  variant: 'default',
  emptyText: undefined,
  emptyAction: undefined,
  href: undefined,
  hrefLabel: undefined,
  count: undefined,
});

const headingClasses = {
  default: 'text-base',
  home: 'text-sm uppercase tracking-[0.06em]',
  editorial: 'text-lg tracking-tight',
};

const headerRuleClass = computed(() => {
  if (props.contentRuled) {
    return '';
  }

  return props.variant === 'home' ? 'border-b border-border pb-3' : 'border-t border-border pt-3';
});

const statusRegistry = inject(OVERVIEW_STATUS_KEY, null);
const statusId = useId();

watchEffect(() => {
  if (!statusRegistry) {
    return;
  }

  if (!props.empty) {
    statusRegistry.remove(statusId);
    return;
  }

  statusRegistry.set(statusId, { title: props.title, emptyText: props.emptyText, icon: props.icon, action: props.emptyAction });
});

onBeforeUnmount(() => statusRegistry?.remove(statusId));
</script>
