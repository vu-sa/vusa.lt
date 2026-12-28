<template>
  <!-- Inside an OverviewPage an empty section moves to the page's status list; elsewhere it
       collapses to one line (visual budget 7). -->
  <section
    v-if="!(empty && statusRegistry)"
    :class="['flex flex-col', SECTION_BODY_GAP_CLASS]"
    data-slot="overview-section"
  >
    <p
      v-if="empty"
      :class="[
        'flex items-center gap-2 text-sm text-muted-foreground',
        variant === 'home' && 'border-b border-border pb-3',
      ]"
    >
      <component
        :is="icon"
        v-if="icon && variant === 'home'"
        class="size-4 shrink-0 text-brand"
        aria-hidden="true"
      />
      <span>
        <span
          :class="variant === 'home' ? 'u-caps text-foreground' : 'font-medium text-foreground'"
          >{{ title }}</span
        >
        <span v-if="emptyText"> — {{ emptyText }}</span>
      </span>
    </p>

    <template v-else>
      <header
        :class="['flex flex-wrap items-center justify-between gap-x-4 gap-y-2', headerRuleClass]"
      >
        <h2
          class="flex items-center gap-2 font-semibold text-foreground"
          :class="headingClasses[variant]"
        >
          <component
            :is="icon"
            v-if="icon && (variant === 'home' || showIcon)"
            class="size-4 shrink-0 text-brand"
            aria-hidden="true"
          />
          {{ title }}
          <span
            v-if="count !== undefined && count !== null"
            class="text-xs font-normal tracking-normal text-muted-foreground"
            :class="
              variant !== 'home' && 'rounded-sm bg-foreground/[0.07] px-2 py-0.5 tabular-nums'
            "
            data-slot="overview-section-count"
          >
            {{ count }}
          </span>
        </h2>
        <SectionHeaderAction
          v-if="href"
          :tone="variant === 'home' ? 'brand' : 'muted'"
          :href
          :label="hrefLabel"
          :trailing-chevron="variant !== 'home'"
        />
        <div
          v-else-if="$slots.actions"
          class="flex max-w-full flex-wrap items-center gap-x-4 gap-y-2 sm:justify-end"
        >
          <slot name="actions" />
        </div>
      </header>
      <slot />
    </template>
  </section>
</template>

<script setup lang="ts">
import { computed, inject, onBeforeUnmount, useId, watchEffect, type Component } from 'vue';

import { OVERVIEW_STATUS_KEY, type OverviewStatusEntry } from './overviewStatus';
import SectionHeaderAction from './SectionHeaderAction.vue';
import { SECTION_BODY_GAP_CLASS } from './sectionSpacing';

const props = withDefaults(
  defineProps<{
    title: string;
    icon?: Component;
    /** `home` is the compact heading of record pages; overview pages use the default. */
    variant?: 'default' | 'home';
    /** Keep the icon in a default heading, which otherwise goes without. It still names the section in the status list. */
    showIcon?: boolean;
    empty?: boolean;
    emptyText?: string;
    /** Offered in the status list in place of `emptyText`, e.g. to fill the section. */
    emptyAction?: OverviewStatusEntry['action'];
    href?: string;
    hrefLabel?: string;
    count?: number | null;
    /** The body supplies its own visual boundary (a panel, ruled list, or tiles), so a `home` heading drops its hairline. */
    contentRuled?: boolean;
  }>(),
  {
    icon: undefined,
    variant: 'default',
    emptyText: undefined,
    emptyAction: undefined,
    href: undefined,
    hrefLabel: undefined,
    count: undefined,
  },
);

const headingClasses = {
  default: 'text-lg tracking-tight',
  home: 'text-sm u-caps',
};

const headerRuleClass = computed(() =>
  props.variant === 'home' && !props.contentRuled ? 'border-b border-border pb-3' : '',
);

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

  statusRegistry.set(statusId, {
    title: props.title,
    emptyText: props.emptyText,
    icon: props.icon,
    action: props.emptyAction,
  });
});

onBeforeUnmount(() => statusRegistry?.remove(statusId));
</script>
