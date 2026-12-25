<template>
  <!-- The band sticks for as long as this wrapper lasts, so the open tab lives inside it. -->
  <div class="min-w-0" :style="{ '--page-band-height': `${Math.round(height) + GAP}px` }" data-slot="page-tabs">
    <div ref="anchor" aria-hidden="true" />
    <!-- One box in place and stuck alike; stuck, it floats with a gap under the chrome. -->
    <div ref="band" class="sticky top-[calc(var(--shell-chrome-height,0px)+0.5rem)] z-30 u-panel flex flex-wrap items-center justify-between gap-x-4 px-1 max-md:-mx-2 sm:px-2 [.a11y-contrast_&]:backdrop-blur-none">
      <div
        ref="tabList"
        role="tablist"
        :aria-label="label"
        class="flex min-w-0 max-w-full overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
      >
        <button
          v-for="tab in tabs"
          :id="`${id}-tab-${tab.value}`"
          :key="tab.value"
          type="button"
          role="tab"
          :aria-selected="tab.value === modelValue"
          :aria-controls="`${id}-panel`"
          :tabindex="tab.value === modelValue ? 0 : -1"
          :data-tab="tab.value"
          :class="[
            'inline-flex h-11 shrink-0 items-center gap-2 border-b-2 px-2 text-sm font-medium whitespace-nowrap sm:px-4',
            'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
            tab.value === modelValue ? 'border-brand text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground',
          ]"
          @click="emit('update:modelValue', tab.value)"
          @keydown="onKeydown"
        >
          <component :is="tab.icon" v-if="tab.icon" class="size-4 shrink-0 max-sm:hidden" aria-hidden="true" />
          {{ tab.label }}
        </button>
      </div>
      <div v-if="$slots.filters" class="min-w-0 py-1.5 max-md:w-full max-md:px-1">
        <slot name="filters" />
      </div>
    </div>

    <div :id="`${id}-panel`" role="tabpanel" :aria-labelledby="`${id}-tab-${modelValue}`" class="pt-6 lg:pt-8">
      <h2 class="sr-only">
        {{ tabs.find(tab => tab.value === modelValue)?.label }}
      </h2>
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts" generic="Tab extends string">
import { useElementSize } from '@vueuse/core';
import { nextTick, ref, useId, watch, type Component } from 'vue';

/** The gap under the chrome (0.5rem). */
const GAP = 8;

/** Tabs for a page that is not a record, in one bar with what applies to every tab. */
const props = defineProps<{
  modelValue: Tab;
  tabs: Array<{ value: Tab; label: string; icon?: Component }>;
  /** Names the tabs for assistive tech. */
  label: string;
}>();

const emit = defineEmits<{ 'update:modelValue': [value: Tab] }>();

defineSlots<{
  /** Beside the tabs, or under them when they don't fit: what applies to all of them. */
  filters?: () => unknown;
  default: () => unknown;
}>();

const id = useId();
const anchor = ref<HTMLElement | null>(null);
const band = ref<HTMLElement | null>(null);
const tabList = ref<HTMLElement | null>(null);
const { height } = useElementSize(band, undefined, { box: 'border-box' });

/** A stuck band would otherwise leave the reader in the middle of the new tab. */
function reveal(): void {
  const area = anchor.value?.closest<HTMLElement>('[data-slot="admin-scroll-area"]');
  if (anchor.value && area) {
    const chrome = Number.parseFloat(getComputedStyle(area).getPropertyValue('--shell-chrome-height')) || 0;
    const top = area.scrollTop + anchor.value.getBoundingClientRect().top - area.getBoundingClientRect().top - chrome - GAP;
    area.scrollTop = Math.min(area.scrollTop, top);
  }

  const list = tabList.value;
  const tab = list?.querySelector<HTMLElement>('[aria-selected="true"]');
  if (list && tab) {
    list.scrollLeft = Math.min(tab.offsetLeft, Math.max(list.scrollLeft, tab.offsetLeft + tab.offsetWidth - list.clientWidth));
  }
}

watch(() => props.modelValue, () => void nextTick(reveal));

function onKeydown(event: KeyboardEvent): void {
  const index = props.tabs.findIndex(tab => tab.value === props.modelValue);
  const last = props.tabs.length - 1;
  const next = { ArrowRight: index >= last ? 0 : index + 1, ArrowLeft: index <= 0 ? last : index - 1, Home: 0, End: last }[event.key];
  if (next === undefined) {
    return;
  }

  event.preventDefault();
  emit('update:modelValue', props.tabs[next]!.value);
  void nextTick(() => tabList.value?.querySelector<HTMLElement>('[aria-selected="true"]')?.focus());
}
</script>
