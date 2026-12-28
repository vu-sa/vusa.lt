<template>
  <Teleport :to="toolbarPortalTarget ?? 'body'" :disabled="toolbarPortalTarget === null">
    <!-- Floating/Sticky Smart Toolbar -->
    <div
      v-show="isVisible && !isClosed"
      ref="toolbarRef"
      data-rc-smart-toolbar
      class="pointer-events-auto fixed z-40 flex max-w-[calc(100vw-1rem)] flex-col gap-1 rounded-lg border border-border bg-popover p-0.5 text-foreground shadow-lg transition-[top,left] duration-150 ease-out"
      :style="toolbarStyle"
      @mousedown.prevent
    >
      <TiptapToolbarRow floating>
        <!-- Heading Level Selector -->
        <Select
          :model-value="commands.currentHeadingLevel.value"
          @update:model-value="commands.setHeadingLevel($event as string)"
        >
          <SelectTrigger
            size="sm"
            class="h-8 w-28 text-xs"
            :aria-label="$t('rich-content.text_style')"
          >
            <!-- Reka copies the option's text once, possibly before the translations load. -->
            <SelectValue>{{ headingLevelLabel(commands.currentHeadingLevel.value) }}</SelectValue>
          </SelectTrigger>
          <SelectContent data-rc-smart-toolbar-layer>
            <SelectItem value="paragraph">
              {{ $t('rich-content.heading_paragraph') }}
            </SelectItem>
            <SelectItem value="2">
              {{ $t('rich-content.heading_level_2') }}
            </SelectItem>
            <SelectItem value="3">
              {{ $t('rich-content.heading_level_3') }}
            </SelectItem>
            <SelectItem value="4">
              {{ $t('rich-content.heading_level_4') }}
            </SelectItem>
          </SelectContent>
        </Select>

        <Separator orientation="vertical" class="mx-0.5 h-5" />

        <!-- Marks: Bold, Italic, Underline -->
        <TiptapFormattingButtons :editor />

        <Separator orientation="vertical" class="mx-0.5 h-5" />

        <TiptapLinkButton
          :editor
          button-links
          @submit="(url, text, options) => commands.insertLink(url, text, options)"
          @document:submit="
            (url, text, options) => commands.insertLink(url, text, { ...options, document: true })
          "
        >
          <TiptapToolButton
            toggle
            :active="editor.isActive('link')"
            :label="$t('rich-content.link')"
          >
            <Link class="size-4" />
          </TiptapToolButton>
        </TiptapLinkButton>

        <Separator orientation="vertical" class="mx-0.5 h-5" />

        <!-- Lists: Bullet & Ordered -->
        <TiptapListButtons :editor />
        <Button
          type="button"
          size="icon-sm"
          :variant="editor.isActive('blockquote') ? 'brand' : 'ghost'"
          :title="$t('rich-content.blockquote')"
          @click="editor.chain().focus().toggleBlockquote().run()"
        >
          <Quote class="size-4" />
        </Button>

        <Separator orientation="vertical" class="mx-0.5 h-5" />

        <!-- Image insert — as-child: without it TiptapImageButton renders its own
           button+icon and uses this slotted icon button as its label, so the
           toolbar showed two image icons. -->
        <TiptapImageButton as-child @submit:object="commands.insertImage">
          <Button
            type="button"
            size="icon-sm"
            variant="ghost"
            :title="$t('rich-content.select_image')"
          >
            <ImagePlus class="size-4" />
          </Button>
        </TiptapImageButton>

        <!-- Table insert -->
        <Button
          v-if="!editor.isActive('table')"
          type="button"
          size="icon-sm"
          variant="ghost"
          :title="$t('rich-content.insert_table')"
          @click="commands.insertTable()"
        >
          <Table2 class="size-4" />
        </Button>

        <Separator orientation="vertical" class="mx-0.5 h-5" />

        <TiptapMoreMenu :editor :tools include-inserts />

        <!-- Undo / Redo -->
        <Button
          type="button"
          size="icon-sm"
          variant="ghost"
          :disabled="!editor.can().chain().focus().undo().run()"
          :title="$t('common.undo')"
          @click="editor.chain().focus().undo().run()"
        >
          <Undo2 class="size-3.5" />
        </Button>
        <Button
          type="button"
          size="icon-sm"
          variant="ghost"
          :disabled="!editor.can().chain().focus().redo().run()"
          :title="$t('common.redo')"
          @click="editor.chain().focus().redo().run()"
        >
          <Redo2 class="size-3.5" />
        </Button>

        <template #end>
          <Button
            type="button"
            size="icon-sm"
            variant="ghost"
            class="text-muted-foreground hover:text-foreground"
            :title="$t('rich-content.close_toolbar')"
            @click="isClosed = true"
          >
            <X class="size-3.5" />
          </Button>
        </template>
      </TiptapToolbarRow>

      <TiptapTableTools
        v-if="editor.isActive('table')"
        :editor
        class="overflow-x-auto border-t border-border pt-1"
      />
    </div>

    <!-- Minimized Trigger Pill when closed -->
    <button
      v-show="isVisible && isClosed"
      type="button"
      data-rc-smart-toolbar-trigger
      class="pointer-events-auto fixed z-40 flex items-center gap-1.5 rounded-md border border-border bg-card px-3 py-1 text-xs font-semibold text-foreground shadow-md transition-all hover:border-brand"
      :style="minimizedStyle"
      @click="isClosed = false"
    >
      <Type class="size-3.5 text-brand" />
      <span>{{ $t('rich-content.show_toolbar') }}</span>
    </button>
  </Teleport>
</template>

<script setup lang="ts">
import { Link, Undo2, Redo2, Quote, Table2, ImagePlus, X, Type } from '@lucide/vue';
import type { Editor } from '@tiptap/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

import { Button } from '@/Components/ui/button';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/Components/ui/select';
import { Separator } from '@/Components/ui/separator';

import { shouldShowImageBubbleMenu } from './bubbleMenuVisibility';
import { useTiptapCommands } from './composables/useTiptapCommands';
import { SMART_TIPTAP_TOOLBAR_PORTAL_KEY } from './smartToolbarPortal';
import TiptapFormattingButtons from './TiptapFormattingButtons.vue';
import TiptapImageButton from './TiptapImageButton.vue';
import TiptapLinkButton from './TiptapLinkButton.vue';
import TiptapListButtons from './TiptapListButtons.vue';
import TiptapMoreMenu from './TiptapMoreMenu.vue';
import TiptapTableTools from './TiptapTableTools.vue';
import TiptapToolbarRow from './TiptapToolbarRow.vue';
import TiptapToolButton from './TiptapToolButton.vue';
import { headingLevelLabel } from './toolbarOptions';
import { toolsFor } from './toolbarProfiles';

const props = withDefaults(
  defineProps<{
    editor: Editor;
    containerRef?: HTMLElement | null;
    stickyTopOffset?: number;
  }>(),
  {
    containerRef: null,
    stickyTopOffset: 72,
  },
);

const EDGE_GAP = 8;
const toolbarRef = ref<HTMLElement | null>(null);
const toolbarPortal = inject(SMART_TIPTAP_TOOLBAR_PORTAL_KEY, null);
const toolbarPortalTarget = computed(() => toolbarPortal?.value ?? null);
const isClosed = ref(false);
const isActive = ref(Boolean(props.editor?.isFocused));
const isContainerVisible = ref(true);

// This toolbar and the image menu both sit right above the selected block, and this one would cover the other.
const isImageSelected = ref(false);

const isVisible = computed(
  () => isActive.value && isContainerVisible.value && !isImageSelected.value,
);

const commands = useTiptapCommands(() => props.editor);
// Blockquote sits in the row itself, so the More menu leaves it out.
const tools = { ...toolsFor('full'), blockquote: false };

// Positioning logic: Tracks active paragraph and sticks to top when scrolled past
const positionCoords = ref<{ top: number; left: number }>({ top: 0, left: 0 });

function updateContainerVisibility(): void {
  if (!props.containerRef) {
    isContainerVisible.value = true;
    return;
  }

  const rect = props.containerRef.getBoundingClientRect();
  isContainerVisible.value = rect.bottom > 0 && rect.top < window.innerHeight;
}

function updatePosition(): void {
  if (!props.editor || props.editor.isDestroyed) return;

  updateContainerVisibility();
  isImageSelected.value = shouldShowImageBubbleMenu({ editor: props.editor });

  if (!isActive.value) {
    return;
  }

  const { selection } = props.editor.state;
  const { $from } = selection;

  try {
    const pos = $from.depth >= 1 ? $from.before(1) : $from.pos;
    const dom = props.editor.view.nodeDOM(pos);
    const nodeEl = dom instanceof HTMLElement ? dom : (dom?.parentElement ?? null);

    if (nodeEl) {
      const rect = nodeEl.getBoundingClientRect();

      const toolbarHeight = toolbarRef.value?.offsetHeight || 48;
      // Normal target position: directly above the paragraph
      const targetTop = rect.top - toolbarHeight - 10;
      // Clamped sticky position: stick to top offset if targetTop is above sticky offset
      const clampedTop = Math.max(props.stickyTopOffset, targetTop);

      // Horizontal position: match start of paragraph, bounded by window width
      const maxLeft = window.innerWidth - (toolbarRef.value?.offsetWidth ?? 500) - EDGE_GAP;
      const clampedLeft = Math.min(Math.max(EDGE_GAP, rect.left), Math.max(EDGE_GAP, maxLeft));

      positionCoords.value = {
        top: clampedTop,
        left: clampedLeft,
      };
    }
  } catch {
    // Selection outside bounds
  }
}

const toolbarStyle = computed(() => ({
  top: `${positionCoords.value.top}px`,
  left: `${positionCoords.value.left}px`,
}));

const minimizedStyle = computed(() => ({
  top: `${positionCoords.value.top}px`,
  left: `${positionCoords.value.left}px`,
}));

let animationFrameId: number | null = null;

function onScrollOrResize(): void {
  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId);
  }
  animationFrameId = requestAnimationFrame(() => {
    updatePosition();
    animationFrameId = null;
  });
}

function activateToolbar(): void {
  isActive.value = true;
  updatePosition();
}

function onDocumentPointerDown(event: PointerEvent): void {
  const target = event.target instanceof Element ? event.target : null;
  if (!target) return;

  if (
    props.containerRef?.contains(target) ||
    toolbarRef.value?.contains(target) ||
    target.closest('[data-rc-smart-toolbar-layer]')
  ) {
    return;
  }

  isActive.value = false;
}

onMounted(() => {
  if (props.editor) {
    props.editor.on('selectionUpdate', updatePosition);
    props.editor.on('transaction', updatePosition);
    props.editor.on('focus', activateToolbar);
  }
  window.addEventListener('scroll', onScrollOrResize, { passive: true });
  window.addEventListener('resize', onScrollOrResize, { passive: true });
  document.addEventListener('scroll', onScrollOrResize, { capture: true, passive: true });
  document.addEventListener('pointerdown', onDocumentPointerDown, true);
  updatePosition();
});

onBeforeUnmount(() => {
  if (props.editor && !props.editor.isDestroyed) {
    props.editor.off('selectionUpdate', updatePosition);
    props.editor.off('transaction', updatePosition);
    props.editor.off('focus', activateToolbar);
  }
  window.removeEventListener('scroll', onScrollOrResize);
  window.removeEventListener('resize', onScrollOrResize);
  document.removeEventListener('scroll', onScrollOrResize, { capture: true });
  document.removeEventListener('pointerdown', onDocumentPointerDown, true);
  if (animationFrameId !== null) {
    cancelAnimationFrame(animationFrameId);
  }
});

watch(() => props.editor, updatePosition);

// A hidden toolbar measures zero, so its edges are only right once it shows.
watch(isVisible, () => nextTick(updatePosition));

watch(
  () => props.containerRef,
  () => {
    updatePosition();
  },
);
</script>
