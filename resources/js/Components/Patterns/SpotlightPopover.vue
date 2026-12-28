<template>
  <Popover :open="isOpen && !isDismissed" @update:open="handleOpenChange">
    <PopoverAnchor as-child>
      <div
        ref="anchorRef"
        :class="cn('relative inline-block', props.class)"
        data-slot="spotlight-popover"
        v-bind="$attrs"
        @pointerenter="handlePointerEnter"
        @pointerleave="handlePointerLeave"
      >
        <slot />

        <!-- Inset, not an outline offset, so an overflow-hidden ancestor cannot clip the frame. -->
        <template v-if="showBadge && !isDismissed">
          <span
            class="pointer-events-none absolute inset-0 rounded-md border border-brand bg-brand/4"
            aria-hidden="true"
            data-slot="spotlight-frame"
          />
          <button
            type="button"
            class="absolute top-0 right-0 z-10 flex size-6 items-start justify-end pointer-coarse:size-11"
            :aria-label="$t('tutorials.spotlight_what_is_new')"
            data-slot="spotlight-notch"
            @click.stop.prevent="openNow"
          >
            <span
              :class="[
                'size-2.5 origin-top-right rounded-tr-md bg-brand-fill transition-transform duration-200 ease-out [clip-path:polygon(0_0,100%_0,100%_100%)]',
                isOpen ? 'scale-150' : 'animate-spotlight-breathe motion-reduce:animate-none',
              ]"
            />
          </button>
        </template>
      </div>
    </PopoverAnchor>

    <PopoverContent
      :side
      :align
      :side-offset="8"
      :collision-padding="12"
      :aria-label="title"
      class="w-80 max-w-[calc(100vw-1.5rem)] border-t-2 border-t-brand p-0"
      @open-auto-focus="handleOpenAutoFocus"
      @close-auto-focus.prevent
      @pointerenter="handlePointerEnter"
      @pointerleave="handlePointerLeave"
      @click.stop
    >
      <div class="space-y-1.5 p-4">
        <EyebrowLabel :text="$t('tutorials.spotlight_eyebrow')" />
        <p class="text-base leading-tight font-semibold">
          {{ title }}
        </p>
        <p class="text-sm leading-relaxed text-muted-foreground">
          {{ description }}
        </p>
      </div>
      <div class="flex justify-end border-t border-border px-4 py-2.5">
        <Button
          size="sm"
          variant="outline"
          voice="sentence"
          type="button"
          @click.stop="handleDismiss"
        >
          {{ computedDismissText }}
        </Button>
      </div>
    </PopoverContent>
  </Popover>
</template>

<script lang="ts">
/** One auto-opened panel per page at a time, so several spotlights in view don't pile up. */
let autoOpenOwner: symbol | null = null;
</script>

<script setup lang="ts">
import { useIntersectionObserver, useMediaQuery } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onUnmounted, ref, type HTMLAttributes } from 'vue';

import { EyebrowLabel } from '@/Components/Brand';
import { Button } from '@/Components/ui/button';
import { Popover, PopoverAnchor, PopoverContent } from '@/Components/ui/popover';
import { cn } from '@/Utils/Shadcn/utils';

defineOptions({ inheritAttrs: false });

interface Props {
  title: string;
  description: string;
  /** Preferred side; collision handling flips and shifts it to stay in the viewport. */
  side?: 'top' | 'right' | 'bottom' | 'left';
  align?: 'start' | 'center' | 'end';
  /** Show the brand frame and corner notch around the trigger. */
  showBadge?: boolean;
  isDismissed?: boolean;
  dismissText?: string;
  showDelay?: number;
  hideDelay?: number;
  /** How long the trigger must rest in view on a hover-less device before the panel opens itself. */
  autoOpenDelay?: number;
  class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
  side: 'bottom',
  align: 'start',
  showBadge: true,
  isDismissed: false,
  dismissText: undefined,
  showDelay: 0,
  hideDelay: 400,
  autoOpenDelay: 700,
  class: undefined,
});

const emit = defineEmits<{
  dismiss: [];
}>();

const isOpen = ref(false);
/** Only an explicit notch press moves focus into the panel; hover must not steal it from the page. */
const openedByNotch = ref(false);
let showTimeout: ReturnType<typeof setTimeout> | null = null;
let hideTimeout: ReturnType<typeof setTimeout> | null = null;

const computedDismissText = computed(() => props.dismissText ?? $t('common.got_it'));

const anchorRef = ref<HTMLElement | null>(null);
const instanceId = Symbol('spotlight');
const canHover = useMediaQuery('(hover: hover)');
/** Hover-less devices get the panel once per visit, when the trigger settles in view, instead of on hover. */
const openedAutomatically = ref(false);
let hasAutoOpened = false;
let autoOpenTimeout: ReturnType<typeof setTimeout> | null = null;

function clearAutoOpenTimer() {
  if (autoOpenTimeout) {
    clearTimeout(autoOpenTimeout);
    autoOpenTimeout = null;
  }
}

function releaseAutoOpen() {
  openedAutomatically.value = false;

  if (autoOpenOwner === instanceId) {
    autoOpenOwner = null;
  }
}

function isComfortablyInView(entry: IntersectionObserverEntry): boolean {
  if (!entry.isIntersecting) return false;

  // A trigger taller than the band never reaches the ratio, so filling half of it counts too.
  const bandHeight = entry.rootBounds?.height ?? window.innerHeight;

  return entry.intersectionRatio >= 0.9 || entry.intersectionRect.height >= bandHeight / 2;
}

useIntersectionObserver(
  anchorRef,
  (entries) => {
    // A busy page delivers several scroll steps at once; only the last one is still true.
    const entry = entries.at(-1);

    if (!entry || canHover.value || props.isDismissed) return;

    if (isComfortablyInView(entry)) {
      if (hasAutoOpened || isOpen.value || autoOpenTimeout) return;

      autoOpenTimeout = setTimeout(() => {
        autoOpenTimeout = null;

        if (autoOpenOwner !== null || isOpen.value || props.isDismissed) return;

        autoOpenOwner = instanceId;
        hasAutoOpened = true;
        openedByNotch.value = false;
        openedAutomatically.value = true;
        isOpen.value = true;
      }, props.autoOpenDelay);

      return;
    }

    // Scrolling past is not a dismissal: the panel just steps aside and the notch still reopens it.
    clearAutoOpenTimer();

    if (openedAutomatically.value && !entry.isIntersecting) {
      isOpen.value = false;
      releaseAutoOpen();
    }
  },
  // The band keeps the panel off the sticky header and out of the thumb zone at the bottom.
  { rootMargin: '-15% 0px -25% 0px', threshold: [0, 0.5, 0.9, 1] },
);

function clearTimers() {
  if (showTimeout) {
    clearTimeout(showTimeout);
    showTimeout = null;
  }

  if (hideTimeout) {
    clearTimeout(hideTimeout);
    hideTimeout = null;
  }
}

function handlePointerEnter(event: PointerEvent) {
  // Touch fires pointerenter on tap too; there the notch is the way in, so the trigger keeps its action.
  if (props.isDismissed || event.pointerType !== 'mouse') return;

  clearTimers();

  if (isOpen.value) return;

  if (props.showDelay <= 0) {
    openedByNotch.value = false;
    isOpen.value = true;

    return;
  }

  showTimeout = setTimeout(() => {
    openedByNotch.value = false;
    isOpen.value = true;
  }, props.showDelay);
}

function handlePointerLeave(event: PointerEvent) {
  if (event.pointerType !== 'mouse' || openedByNotch.value) return;

  clearTimers();
  hideTimeout = setTimeout(() => {
    isOpen.value = false;
  }, props.hideDelay);
}

function openNow() {
  clearTimers();
  releaseAutoOpen();
  openedByNotch.value = true;
  isOpen.value = true;
}

function handleOpenChange(open: boolean) {
  clearTimers();
  isOpen.value = open;

  if (!open) {
    releaseAutoOpen();
  }
}

function handleOpenAutoFocus(event: Event) {
  if (!openedByNotch.value) {
    event.preventDefault();
  }
}

function handleDismiss() {
  clearTimers();
  isOpen.value = false;
  releaseAutoOpen();
  emit('dismiss');
}

onUnmounted(() => {
  clearTimers();
  clearAutoOpenTimer();
  releaseAutoOpen();
});
</script>
