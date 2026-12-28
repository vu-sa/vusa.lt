<template>
  <div class="pointer-events-auto absolute top-6 right-3 z-30 opacity-100">
    <Popover :open="hotspots.isPopoverOpen(toolbarId)" @update:open="onOpenChange">
      <PopoverAnchor :reference="toolbarButtonRef ?? reference ?? undefined" />
      <button
        ref="toolbarButtonRef"
        type="button"
        class="flex size-7 items-center justify-center rounded-md border border-border bg-popover text-muted-foreground shadow-sm transition-colors hover:bg-accent"
        data-rc-interactive
        :title="$t('rich-content.block_settings')"
        @click="hotspots.openPopover(toolbarId)"
      >
        <IFluentMoreVertical24Regular class="size-3.5" />
      </button>
      <PopoverContent
        v-if="hotspots.isPopoverOpen(toolbarId)"
        align="end"
        class="w-[min(30rem,calc(100vw-2rem))]"
        @close-auto-focus.prevent
      >
        <div class="flex flex-col gap-3">
          <div class="flex items-center justify-between gap-1 border-b border-border pb-2">
            <div class="flex items-center gap-0.5">
              <button
                type="button"
                class="flex size-7 items-center justify-center rounded-sm text-muted-foreground transition-colors hover:bg-accent disabled:opacity-30"
                :disabled="!canMoveUp"
                :title="$t('common.move_up')"
                @click="$emit('move-up')"
              >
                <IFluentArrowUp24Regular class="size-3.5" />
              </button>
              <button
                type="button"
                class="flex size-7 items-center justify-center rounded-sm text-muted-foreground transition-colors hover:bg-accent disabled:opacity-30"
                :disabled="!canMoveDown"
                :title="$t('common.move_down')"
                @click="$emit('move-down')"
              >
                <IFluentArrowDown24Regular class="size-3.5" />
              </button>
            </div>
            <div class="flex items-center gap-0.5">
              <button
                type="button"
                class="flex size-7 items-center justify-center rounded-sm text-muted-foreground transition-colors hover:bg-accent"
                :title="$t('rich-content.side_by_side')"
                @click="$emit('open-form')"
              >
                <IFluentLayoutColumnTwoSplitLeft24Regular class="size-3.5" />
              </button>
              <button
                type="button"
                class="flex size-7 items-center justify-center rounded-sm text-muted-foreground transition-colors hover:bg-status-danger-surface hover:text-status-danger disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-muted-foreground"
                :disabled="!canDelete"
                :title="$t('rich-content.delete_block')"
                @click="$emit('delete')"
              >
                <IFluentDismiss24Regular class="size-3.5" />
              </button>
            </div>
          </div>

          <slot />

          <RCPresentationPicker
            v-if="shouldShowVerticalSpacing"
            :presentation="false"
            :plain-padding="verticalSpacing"
            default-plain-padding="none"
            @update:plain-padding="setVerticalSpacing"
          />
        </div>
      </PopoverContent>
    </Popover>

    <!-- Outside the popover: closing the settings must not unmount the dialog opened from them. -->
    <slot name="dialogs" />
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
/**
 * Generic whole-block chrome for the full-screen editor: move/delete/"open full form",
 * plus a default slot for type-specific controls (width/presentation/variant — not
 * hardcoded here, not every type wants all three). Every block type gets this in
 * full-screen mode; only a migrated type (Hero) *additionally* gets field-level hotspots.
 *
 * Anchored to its visible trigger. `reference` is retained as a fallback while Vue mounts
 * the button, so a popover never loses its anchor during the first render.
 */
import { computed, ref, watch } from 'vue';
import IFluentArrowDown24Regular from '~icons/fluent/arrow-down24-regular';
import IFluentArrowUp24Regular from '~icons/fluent/arrow-up24-regular';
import IFluentDismiss24Regular from '~icons/fluent/dismiss24-regular';
import IFluentLayoutColumnTwoSplitLeft24Regular from '~icons/fluent/layout-column-two-split-left24-regular';
import IFluentMoreVertical24Regular from '~icons/fluent/more-vertical24-regular';

import { Popover, PopoverAnchor, PopoverContent } from '@/Components/ui/popover';

import { resolveBandRole } from '../../bandLayout';
import type { VerticalSpacing } from '../../sectionClasses';
import type { ContentPart } from '../../Types';
import RCPresentationPicker from '../RCPresentationPicker.vue';
import { injectActiveHotspot } from './useActiveHotspot';

const props = withDefaults(
  defineProps<{
    content: ContentPart;
    blockKey: string;
    /** The block's rendered root element — anchors the popover to the block's own
     *  bounding box rather than to this (invisible-until-hover) trigger button. */
    reference?: Element | null;
    canMoveUp: boolean;
    canMoveDown: boolean;
    canDelete: boolean;
    showVerticalSpacing?: boolean | null;
    /** A dialog from the `dialogs` slot is open; the settings close under it. */
    dialogOpen?: boolean;
  }>(),
  {
    reference: null,
    showVerticalSpacing: null,
  },
);

const emit = defineEmits<{
  (e: 'update:content', value: ContentPart): void;
  (e: 'move-up'): void;
  (e: 'move-down'): void;
  (e: 'delete'): void;
  (e: 'open-form'): void;
}>();

const hotspots = injectActiveHotspot();
const toolbarId = computed(() => `${props.blockKey}:toolbar`);
const toolbarButtonRef = ref<HTMLElement | null>(null);
const verticalSpacing = computed(
  () => props.content.options?.verticalSpacing as VerticalSpacing | undefined,
);

const shouldShowVerticalSpacing = computed(() => {
  if (typeof props.showVerticalSpacing === 'boolean') {
    return props.showVerticalSpacing;
  }
  return resolveBandRole(props.content.type, props.content.options) !== 'band';
});

watch(
  () => props.dialogOpen,
  (open) => {
    if (!open) return;
    // The button that opened it goes away with the settings, so the dialog returns focus here.
    toolbarButtonRef.value?.focus();
    hotspots.close(toolbarId.value);
  },
);

function onOpenChange(open: boolean): void {
  if (open) hotspots.openPopover(toolbarId.value);
  else hotspots.close(toolbarId.value);
}

function setVerticalSpacing(value: VerticalSpacing): void {
  emit('update:content', {
    ...props.content,
    options: { ...(props.content.options ?? {}), verticalSpacing: value },
  });
}
</script>
