<template>
  <div class="flex min-h-0 flex-1 flex-col gap-3">
    <CollectionControlRow
      :query
      :placeholder="searchPlaceholder"
      :has-filters="false"
      :filters-open="false"
      :active-filter-count="0"
      :spotlight="false"
      :shortcut-target="false"
      :loading="isSearching"
      class="shrink-0"
      @search="onSearch"
    />

    <SearchSplitView
      v-model:selected-hit="selectedHit"
      :hits
      :is-loading="isSearching"
      :has-searched
      :error="errorMessage"
      :empty-message
      selectable
      :multiple
      :selected-ids
      :disabled-ids
      @toggle-select="$emit('toggle', $event)"
    >
      <template #toolbar>
        <span v-if="hasSearched" class="text-sm text-muted-foreground">
          {{ $t('Rasta :count rezultatų', { count: String(hits.length) }) }}
        </span>
      </template>
    </SearchSplitView>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { useDebounceFn } from '@vueuse/core';

import CollectionControlRow from '@/Components/Collection/CollectionControlRow.vue';
import { useAdminSearch } from '@/Composables/useAdminSearch';
import type { MultiSearchResults } from '@/Search/core/types';
import { adminSearchRequests, collectAllTabHits, type AdminSearchCollectionId, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';

import SearchSplitView from '../Search/SearchSplitView.vue';

const props = defineProps<{
  collections: AdminSearchCollectionId[];
  multiple: boolean;
  selectedIds: Set<string>;
  emptyMessage: string;
  searchPlaceholder: string;
  disabledIds?: Set<string>;
  /** Currently-selected hits to surface first while browsing (no query yet). */
  pinnedHits?: NormalizedSearchHit[];
}>();

defineEmits<{
  toggle: [hit: NormalizedSearchHit];
}>();

const adminSearch = useAdminSearch();

const query = ref('');
const isSearching = ref(false);
const hasSearched = ref(false);
const errorMessage = ref<string | null>(null);
const results = ref<MultiSearchResults<AdminSearchCollectionId>>({});

const selectedHit = ref<NormalizedSearchHit | null>(null);

const resultHits = computed(() => collectAllTabHits(results.value, { query: query.value }));

// While browsing (no query) the currently-selected hits are pinned to the top, same
// behaviour as the single-collection picker (SearchSelectView).
const hits = computed<NormalizedSearchHit[]>(() => {
  const pinned = props.pinnedHits ?? [];
  if (pinned.length === 0 || query.value.trim() !== '') {
    return resultHits.value;
  }
  const resultIds = new Set(resultHits.value.map(h => h.id));
  const pinnedIds = new Set(pinned.map(h => h.id));
  const pinnedNotInResults = pinned.filter(h => !resultIds.has(h.id));
  const pinnedFromResults = resultHits.value.filter(h => pinnedIds.has(h.id));
  const rest = resultHits.value.filter(h => !pinnedIds.has(h.id));
  return [...pinnedNotInResults, ...pinnedFromResults, ...rest];
});

const onSearch = (nextQuery: string, immediate?: boolean) => {
  query.value = nextQuery;
  if (immediate) {
    void executeSearch();
  }
  else {
    runSearch();
  }
};

// Enter can overlap a pending debounced search; only the newest request may write results.
let searchSequence = 0;

const executeSearch = async () => {
  if (adminSearch.isRateLimited.value) {
    errorMessage.value = $t('Per daug užklausų. Palauk ir bandyk vėliau.');
    isSearching.value = false;
    return;
  }

  const sequence = ++searchSequence;
  isSearching.value = true;
  errorMessage.value = null;

  try {
    const nextResults = await adminSearch.multiSearch(query.value, adminSearchRequests(props.collections, 15));
    if (sequence !== searchSequence) return;
    results.value = nextResults;
    hasSearched.value = true;
  }
  catch (err) {
    if (sequence !== searchSequence) return;
    errorMessage.value = err instanceof Error ? err.message : 'Search failed';
  }
  finally {
    if (sequence === searchSequence) {
      isSearching.value = false;
    }
  }
};

const runSearch = useDebounceFn(executeSearch, 300);

onMounted(() => {
  // Browse mode: show results immediately, not just after the first keystroke.
  runSearch();
});
</script>
