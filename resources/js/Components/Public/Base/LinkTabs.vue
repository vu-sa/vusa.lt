<template>
  <nav
    ref="strip"
    :aria-label="label"
    data-slot="link-tabs"
    :class="
      cn(
        '-mx-5 [scrollbar-width:none] overflow-x-auto px-5 sm:-mx-6 sm:px-6 lg:mx-0 lg:px-0',
        props.class,
      )
    "
  >
    <ul :class="['flex w-max min-w-full gap-x-6 sm:gap-x-8', rule && 'border-b border-border']">
      <li v-for="tab in tabs" :key="tab.key">
        <SmartLink
          :href="tab.href"
          :preserve-scroll
          :aria-current="tab.key === active ? 'page' : undefined"
          :class="[
            'inline-flex min-h-11 items-center border-b-2 text-sm font-bold whitespace-nowrap transition-colors',
            'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
            tab.key === active
              ? 'border-brand text-foreground'
              : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground',
          ]"
        >
          {{ tab.label }}
        </SmartLink>
      </li>
    </ul>
  </nav>
</template>

<script setup lang="ts">
import { type HTMLAttributes, onMounted, useTemplateRef, watch } from 'vue';

import SmartLink from '@/Components/Public/SmartLink.vue';
import { cn } from '@/Utils/Shadcn/utils';

export interface LinkTab {
  key: string;
  label: string;
  href: string;
}

/** Sibling pages as one ruled row of tabs. On a narrow screen it scrolls sideways, edge to edge. */
const props = withDefaults(
  defineProps<{
    tabs: LinkTab[];
    /** The key of the page being shown. */
    active: string;
    /** What the tabs switch between, for screen readers. */
    label: string;
    preserveScroll?: boolean;
    /** Off inside `PageTitleBand`, whose own hairline runs the full width. */
    rule?: boolean;
    class?: HTMLAttributes['class'];
  }>(),
  {
    rule: true,
    class: undefined,
  },
);

const strip = useTemplateRef<HTMLElement>('strip');

/** Moves only the strip: `scrollIntoView` would scroll the page too. */
function revealActiveTab() {
  const nav = strip.value;
  const tab = nav?.querySelector('[aria-current="page"]');

  if (nav && tab) {
    const tabBox = tab.getBoundingClientRect();
    const navBox = nav.getBoundingClientRect();
    nav.scrollLeft += tabBox.left - navBox.left - (navBox.width - tabBox.width) / 2;
  }
}

onMounted(revealActiveTab);
watch(() => props.active, revealActiveTab, { flush: 'post' });
</script>
