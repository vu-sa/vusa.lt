<template>
  <nav
    ref="band"
    :aria-label="label"
    :class="
      cn(
        'sticky top-[calc(var(--shell-chrome-height,0px)+0.5rem)] z-30 flex flex-wrap items-center justify-between gap-x-4 u-panel px-1 max-md:-mx-2 sm:px-2 [.a11y-contrast_&]:backdrop-blur-none',
        props.class,
      )
    "
    data-slot="tab-strip"
  >
    <div class="relative max-w-full min-w-0">
      <div
        ref="tabList"
        role="tablist"
        :aria-label="label"
        class="relative [scrollbar-width:none] overflow-x-auto overflow-y-hidden [&::-webkit-scrollbar]:hidden"
        @scroll.passive="updateOverflow"
        @wheel="onWheel"
      >
        <div ref="tabTrack" class="relative flex w-max min-w-full" role="presentation">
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
            :[dataAttribute]="tab.value"
            :class="[
              'rounded-none border-b-2 px-2 text-sm sm:px-4',
              'focus-visible:ring-0 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring focus-visible:outline-solid',
              tab.value === modelValue
                ? 'border-brand text-foreground'
                : 'border-transparent text-muted-foreground hover:text-foreground',
            ]"
            @click="emit('update:modelValue', tab.value)"
            @keydown="onKeydown"
          >
            <component
              :is="tab.icon"
              v-if="tab.icon"
              class="size-4 max-sm:hidden"
              aria-hidden="true"
            />
            {{ tab.label }}
            <span v-if="tab.count" class="text-xs font-normal">{{ tab.count }}</span>
          </Button>
        </div>
      </div>
      <div
        v-if="canScrollBack"
        class="pointer-events-none absolute inset-y-0 left-0 flex w-4 items-center bg-linear-to-r from-popover via-popover/90 to-transparent pointer-fine:w-9"
      >
        <Button
          type="button"
          variant="ghost"
          size="icon-xs"
          class="pointer-events-auto hidden pointer-fine:inline-flex"
          tabindex="-1"
          :aria-label="$t('shell.tabs.previous')"
          @mousedown.prevent
          @click="scrollTabs(-1)"
        >
          <ChevronLeft class="size-4" aria-hidden="true" />
        </Button>
      </div>
      <div
        v-if="canScrollForward"
        class="pointer-events-none absolute inset-y-0 right-0 flex w-4 items-center justify-end bg-linear-to-l from-popover via-popover/90 to-transparent pointer-fine:w-9"
      >
        <Button
          type="button"
          variant="ghost"
          size="icon-xs"
          class="pointer-events-auto hidden pointer-fine:inline-flex"
          tabindex="-1"
          :aria-label="$t('shell.tabs.next')"
          @mousedown.prevent
          @click="scrollTabs(1)"
        >
          <ChevronRight class="size-4" aria-hidden="true" />
        </Button>
      </div>
    </div>

    <div v-if="$slots.filters" class="min-w-0 py-1.5 max-md:w-full max-md:px-1">
      <slot name="filters" />
    </div>
  </nav>
</template>

<script setup lang="ts" generic="Tab extends string">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { useElementSize, useMediaQuery, useResizeObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { nextTick, onMounted, ref, watch, type Component, type HTMLAttributes } from 'vue';

import { Button } from '@/Components/ui/button';
import { cn } from '@/Utils/Shadcn/utils';

const props = withDefaults(
  defineProps<{
    modelValue: Tab;
    tabs: Array<{
      value: Tab;
      label: string;
      icon?: Component;
      count?: number | null;
      id: string;
      panelId: string;
    }>;
    label: string;
    anchor?: HTMLElement | null;
    dataAttribute?: 'data-tab' | 'data-section';
    class?: HTMLAttributes['class'];
  }>(),
  { dataAttribute: 'data-tab' },
);

const emit = defineEmits<{ 'update:modelValue': [value: Tab] }>();

const band = ref<HTMLElement | null>(null);
const tabList = ref<HTMLElement | null>(null);
const tabTrack = ref<HTMLElement | null>(null);
const canScrollBack = ref(false);
const canScrollForward = ref(false);
const reducedMotion = useMediaQuery('(prefers-reduced-motion: reduce)');
const { height } = useElementSize(band, undefined, { box: 'border-box' });

defineExpose({ height });

function reveal(): void {
  if (!band.value?.offsetHeight) return;

  const { anchor } = props;
  const area = anchor?.closest<HTMLElement>('[data-slot="admin-scroll-area"]');
  if (anchor && area) {
    const stickyTop = Number.parseFloat(getComputedStyle(band.value).top) || 0;
    const top =
      area.scrollTop +
      anchor.getBoundingClientRect().bottom -
      area.getBoundingClientRect().top -
      stickyTop;
    area.scrollTop = Math.min(area.scrollTop, top);
  }

  revealActiveTab();
}

function revealActiveTab(): void {
  const list = tabList.value;
  const tab = list?.querySelector<HTMLElement>('[aria-selected="true"]');
  if (list && tab) {
    const edge = 36;
    const start = tab.offsetLeft;
    const end = start + tab.offsetWidth;
    const max = list.scrollWidth - list.clientWidth;
    const before = Math.min(edge, start);
    const after = Math.min(edge, list.scrollWidth - end);
    if (start - before < list.scrollLeft) list.scrollLeft = Math.max(0, start - before);
    else if (end + after > list.scrollLeft + list.clientWidth)
      list.scrollLeft = Math.min(max, end + after - list.clientWidth);
  }
  updateOverflow();
}

function updateOverflow(): void {
  const list = tabList.value;
  canScrollBack.value = Boolean(list && list.scrollLeft > 1);
  canScrollForward.value = Boolean(
    list && list.scrollLeft < list.scrollWidth - list.clientWidth - 1,
  );
}

function scrollTabs(direction: number): void {
  const list = tabList.value;
  if (!list) return;
  list.scrollBy({
    left: direction * list.clientWidth * 0.75,
    behavior: reducedMotion.value ? 'auto' : 'smooth',
  });
}

function onWheel(event: WheelEvent): void {
  const list = tabList.value;
  if (!list || event.ctrlKey || event.shiftKey || Math.abs(event.deltaX) >= Math.abs(event.deltaY))
    return;
  const delta =
    event.deltaY * (event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? list.clientWidth : 1);
  const target = Math.min(
    list.scrollWidth - list.clientWidth,
    Math.max(0, list.scrollLeft + delta),
  );
  if (Math.abs(target - list.scrollLeft) < 1) return;
  event.preventDefault();
  list.scrollLeft = target;
}

onMounted(revealActiveTab);
useResizeObserver([tabList, tabTrack], revealActiveTab);

watch(
  () => props.modelValue,
  () => void nextTick(reveal),
);

function onKeydown(event: KeyboardEvent): void {
  const index = props.tabs.findIndex((tab) => tab.value === props.modelValue);
  const last = props.tabs.length - 1;
  const next = {
    ArrowRight: index >= last ? 0 : index + 1,
    ArrowLeft: index <= 0 ? last : index - 1,
    Home: 0,
    End: last,
  }[event.key];
  if (next === undefined) return;

  event.preventDefault();
  emit('update:modelValue', props.tabs[next]!.value);
  void nextTick(() => {
    // The key may land on the tab already open, which a scrolled strip can have out of view.
    revealActiveTab();
    tabList.value
      ?.querySelector<HTMLElement>('[aria-selected="true"]')
      ?.focus({ preventScroll: true });
  });
}
</script>
