<template>
  <div ref="pickerRoot" class="flex min-h-0 flex-1 flex-col gap-3">
    <CollectionControlRow
      data-picker-search
      :query
      :placeholder="searchPlaceholder"
      :has-filters="false"
      :filters-open="false"
      :active-filter-count="0"
      :shortcut-target="false"
      :loading="isSearching"
      class="shrink-0"
      @search="onSearch"
    />

    <CollectionQuickFilters
      v-if="collections.includes('users')"
      class="shrink-0"
      :filters="formerFilter"
      @toggle="toggleFormer"
    />

    <CollectionQuickFilters
      v-if="localHits"
      class="shrink-0"
      :filters="typeFilters"
      @toggle="toggleType"
    />

    <SearchSplitView
      v-model:selected-hit="selectedHit"
      :picker-root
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
import { useDebounceFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, onMounted, ref, useTemplateRef } from 'vue';

import CollectionControlRow from '@/Components/Collection/CollectionControlRow.vue';
import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import {
  adminSearchCollections,
  adminSearchRequests,
  collectAllTabHits,
  type AdminSearchCollectionId,
  type NormalizedSearchHit,
} from '@/Components/Search/adminSearchCollections';
import { useAdminSearch } from '@/Composables/useAdminSearch';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { withoutFormerPeople } from '@/Search/admin/Utils/formerPeopleFilter';
import type { MultiSearchResults } from '@/Search/core/types';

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
  /** Records already on the page, searched beside the collections; brings a filter by type with it. */
  localHits?: NormalizedSearchHit[];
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

const pickerRoot = useTemplateRef<HTMLElement>('pickerRoot');
const selectedHit = ref<NormalizedSearchHit | null>(null);

const showFormer = ref(false);
const formerFilter = computed(() => [
  { id: 'former', label: $t('users.former.show_all'), active: showFormer.value },
]);

function toggleFormer(): void {
  showFormer.value = !showFormer.value;
  void executeSearch();
}

type HitCollection = NormalizedSearchHit['collection'];
const activeType = ref<HitCollection | null>(null);

const typeFilters = computed(() =>
  [...props.collections, ...new Set((props.localHits ?? []).map((hit) => hit.collection))].map(
    (id) => ({
      id,
      label: $t(
        adminSearchCollections[id].labels?.many ??
          getEntityTypeDefinition(adminSearchCollections[id].entityType)?.pluralLabel ??
          id,
      ),
      active: activeType.value === id,
    }),
  ),
);

function toggleType(id: string): void {
  activeType.value = activeType.value === id ? null : (id as HitCollection);
}

/** Accents are optional while typing, as they are in the search itself. */
const fold = (text: string) =>
  text.normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('lt').trim();

const resultHits = computed(() => {
  const needle = fold(query.value);
  // Waits for the first answer, or the preview would open on a local record; a failed search still offers them.
  const ready = hasSearched.value || errorMessage.value !== null;
  const local = ready
    ? (props.localHits ?? []).filter((hit) => fold(hit.title).includes(needle))
    : [];
  const found = collectAllTabHits(results.value, { query: query.value });
  // A few dozen local records would bury the rest while browsing, but a typed match is worth seeing first.
  const all: NormalizedSearchHit[] = needle ? [...local, ...found] : [...found, ...local];

  return activeType.value ? all.filter((hit) => hit.collection === activeType.value) : all;
});

// While browsing (no query) the currently-selected hits are pinned to the top, same
// behaviour as the single-collection picker (SearchSelectView).
const hits = computed<NormalizedSearchHit[]>(() => {
  const pinned = props.pinnedHits ?? [];
  if (pinned.length === 0 || query.value.trim() !== '') {
    return resultHits.value;
  }
  const resultIds = new Set(resultHits.value.map((h) => h.id));
  const pinnedIds = new Set(pinned.map((h) => h.id));
  const pinnedNotInResults = pinned.filter((h) => !resultIds.has(h.id));
  const pinnedFromResults = resultHits.value.filter((h) => pinnedIds.has(h.id));
  const rest = resultHits.value.filter((h) => !pinnedIds.has(h.id));
  return [...pinnedNotInResults, ...pinnedFromResults, ...rest];
});

const onSearch = (nextQuery: string, immediate?: boolean) => {
  query.value = nextQuery;
  if (immediate) {
    void executeSearch();
  } else {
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
    const nextResults = await adminSearch.multiSearch(
      query.value,
      adminSearchRequests(props.collections, 15).map((request) => ({
        ...request,
        filterBy: request.id === 'users' && !showFormer.value ? withoutFormerPeople() : undefined,
      })),
    );
    if (sequence !== searchSequence) return;
    results.value = nextResults;
    hasSearched.value = true;
  } catch (err) {
    if (sequence !== searchSequence) return;
    errorMessage.value = err instanceof Error ? err.message : 'Search failed';
  } finally {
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
