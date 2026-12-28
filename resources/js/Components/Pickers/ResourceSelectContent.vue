<template>
  <SearchSelectView
    :source
    :map-hit
    :multiple
    :selected-ids
    :disabled-ids
    :pinned-hits
    :empty-message="entityText('not_found', 'resource')"
    :search-placeholder="$t('Ieškoti išteklių pagal pavadinimą, vietą...')"
    @toggle="$emit('toggle', $event)"
  >
    <template #detail="{ hit }">
      <ResourcePreview
        v-if="hit"
        :key="hit.id"
        :resource="hit.raw as ResourceSearchResult"
        :availability="availability.get(hit.recordId)"
        show-availability-box
        show-upcoming-reservations
        show-previous-reservations
      />
    </template>
  </SearchSelectView>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, watch } from 'vue';

import ResourcePreview from '@/Components/Reservations/ResourcePreview.vue';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { useTypesenseCollectionSource } from '@/Composables/useCollectionSource';
import { resourceAvailabilityDiscrepancyStatus } from '@/Constants/statusIcons';
import {
  useResourceAvailability,
  type DateTimeRange,
} from '@/Search/admin/Composables/useResourceAvailability';
import type { ResourceSearchResult } from '@/Search/core/types';
import { entityText } from '@/Utils/entityText';

import SearchSelectView from './SearchSelectView.vue';

const props = defineProps<{
  selectedIds: Set<string>;
  multiple: boolean;
  dateTimeRange: DateTimeRange;
  /** Resource ids already added by the caller — shown disabled. */
  excludedIds?: string[];
  /** Currently-selected hits pinned to the top of the list. */
  pinnedHits?: NormalizedSearchHit[];
}>();

defineEmits<{
  toggle: [hit: NormalizedSearchHit];
}>();

const source = useTypesenseCollectionSource<ResourceSearchResult>({
  collection: 'resources',
  baseFilterBy: 'is_archived:=false',
  syncToUrl: false,
  perPage: 30,
});

const { availability, ensure } = useResourceAvailability(() => props.dateTimeRange);

// Fetch date-range availability for each page of results as it arrives.
watch(
  () => source.items.value,
  (results) => {
    const ids = results.map((r) => r.id);
    if (ids.length > 0) {
      ensure(ids);
    }
  },
  { immediate: true },
);

const mapHit = (resource: ResourceSearchResult): NormalizedSearchHit => {
  const hit = normalizeHit('resources', resource);
  const info = availability.value.get(resource.id);
  if (info) {
    hit.meta = `${info.lowestCapacityAtDateTimeRange} ${$t('iš')} ${info.capacity}`;
    if (info.discrepancies.length > 0) {
      hit.statusBadge = resourceAvailabilityDiscrepancyStatus;
    }
  }
  return hit;
};

// Selection/disabled sets are keyed by the collection-prefixed hit id.
const rowId = (resourceId: string) => `resources-${resourceId}`;

const disabledIds = computed<Set<string>>(() => {
  const disabled = new Set<string>((props.excludedIds ?? []).map(rowId));
  for (const doc of source.items.value) {
    const info = availability.value.get(doc.id);
    if (!doc.is_reservable || (info && info.strictLowestCapacityAtDateTimeRange <= 0)) {
      disabled.add(rowId(doc.id));
    }
  }
  return disabled;
});
</script>
