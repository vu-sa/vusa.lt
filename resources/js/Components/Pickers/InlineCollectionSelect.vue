<template>
  <div class="flex max-h-[70dvh] min-h-0 flex-col gap-3">
    <SearchSelectView
      :source
      :map-hit
      :multiple
      :selected-ids
      :disabled-ids
      :pinned-hits="initialHits ?? []"
      :empty-message="emptyMessage ?? $t('Rezultatų nerasta')"
      :search-placeholder="searchPlaceholder ?? $t('common.search_placeholder')"
      @toggle="onToggle"
    />

    <!-- Inline confirm affordance: consumers embed this inside their own surface
         (e.g. a Tiptap link dialog tab) rather than a dedicated Dialog, so the
         "confirm" button lives here instead of a DialogFooter. -->
    <div v-if="confirmLabel" class="flex shrink-0 items-center justify-between gap-3">
      <span class="text-sm text-muted-foreground">
        {{ $t(':count pasirinkta', { count: String(selectedHits.length) }) }}
      </span>
      <Button type="button" :disabled="!allowEmpty && selectedHits.length === 0" @click="confirm">
        {{ confirmLabel }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Button } from '@/Components/ui/button';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import type { AdminCollection } from '@/Search/admin/Types/AdminSearchTypes';
import type { MapperContext } from '@/Search/admin/Utils/searchHitMappers';

import SearchSelectView from './SearchSelectView.vue';

const props = withDefaults(
  defineProps<{
    collection: AdminCollection;
    multiple?: boolean;
    /** Always-on Typesense filter scoping the collection to the candidate set. */
    baseFilterBy?: string;
    /** Hits selected on mount (pre-checked + pinned first). */
    initialHits?: NormalizedSearchHit[];
    /** Allow confirming with nothing selected (single-select "clear" support). */
    allowEmpty?: boolean;
    disabledIds?: Set<string>;
    /** Optional mapper context (e.g. duties' cross-tenant flag). */
    mapperCtx?: MapperContext;
    emptyMessage?: string;
    searchPlaceholder?: string;
    /** When provided, a confirm button is rendered that emits `confirm`. */
    confirmLabel?: string;
  }>(),
  {
    multiple: false,
  },
);

const emit = defineEmits<{
  confirm: [hits: NormalizedSearchHit[]];
}>();

const source = useTypesenseCollectionSource({
  collection: props.collection,
  syncToUrl: false,
  perPage: 20,
  baseFilterBy: () => props.baseFilterBy,
});

const mapHit = (doc: unknown): NormalizedSearchHit =>
  normalizeHit(props.collection, doc, props.mapperCtx);

// Selection state mirrors SearchSelectDialog: a Set of record ids + a Map to keep
// the full hit objects around even after a new search removes them from the list.
const selectedIds = ref<Set<string>>(new Set(props.initialHits?.map((hit) => hit.id) ?? []));
const selectedMap = ref<Map<string, NormalizedSearchHit>>(
  new Map((props.initialHits ?? []).map((hit) => [hit.id, hit])),
);
const selectedHits = ref<NormalizedSearchHit[]>(props.initialHits ? [...props.initialHits] : []);

const syncSelectedHits = () => {
  selectedHits.value = Array.from(selectedIds.value)
    .map((id) => selectedMap.value.get(id))
    .filter((hit): hit is NormalizedSearchHit => hit != null);
};

const onToggle = (hit: NormalizedSearchHit) => {
  const next = new Set(selectedIds.value);
  if (next.has(hit.id)) {
    next.delete(hit.id);
  } else {
    if (!props.multiple) {
      next.clear();
    }
    next.add(hit.id);
    selectedMap.value.set(hit.id, hit);
  }
  selectedIds.value = next;
  syncSelectedHits();
};

const confirm = () => {
  emit('confirm', selectedHits.value);
};
</script>
