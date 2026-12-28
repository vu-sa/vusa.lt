<template>
  <div>
    <p v-if="content.type === 'text-box'" class="text-sm text-muted-foreground">
      {{ $t('forms.validation.content.retired_block') }}
    </p>
    <Suspense v-else>
      <div class="flex flex-col gap-5">
        <component :is="editorComponent" v-model="jsonContent" v-model:options="contentOptions" />
        <RCPresentationPicker
          :presentation="false"
          :plain-padding="verticalSpacing"
          default-plain-padding="none"
          :disabled="presentationDisabled"
          @update:plain-padding="setVerticalSpacing"
        />
      </div>
      <template #fallback>
        <div class="space-y-3">
          <div class="flex items-center gap-2 text-sm text-muted-foreground">
            <div
              class="h-3 w-3 animate-spin rounded-full border-2 border-muted-foreground border-r-transparent"
            />
            Loading {{ getContentType(content?.type)?.label || content?.type }} editor...
          </div>
          <div class="rounded-lg border border-border bg-(--inset) p-4">
            <Skeleton class="mb-3 h-24 w-full" />
            <div class="grid grid-cols-3 gap-2">
              <Skeleton class="h-8 w-full" />
              <Skeleton class="h-8 w-full" />
              <Skeleton class="h-8 w-full" />
            </div>
          </div>
        </div>
      </template>
    </Suspense>
  </div>
</template>

<script setup lang="ts">
/**
 * ContentEditorFactory
 *
 * A dynamic component factory that selects and loads the appropriate editor
 * component based on the content type. This centralizes editor logic and
 * improves code organization by dynamically importing only the needed editor.
 */
import { computed, provide, toRef, watch } from 'vue';

import { Skeleton } from '@/Components/ui/skeleton';

import RCPresentationPicker from './Editor/RCPresentationPicker.vue';
import { SECTION_PRESENTATION_DISABLED } from './Editor/sectionPresentation';
import type { VerticalSpacing } from './sectionClasses';
import { getContentType, type ContentPart } from './Types';

// Prevent Vue warning about attribute inheritance
defineOptions({
  inheritAttrs: false,
});

const props = defineProps<{
  /** A wrapping section owns presentation and vertical spacing for this block. */
  presentationDisabled?: boolean;
}>();

/**
 * Content model - using defineModel for proper two-way binding
 * This ensures changes from child editors (HeroForm, CardEditor, etc.)
 * properly propagate up to the parent RichContentEditor
 */
const content = defineModel<ContentPart>('content', { required: true });

provide(SECTION_PRESENTATION_DISABLED, toRef(props, 'presentationDisabled'));

/**
 * Writable computed for json_content - enables proper two-way binding
 * When child editors emit updates, this triggers the content model update.
 * We mutate in place to avoid creating new object references which would
 * cause unnecessary re-renders and unfocus editors.
 */
const jsonContent = computed({
  get: () => content.value?.json_content,
  set: (value) => {
    if (content.value) {
      // Mutate in place to preserve object identity and avoid re-renders
      content.value.json_content = value;
    }
  },
});

// Content saved without options gets its type's defaults, so child editors can bind to them.
watch(
  content,
  (block) => {
    if (block && block.type !== 'text-box' && !block.options) {
      block.options = getContentType(block.type).defaultOptions?.() ?? {};
    }
  },
  { immediate: true, flush: 'sync' },
);

/**
 * Writable computed for options - enables proper two-way binding
 * When child editors emit options updates, this triggers the content model update.
 * We mutate in place to avoid creating new object references.
 */
const contentOptions = computed({
  get: () => content.value?.options,
  set: (value) => {
    if (content.value) {
      // Mutate in place to preserve object identity and avoid re-renders
      content.value.options = value;
    }
  },
});

const verticalSpacing = computed(
  () => contentOptions.value?.verticalSpacing as VerticalSpacing | undefined,
);

function setVerticalSpacing(value: VerticalSpacing): void {
  if (contentOptions.value) {
    contentOptions.value.verticalSpacing = value;
  }
}

// Editor component comes straight from the registry (Types/index.ts) — adding a content
// type no longer means adding a case here too.
const editorComponent = computed(() => getContentType(content.value?.type ?? 'tiptap').editor);
</script>
