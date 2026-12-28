<template>
  <SearchSelectView
    :source
    :map-hit
    :multiple
    :selected-ids
    :disabled-ids
    :pinned-hits
    :empty-message
    :search-placeholder
    @toggle="$emit('toggle', $event)"
  >
    <template v-if="collection === 'users'" #quick-filters>
      <CollectionQuickFilters :filters="formerFilter" @toggle="showFormer = !showFormer" />
    </template>
  </SearchSelectView>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import CollectionQuickFilters from '@/Components/Collection/CollectionQuickFilters.vue';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import type { AdminCollection } from '@/Search/admin/Types/AdminSearchTypes';
import { withoutFormerPeople } from '@/Search/admin/Utils/formerPeopleFilter';
import type { MapperContext } from '@/Search/admin/Utils/searchHitMappers';

import SearchSelectView from './SearchSelectView.vue';

const props = defineProps<{
  collection: AdminCollection;
  multiple: boolean;
  selectedIds: Set<string>;
  emptyMessage: string;
  searchPlaceholder: string;
  /** Always-on Typesense filter scoping the collection to the form's candidate set. */
  baseFilterBy?: string;
  disabledIds?: Set<string>;
  pinnedHits?: NormalizedSearchHit[];
  /** Optional mapper context (e.g. duties' cross-tenant flag). */
  mapperCtx?: MapperContext;
}>();

defineEmits<{
  toggle: [hit: NormalizedSearchHit];
}>();

const showFormer = ref(false);
const formerFilter = computed(() => [
  { id: 'former', label: $t('users.former.show_all'), active: showFormer.value },
]);

const source = useTypesenseCollectionSource({
  collection: props.collection,
  syncToUrl: false,
  perPage: 30,
  baseFilterBy: () =>
    [
      props.baseFilterBy,
      props.collection === 'users' && !showFormer.value ? withoutFormerPeople() : undefined,
    ]
      .filter(Boolean)
      .join(' && ') || undefined,
});

// Real Typesense documents → the rich per-collection detail preview via
// SearchSelectView's default detail pane (SearchDetailPane).

const mapHit = (doc: unknown): NormalizedSearchHit =>
  normalizeHit(props.collection, doc, props.mapperCtx);
</script>
