<template>
  <div ref="splitRoot" class="@container/split flex min-h-0 flex-1 flex-col">
    <!-- Toolbar (count, pills, filters, sort) — fixed reserved height keeps the
         result list from shifting when a panel supplies a taller toolbar. -->
    <div v-if="$slots.toolbar" class="mb-3 flex min-h-9 shrink-0 flex-col justify-center">
      <slot name="toolbar" />
    </div>

    <!-- Split panes -->
    <div class="flex min-h-0 flex-1 gap-4">
      <!-- List -->
      <div
        ref="listPane"
        :class="[
          'min-h-0 flex-col overflow-hidden u-panel',
          'w-full @3xl/split:w-2/5 @3xl/split:max-w-md',
          singlePaneShowsDetail ? 'hidden @3xl/split:flex' : 'flex',
        ]"
      >
        <SearchResultList
          :hits
          :selected-id="selectedHit?.id"
          :is-loading
          :is-loading-more
          :has-more
          :has-searched
          :error
          :empty-message
          :selectable
          :multiple
          :selected-ids
          :disabled-ids
          @select="onSelect"
          @preview="openDetail"
          @toggle="$emit('toggleSelect', $event)"
          @load-more="$emit('loadMore')"
        />
      </div>

      <!-- Detail -->
      <div
        :class="[
          'min-h-0 min-w-0 flex-1 flex-col overflow-hidden u-panel',
          singlePaneShowsDetail ? 'flex' : 'hidden @3xl/split:flex',
        ]"
      >
        <!-- Where only one pane fits -->
        <div ref="backBar" class="shrink-0 border-b border-border p-2 @3xl/split:hidden">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            voice="sentence"
            data-testid="search-split-back"
            @click="backToList"
          >
            <ChevronLeft aria-hidden="true" />
            {{ $t('Atgal į sąrašą') }}
          </Button>
        </div>
        <div class="min-h-0 flex-1">
          <slot name="detail" :hit="selectedHit">
            <SearchDetailPane :hit="selectedHit" />
          </slot>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, provide, ref, useTemplateRef, watch } from 'vue';

import { previewNewTabKey } from '@/Components/Patterns/previewNavigation';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { useListDetailSelection } from '@/Composables/useListDetailSelection';

import SearchDetailPane from './SearchDetailPane.vue';
import SearchResultList from './SearchResultList.vue';

const props = withDefaults(
  defineProps<{
    hits: NormalizedSearchHit[];
    selectedHit: NormalizedSearchHit | null;
    pickerRoot?: HTMLElement | null;
    isLoading?: boolean;
    isLoadingMore?: boolean;
    hasMore?: boolean;
    hasSearched?: boolean;
    error?: string | null;
    emptyMessage?: string;
    /** Selection mode: rows show a checkbox/radio and Enter toggles instead of navigating. */
    selectable?: boolean;
    multiple?: boolean;
    /** Ids currently in the selection. */
    selectedIds?: Set<string>;
    /** Ids that cannot be toggled. */
    disabledIds?: Set<string>;
  }>(),
  {
    isLoading: false,
    isLoadingMore: false,
    hasMore: false,
    hasSearched: false,
    error: null,
    emptyMessage: '',
    selectable: false,
    multiple: false,
  },
);

const emit = defineEmits<{
  'update:selectedHit': [hit: NormalizedSearchHit | null];
  toggleSelect: [hit: NormalizedSearchHit];
  loadMore: [];
}>();

const singlePaneShowsDetail = ref(false);
const openedId = ref<string | null>(null);
provide(
  previewNewTabKey,
  computed(() => props.selectable),
);

const splitRoot = useTemplateRef<HTMLElement>('splitRoot');
const listPane = useTemplateRef<HTMLElement>('listPane');
const backBar = useTemplateRef<HTMLElement>('backBar');

function onSelect(hit: NormalizedSearchHit): void {
  if (props.selectable) {
    singlePaneShowsDetail.value = false;
    emit('update:selectedHit', hit);
  } else {
    void openDetail(hit);
  }
}

async function openDetail(hit: NormalizedSearchHit): Promise<void> {
  openedId.value = hit.id;
  emit('update:selectedHit', hit);
  singlePaneShowsDetail.value = Boolean(
    backBar.value && getComputedStyle(backBar.value).display !== 'none',
  );
  await nextTick();
  backBar.value?.querySelector('button')?.focus();
}

function rowOf(key: string | null): HTMLElement | undefined {
  return Array.from(listPane.value?.querySelectorAll<HTMLElement>('[data-hit-id]') ?? []).find(
    (row) => row.dataset.hitId === key,
  );
}

async function backToList(): Promise<void> {
  singlePaneShowsDetail.value = false;
  await nextTick();
  const row = rowOf(openedId.value);
  const trigger =
    props.selectable && row?.parentElement?.querySelector<HTMLElement>('[data-preview-hit]');
  (trigger || row || listPane.value?.querySelector<HTMLElement>('[data-hit-id]'))?.focus({
    preventScroll: true,
  });
}

// A new search or a changed selection would otherwise swap the preview while the list stays hidden.
watch([() => props.isLoading, () => props.selectedHit?.id], ([loading, id]) => {
  if (loading || id !== openedId.value) {
    singlePaneShowsDetail.value = false;
  }
});

useListDetailSelection({
  items: () => props.hits,
  itemKey: (hit) => hit.id,
  selectedKey: () => props.selectedHit?.id ?? null,
  select: (key) => emit('update:selectedHit', props.hits.find((hit) => hit.id === key) ?? null),
  root: () => props.pickerRoot ?? splitRoot.value,
  listenOnRoot: true,
  arrowsFromInput: '[data-picker-search] > [data-slot="search-field"] > input[type="search"]',
  rowSelector: '[data-hit-id]',
  onNavigate: async (key) => {
    singlePaneShowsDetail.value = false;
    await nextTick();
    const row = rowOf(key);
    const scroller = row?.closest<HTMLElement>('[data-slot="search-results"]');
    if (!row || !scroller) {
      return;
    }
    row.focus({ preventScroll: true });
    const bounds = row.getBoundingClientRect();
    const viewport = scroller.getBoundingClientRect();
    scroller.scrollTop +=
      Math.min(0, bounds.top - viewport.top) + Math.max(0, bounds.bottom - viewport.bottom);
  },
  onEnter: (hit) => {
    if (props.selectable || !hit.href) {
      return;
    }
    // External links (document URLs) open in a new tab; internal routes stay in the SPA.
    if (/^https?:\/\//.test(hit.href)) {
      window.open(hit.href, '_blank', 'noopener');
    } else {
      router.visit(hit.href);
    }
  },
});
</script>
