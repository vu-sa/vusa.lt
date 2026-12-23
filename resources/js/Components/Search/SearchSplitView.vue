<template>
  <div class="@container/split flex min-h-0 flex-1 flex-col">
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
          'min-h-0 border border-border bg-card',
          'w-full @3xl/split:w-2/5 @3xl/split:max-w-md',
          singlePaneShowsDetail ? 'hidden @3xl/split:block' : 'block',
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
          @toggle="$emit('toggleSelect', $event)"
          @load-more="$emit('loadMore')"
        />
      </div>

      <!-- Detail -->
      <div
        :class="[
          'min-h-0 min-w-0 flex-1 flex-col border border-border bg-card',
          singlePaneShowsDetail ? 'flex' : 'hidden @3xl/split:flex',
        ]"
      >
        <!-- Where only one pane fits -->
        <div ref="backBar" class="shrink-0 border-b border-border p-2 @3xl/split:hidden">
          <Button type="button" variant="ghost" size="sm" voice="sentence" data-testid="search-split-back" @click="backToList">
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
import { nextTick, ref, useTemplateRef, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ChevronLeft } from '@lucide/vue';

import { Button } from '@/Components/ui/button';
import { useListDetailSelection } from '@/Composables/useListDetailSelection';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';

import SearchResultList from './SearchResultList.vue';
import SearchDetailPane from './SearchDetailPane.vue';

const props = withDefaults(defineProps<{
  hits: NormalizedSearchHit[];
  selectedHit: NormalizedSearchHit | null;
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
}>(), {
  isLoading: false,
  isLoadingMore: false,
  hasMore: false,
  hasSearched: false,
  error: null,
  emptyMessage: '',
  selectable: false,
  multiple: false,
});

const emit = defineEmits<{
  'update:selectedHit': [hit: NormalizedSearchHit | null];
  'toggleSelect': [hit: NormalizedSearchHit];
  'loadMore': [];
}>();

const singlePaneShowsDetail = ref(false);
const openedId = ref<string | null>(null);
const listPane = useTemplateRef<HTMLElement>('listPane');
const backBar = useTemplateRef<HTMLElement>('backBar');

const onSelect = async (hit: NormalizedSearchHit) => {
  openedId.value = hit.id;
  emit('update:selectedHit', hit);
  singlePaneShowsDetail.value = true;
  await nextTick();
  // Side by side the back bar is hidden, so this does nothing and focus stays on the row.
  backBar.value?.querySelector('button')?.focus();
};

const backToList = async () => {
  singlePaneShowsDetail.value = false;
  await nextTick();
  const row = listPane.value?.querySelector<HTMLElement>(`[data-hit-id="${CSS.escape(openedId.value ?? '')}"]`);
  (row ?? listPane.value?.querySelector<HTMLElement>('[data-hit-id]'))?.focus();
};

// A new search or a changed selection would otherwise swap the preview while the list stays hidden.
watch([() => props.isLoading, () => props.selectedHit?.id], ([loading, id]) => {
  if (loading || id !== openedId.value) {
    singlePaneShowsDetail.value = false;
  }
});

useListDetailSelection({
  items: () => props.hits,
  itemKey: hit => hit.id,
  selectedKey: () => props.selectedHit?.id ?? null,
  select: key => emit('update:selectedHit', props.hits.find(hit => hit.id === key) ?? null),
  arrowsFromInput: true,
  onEnter: (hit) => {
    // In selection mode Enter toggles the highlighted hit rather than navigating.
    if (props.selectable) {
      if (!props.disabledIds?.has(hit.id)) {
        emit('toggleSelect', hit);
      }
      return;
    }
    if (!hit.href) {
      return;
    }
    // External links (document URLs) open in a new tab; internal routes stay in the SPA.
    if (/^https?:\/\//.test(hit.href)) {
      window.open(hit.href, '_blank', 'noopener');
    }
    else {
      router.visit(hit.href);
    }
  },
});
</script>
