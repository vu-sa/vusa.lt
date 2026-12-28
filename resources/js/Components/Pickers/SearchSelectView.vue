<template>
  <div ref="pickerRoot" class="flex min-h-0 flex-1 flex-col gap-3">
    <section class="flex shrink-0 flex-col gap-2" :aria-label="$t('Paieška ir filtrai')">
      <CollectionControlRow
        data-picker-search
        :query="source.query.value"
        :placeholder="searchPlaceholder"
        :has-filters="source.facets.value.length > 0"
        :filters-open
        :active-filter-count="source.activeFilterCount.value"
        :shortcut-target="false"
        :loading="source.isLoading.value"
        @search="(query, immediate) => source.search(query, immediate)"
        @toggle-filters="toggleFilters"
      />

      <slot name="quick-filters" />

      <CollectionFilterBar
        :facets="source.facets.value"
        :open="filtersOpen"
        :sheet-open="false"
        is-at-least-md
        inline
        :active-count="source.activeFilterCount.value"
        @toggle="source.toggleFilter"
        @set-facet="source.setFilter"
        @clear="source.clearFilters()"
      />

      <CollectionActiveChips
        v-if="source.chips.value.length > 0"
        :chips="source.chips.value"
        @remove="source.clearChip"
        @clear="source.clearFilters()"
      />
    </section>

    <SearchSplitView
      v-model:selected-hit="selectedHit"
      :picker-root
      :hits
      :is-loading="source.isLoading.value"
      :is-loading-more="source.isLoadingMore.value"
      :has-more="source.hasMore.value"
      :has-searched="source.hasSearched.value"
      :error="source.error.value"
      :empty-message
      selectable
      :multiple
      :selected-ids
      :disabled-ids
      @toggle-select="$emit('toggle', $event)"
      @load-more="source.loadMore"
    >
      <template #toolbar>
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p
            v-if="source.hasSearched.value && !source.error.value"
            class="text-xs text-muted-foreground"
            aria-live="polite"
          >
            {{ $t('Rasta') }}
            <span class="font-semibold text-foreground tabular-nums">{{ source.total.value }}</span>
          </p>
          <span v-else />

          <CollectionSortSelect
            :model-value="source.sortBy.value"
            :options="source.sortOptions.value"
            @update:model-value="source.setSortBy"
          />
        </div>
      </template>

      <template #detail="{ hit }">
        <slot name="detail" :hit>
          <SearchDetailPane :hit />
        </slot>
      </template>
    </SearchSplitView>
  </div>
</template>

<script setup lang="ts" generic="T = unknown">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, useTemplateRef } from 'vue';

import CollectionActiveChips from '@/Components/Collection/CollectionActiveChips.vue';
import CollectionControlRow from '@/Components/Collection/CollectionControlRow.vue';
import CollectionFilterBar from '@/Components/Collection/CollectionFilterBar.vue';
import CollectionSortSelect from '@/Components/Collection/CollectionSortSelect.vue';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import type { CollectionSource } from '@/Composables/useCollectionSource';

import SearchDetailPane from '../Search/SearchDetailPane.vue';
import SearchSplitView from '../Search/SearchSplitView.vue';

const props = defineProps<{
  source: CollectionSource<T>;
  /** Maps a raw search document to a normalized hit for rendering. */
  mapHit: (doc: T) => NormalizedSearchHit;
  multiple: boolean;
  selectedIds: Set<string>;
  disabledIds?: Set<string>;
  emptyMessage: string;
  searchPlaceholder: string;
  /** Currently-selected hits to surface first (and keep visible) while browsing. */
  pinnedHits?: NormalizedSearchHit[];
}>();

defineEmits<{
  toggle: [hit: NormalizedSearchHit];
}>();

const pickerRoot = useTemplateRef<HTMLElement>('pickerRoot');
const selectedHit = ref<NormalizedSearchHit | null>(null);
const filtersOpen = ref(false);

const resultHits = computed<NormalizedSearchHit[]>(() =>
  props.source.items.value.map(props.mapHit),
);

/**
 * While browsing (no query) the currently-selected hits are pinned to the top so
 * the existing selection is visible and pre-highlighted. When a query is active,
 * results drive the order untouched. Result docs win over pinned stubs (richer detail).
 */
const hits = computed<NormalizedSearchHit[]>(() => {
  const pinned = props.pinnedHits ?? [];
  if (pinned.length === 0 || props.source.query.value.trim() !== '') {
    return resultHits.value;
  }
  const resultIds = new Set(resultHits.value.map((h) => h.id));
  const pinnedIds = new Set(pinned.map((h) => h.id));
  const pinnedNotInResults = pinned.filter((h) => !resultIds.has(h.id));
  const pinnedFromResults = resultHits.value.filter((h) => pinnedIds.has(h.id));
  const rest = resultHits.value.filter((h) => !pinnedIds.has(h.id));
  return [...pinnedNotInResults, ...pinnedFromResults, ...rest];
});

function toggleFilters(): void {
  filtersOpen.value = !filtersOpen.value;
  if (filtersOpen.value) {
    props.source.loadFacets?.();
  }
}
</script>
