<template>
  <div class="w-full">
    <!-- Full-screen editor modal -->
    <RCFullscreenEditor
      v-if="isFullscreenOpen"
      v-model:contents="contents"
      :tenant-id
      :initial-block-key
      :history="{ commit, undo, redo, canUndo, canRedo }"
      @close="isFullscreenOpen = false"
      @save="$emit('save')"
    />

    <FillActionButton
      v-if="blocks.length === 0"
      :label="$t('rich-content.add_content')"
      class="w-full"
      @click="openEditor()"
    />
    <div v-else :class="PANEL_CLASS" data-testid="content-overview">
      <div
        class="flex items-center justify-between gap-4 border-b border-border px-3 py-2.5 sm:px-4"
      >
        <span class="text-xs text-muted-foreground">
          {{ $tChoice('rich-content.blocks_count', blocks.length) }}
        </span>
        <Button type="button" variant="outline" size="sm" voice="sentence" @click="openEditor()">
          <Pencil class="size-4" aria-hidden="true" />
          {{ $t('rich-content.edit_content') }}
        </Button>
      </div>
      <ol class="divide-y divide-border/60">
        <li
          v-for="block in blocks"
          :key="block.key"
          :class="['flex items-center gap-3', ROW_PADDING_CLASS]"
          data-testid="content-overview-block"
        >
          <div class="flex min-w-0 flex-1 items-start gap-3">
            <component
              :is="block.icon"
              class="mt-0.5 size-4 shrink-0 text-muted-foreground"
              aria-hidden="true"
            />
            <div class="min-w-0 flex-1">
              <p class="text-sm font-medium text-foreground">
                {{ block.label }}
              </p>
              <p v-if="block.summary" class="truncate text-xs text-muted-foreground">
                {{ block.summary }}
              </p>
              <ul
                v-if="block.headings.length"
                class="mt-1.5 space-y-0.5 border-l border-border pl-3"
              >
                <li
                  v-for="(heading, index) in block.headings"
                  :key="index"
                  class="truncate text-xs text-muted-foreground"
                >
                  {{ heading }}
                </li>
              </ul>
            </div>
          </div>
          <Button
            type="button"
            variant="ghost"
            size="sm"
            voice="sentence"
            class="shrink-0"
            @click="openEditor(block.key)"
          >
            {{ $t('common.edit') }}
            <span class="sr-only">: {{ block.label }} {{ block.summary }}</span>
          </Button>
        </li>
      </ol>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Pencil } from '@lucide/vue';
import { useManualRefHistory } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { FillActionButton } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';

import { deriveBlockSummary } from './Editor/blockSummary';
import RCFullscreenEditor from './Editor/Fullscreen/RCFullscreenEditor.vue';
import { extractAnchorLinks, type AnchorablePart } from './tocAnchors';
import { getContentType, type ContentPart } from './Types';

defineProps<{
  maxContentBlocks?: number;
  /** Tenant the page/news article being edited belongs to — for server-resolved previews. */
  tenantId?: number | null;
}>();

const contents = defineModel<ContentPart[]>('contents');

defineEmits<(e: 'save') => void>();

/**
 * Ensure all content items have unique keys.
 */
const ensureKeys = () => {
  if (!contents.value) return;
  contents.value.forEach((item, index) => {
    if (!item.key && !item.id) {
      item.key = `generated-${Date.now()}-${index}-${Math.random().toString(36).substring(7)}`;
    }
  });
};

// Restoring or discarding a recovery copy replaces the whole list.
watch(contents, ensureKeys, { immediate: true });

const blocks = computed(() =>
  (contents.value ?? []).map((part) => {
    const { icon, label } = getContentType(part.type);
    const summary = deriveBlockSummary(part);
    const headings =
      part.type === 'tiptap'
        ? extractAnchorLinks([part as AnchorablePart]).flatMap(({ title, children }) => [
            title,
            ...children.map((child) => child.title),
          ])
        : [];

    return {
      key: String(part.key ?? part.id ?? ''),
      icon,
      label: $t(label),
      // Text that opens with a heading would otherwise say it twice.
      summary: summary === '—' || summary === headings[0] ? '' : summary,
      headings,
    };
  }),
);

const { commit, undo, redo, canUndo, canRedo } = useManualRefHistory(contents, {
  clone: true,
  capacity: 30,
});

const isFullscreenOpen = ref(false);
const initialBlockKey = ref<string>();

function openEditor(blockKey?: string) {
  initialBlockKey.value = blockKey;
  isFullscreenOpen.value = true;
}
</script>
