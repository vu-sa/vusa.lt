<template>
  <Dialog :open @update:open="$emit('update:open', $event)">
    <DialogContent
      :class="[
        dockedDialogClass,
        'top-auto bottom-0 left-0 flex h-[92dvh] w-full max-w-none translate-none flex-col gap-0 overflow-hidden border-border p-0 sm:max-w-none md:top-1/2 md:bottom-auto md:left-1/2 md:h-[min(82vh,46rem)] md:w-[min(96vw,86rem)] md:-translate-x-1/2 md:-translate-y-1/2',
      ]"
      :show-close-button="false"
    >
      <SheetHandle class="md:hidden" />
      <DialogHeader
        class="flex flex-row items-center gap-3 border-b border-border px-4 py-3 text-left"
      >
        <Button
          v-if="mobilePreviewOpen"
          class="md:hidden"
          variant="ghost"
          size="icon"
          :aria-label="$t('rich-content.back_to_blocks')"
          @click="mobilePreviewOpen = false"
        >
          <ArrowLeft class="size-4" />
        </Button>
        <DialogTitle class="text-base">
          {{ insertLabel ?? $t('rich-content.select_content_block') }}
        </DialogTitle>
        <DialogDescription class="sr-only">
          {{ $t('rich-content.select_content_block') }}
        </DialogDescription>
        <Button
          class="ml-auto"
          variant="ghost"
          size="icon"
          :aria-label="$t('rich-content.close_picker')"
          @click="emit('update:open', false)"
        >
          <X class="size-4" />
        </Button>
      </DialogHeader>

      <div class="flex min-h-0 flex-1 flex-col md:flex-row">
        <!-- Blocks. Arrow keys move focus down the list, focus previews, and Enter adds. -->
        <div
          :class="mobilePreviewOpen ? 'hidden md:flex' : 'flex'"
          class="min-h-0 min-w-0 flex-1 flex-col md:w-88 md:flex-none md:border-r md:border-border"
        >
          <div class="space-y-3 border-b border-border p-3">
            <SearchField
              v-model="searchTerm"
              :placeholder="$t('rich-content.search_content_types')"
              @keydown.down.prevent="focusBlock(1)"
              @keydown.enter.prevent="previewedType && selectType(previewedType)"
            />
            <div
              class="flex flex-wrap gap-1.5"
              role="group"
              :aria-label="$t('rich-content.categories')"
            >
              <button
                v-for="category in categoryList"
                :key="category.value"
                type="button"
                :class="[
                  controlVariants({
                    size: 'sm',
                    voice: 'sentence',
                    active: activeCategory === category.value,
                  }),
                  'gap-1.5 px-2.5',
                ]"
                :aria-pressed="activeCategory === category.value"
                @click="activeCategory = category.value"
              >
                {{ category.label }}
                <span class="font-normal tabular-nums opacity-85">{{ category.count }}</span>
              </button>
            </div>
          </div>
          <div ref="blockList" class="flex-1 space-y-0.5 overflow-y-auto p-2">
            <button
              v-for="type in filteredTypes"
              :key="type.value"
              type="button"
              data-testid="block-picker-item"
              class="flex min-h-11 w-full items-start gap-3 rounded-md px-3 py-2 text-left transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/40"
              :class="
                previewedType === type.value ? 'bg-foreground/[0.07]' : 'hover:bg-foreground/[0.04]'
              "
              :aria-current="previewedType === type.value ? 'true' : undefined"
              @mouseenter="previewedType = type.value"
              @focus="previewedType = type.value"
              @keydown.down.prevent="focusBlock(1)"
              @keydown.up.prevent="focusBlock(-1)"
              @click="selectType(type.value)"
            >
              <component
                :is="type.icon"
                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
              />
              <span class="min-w-0 flex-1">
                <span class="flex items-center gap-1.5">
                  <span class="truncate text-sm font-medium text-foreground">{{
                    $t(type.label)
                  }}</span>
                  <Badge v-if="type.isNew" variant="success">
                    {{ $t('rich-content.new_badge') }}
                  </Badge>
                </span>
                <span v-if="type.description" class="line-clamp-2 text-xs text-muted-foreground">
                  {{ $t(type.description) }}
                </span>
              </span>
            </button>
            <p
              v-if="filteredTypes.length === 0"
              class="p-4 text-center text-sm text-muted-foreground"
            >
              {{ $t('common.nothing_found') }}
            </p>
          </div>
        </div>

        <!-- Live preview -->
        <div
          :class="mobilePreviewOpen ? 'flex' : 'hidden md:flex'"
          class="min-h-0 min-w-0 flex-1 flex-col overflow-hidden"
        >
          <!-- Only for types whose render shape differs by variant (see contentSampleVariants). -->
          <div v-if="previewVariants" class="overflow-x-auto border-b border-border px-3 py-2">
            <SegmentedToggle
              v-model="activeVariant"
              voice="sentence"
              :options="variantOptions"
              :label="$t('rich-content.variant')"
            />
          </div>
          <div class="min-h-0 flex-1 overflow-y-auto u-inset p-3 md:p-4">
            <template v-if="previewedContentType">
              <!-- Inert: a sample's links and buttons lead nowhere. -->
              <ScaledBlockPreview
                v-if="previewElement"
                :key="`${previewElement.type}-${activeVariant}`"
                class="rounded-md border border-border"
                inert
                :element="previewElement"
                :resolved="previewResolved"
                :canvas-width="isMobile ? PHONE_CANVAS_WIDTH : CANVAS_WIDTH"
              />
              <div
                v-else
                class="flex h-full flex-col items-center justify-center gap-2 p-8 text-center"
              >
                <component
                  :is="previewedContentType.icon"
                  class="size-8 text-muted-foreground"
                  aria-hidden="true"
                />
                <p class="text-sm text-muted-foreground">
                  {{ $t('rich-content.no_preview_available') }}
                </p>
              </div>
            </template>
            <div
              v-else
              class="flex h-full items-center justify-center text-sm text-muted-foreground"
            >
              {{ $t('rich-content.hover_to_preview') }}
            </div>
          </div>
          <div
            v-if="previewedContentType"
            class="flex items-center justify-between gap-3 border-t border-border p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]"
          >
            <div class="min-w-0">
              <p class="truncate text-sm font-medium text-foreground">
                {{ $t(previewedContentType.label) }}
              </p>
              <p
                v-if="previewedContentType.description"
                class="truncate text-xs text-muted-foreground"
              >
                {{ $t(previewedContentType.description) }}
              </p>
            </div>
            <Button variant="brand" size="sm" @click="choose(previewedContentType.value)">
              <Plus />
              {{ $t('rich-content.add_this_block') }}
            </Button>
          </div>
        </div>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { ArrowLeft, Plus, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, useTemplateRef, watch } from 'vue';

import SearchField from '@/Components/Shared/SearchField.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { dockedDialogClass, SheetHandle } from '@/Components/ui/sheet';
import { useIsMobile } from '@/Composables/useIsMobile';

import ScaledBlockPreview from './Editor/ScaledBlockPreview.vue';
import { useFormBlockAccess } from './RCForm/formBlockAccess';
import { getAllContentTypes, getContentType, type BlockCategory, type ContentType } from './Types';
import { getContentSample, getContentSampleVariants } from './Types/samples';

/** Narrow enough to stay readable once scaled to the pane; blocks follow it through their container queries. */
const CANVAS_WIDTH = 960;
const PHONE_CANVAS_WIDTH = 390;

const CATEGORY_ORDER: BlockCategory[] = ['text', 'media', 'section', 'embed', 'special'];

const props = defineProps<{
  open: boolean;
  /** Overrides the dialog title, e.g. "Insert after block 2" when inserting mid-list. */
  insertLabel?: string;
}>();

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void;
  (e: 'select', type: string): void;
}>();

const searchTerm = ref('');
const activeCategory = ref<BlockCategory | 'all'>('all');
const previewedType = ref<string | null>(null);
const mobilePreviewOpen = ref(false);
const isMobile = useIsMobile();

const { canPick: canAddForm } = useFormBlockAccess();
const allTypes = computed(() =>
  getAllContentTypes().filter((type) => type.value !== 'form' || canAddForm.value),
);

const categoryList = computed(() => [
  { value: 'all' as const, label: $t('rich-content.category_all'), count: allTypes.value.length },
  ...CATEGORY_ORDER.map((category) => ({
    value: category,
    label: $t(`rich-content.category_${category}`),
    count: allTypes.value.filter((t) => t.category === category).length,
  })),
]);

const filteredTypes = computed(() => {
  let types = allTypes.value;
  if (activeCategory.value !== 'all') {
    types = types.filter((t) => t.category === activeCategory.value);
  }
  const query = searchTerm.value.trim().toLowerCase();
  if (query) {
    types = types.filter(
      (t) =>
        $t(t.label).toLowerCase().includes(query) ||
        (t.description ? $t(t.description).toLowerCase().includes(query) : false),
    );
  }
  return types;
});

const previewedContentType = computed<ContentType | null>(() =>
  previewedType.value ? getContentType(previewedType.value) : null,
);

// Types whose render shape actually differs by variant (currently just `hero`) get
// multiple named previews instead of always showing the default one.
const previewVariants = computed(() =>
  previewedContentType.value ? getContentSampleVariants(previewedContentType.value.value) : null,
);
const activeVariant = ref('');
const variantOptions = computed(() =>
  (previewVariants.value ?? []).map(({ label }) => ({ value: label, label })),
);

const previewSample = computed(() => {
  if (previewVariants.value) {
    return (
      previewVariants.value.find((variant) => variant.label === activeVariant.value)?.sample() ??
      null
    );
  }
  return previewedContentType.value ? getContentSample(previewedContentType.value.value) : null;
});

const previewElement = computed(() => {
  if (!previewedContentType.value || !previewSample.value) return null;
  return {
    type: previewedContentType.value.value,
    json_content: previewSample.value.json_content,
    options: previewSample.value.options ?? previewedContentType.value.defaultOptions?.() ?? {},
  };
});

// Fabricated preview payload for `serverResolved` types (link-list, event-list) — the
// picker never hits the network, so this stands in for what `useContentPartPreview`
// would otherwise fetch.
const previewResolved = computed(() => previewSample.value?.resolved);

// Reset to a clean slate each time the dialog opens, and keep the preview in sync
// with whatever the current filtered list's first result is.
watch(
  () => props.open,
  (isOpen) => {
    if (!isOpen) return;
    searchTerm.value = '';
    activeCategory.value = 'all';
    mobilePreviewOpen.value = false;
    previewedType.value = filteredTypes.value[0]?.value ?? null;
  },
);

watch(filteredTypes, (types) => {
  if (!types.some((t) => t.value === previewedType.value)) {
    previewedType.value = types[0]?.value ?? null;
  }
});

// Each type starts at its own first variant.
watch(previewVariants, (variants) => {
  activeVariant.value = variants?.[0]?.label ?? '';
});

const blockList = useTemplateRef<HTMLElement>('blockList');

function focusBlock(step: 1 | -1) {
  const items = [...(blockList.value?.querySelectorAll<HTMLElement>('button') ?? [])];
  const current = items.indexOf(document.activeElement as HTMLElement);
  // From the search field, down enters the list at its top.
  items[current === -1 ? 0 : Math.min(Math.max(current + step, 0), items.length - 1)]?.focus();
}

function choose(type: string) {
  emit('select', type);
  emit('update:open', false);
}

function selectType(type: string) {
  previewedType.value = type;
  if (isMobile.value) {
    mobilePreviewOpen.value = true;
    return;
  }
  choose(type);
}
</script>
