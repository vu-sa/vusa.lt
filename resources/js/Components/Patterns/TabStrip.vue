<template>
  <nav
    ref="band"
    :aria-label="label"
    :class="cn('sticky top-[calc(var(--shell-chrome-height,0px)+0.5rem)] z-30 u-panel flex flex-wrap items-center justify-between gap-x-4 px-1 max-md:-mx-2 sm:px-2 [.a11y-contrast_&]:backdrop-blur-none', props.class)"
    data-slot="tab-strip"
  >
    <div
      ref="tabList"
      role="tablist"
      :aria-label="label"
      class="relative flex min-w-0 max-w-full overflow-x-auto overflow-y-hidden [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
    >
      <Button
        v-for="tab in tabs"
        :id="tab.id"
        :key="tab.value"
        type="button"
        role="tab"
        variant="ghost"
        voice="plain"
        :aria-selected="tab.value === modelValue"
        :aria-controls="tab.panelId"
        :tabindex="tab.value === modelValue ? 0 : -1"
        v-bind:[dataAttribute]="tab.value"
        :class="[
          'rounded-none border-b-2 px-2 text-sm sm:px-4',
          'focus-visible:outline-2 focus-visible:outline-solid focus-visible:-outline-offset-2 focus-visible:outline-ring focus-visible:ring-0',
          tab.value === modelValue ? 'border-brand text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground',
        ]"
        @click="emit('update:modelValue', tab.value)"
        @keydown="onKeydown"
      >
        <component :is="tab.icon" v-if="tab.icon" class="size-4 max-sm:hidden" aria-hidden="true" />
        {{ tab.label }}
        <span v-if="tab.count" class="text-xs font-normal">{{ tab.count }}</span>
      </Button>
    </div>

    <div v-if="$slots.filters" class="min-w-0 py-1.5 max-md:w-full max-md:px-1">
      <slot name="filters" />
    </div>
  </nav>
</template>

<script setup lang="ts" generic="Tab extends string">
import { useElementSize } from '@vueuse/core';
import { nextTick, ref, watch, type Component, type HTMLAttributes } from 'vue';

import { Button } from '@/Components/ui/button';
import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(defineProps<{
  modelValue: Tab;
  tabs: Array<{ value: Tab; label: string; icon?: Component; count?: number | null; id: string; panelId: string }>;
  label: string;
  anchor?: HTMLElement | null;
  dataAttribute?: 'data-tab' | 'data-section';
  class?: HTMLAttributes['class'];
}>(), { dataAttribute: 'data-tab' });

const emit = defineEmits<{ 'update:modelValue': [value: Tab] }>();

const band = ref<HTMLElement | null>(null);
const tabList = ref<HTMLElement | null>(null);
const { height } = useElementSize(band, undefined, { box: 'border-box' });

defineExpose({ height });

function reveal(): void {
  if (!band.value?.offsetHeight) return;

  const anchor = props.anchor;
  const area = anchor?.closest<HTMLElement>('[data-slot="admin-scroll-area"]');
  if (anchor && area) {
    const stickyTop = Number.parseFloat(getComputedStyle(band.value).top) || 0;
    const top = area.scrollTop + anchor.getBoundingClientRect().bottom - area.getBoundingClientRect().top - stickyTop;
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
  if (next === undefined) return;

  event.preventDefault();
  emit('update:modelValue', props.tabs[next]!.value);
  void nextTick(() => tabList.value?.querySelector<HTMLElement>('[aria-selected="true"]')?.focus());
}
</script>
