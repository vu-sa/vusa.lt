<template>
  <SearchSelectDialog
    :open
    :multiple
    :title="$t('Pasirinkti išteklius')"
    :description="
      $t('Ieškok ir filtruok išteklius; laisvas kiekis rodomas pagal pasirinktą laikotarpį.')
    "
    :confirm-label="$t('Pridėti pasirinktus')"
    :initial-hits
    @update:open="$emit('update:open', $event)"
    @confirm="$emit('confirm', $event)"
  >
    <template v-if="$slots.trigger" #trigger>
      <slot name="trigger" />
    </template>
    <template #default="{ selectedIds, multiple: isMultiple, toggle, pinnedHits }">
      <ResourceSelectContent
        :selected-ids
        :multiple="isMultiple"
        :date-time-range
        :excluded-ids
        :pinned-hits
        @toggle="toggle"
      />
    </template>
  </SearchSelectDialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import type { DateTimeRange } from '@/Search/admin/Composables/useResourceAvailability';

import ResourceSelectContent from './ResourceSelectContent.vue';
import SearchSelectDialog from './SearchSelectDialog.vue';

withDefaults(
  defineProps<{
    open: boolean;
    dateTimeRange: DateTimeRange;
    multiple?: boolean;
    /** Resource ids already added by the caller — shown disabled. */
    excludedIds?: string[];
    /** Currently-selected resource hits (pre-checked + pinned first). */
    initialHits?: NormalizedSearchHit[];
  }>(),
  {
    multiple: true,
  },
);

defineEmits<{
  'update:open': [open: boolean];
  confirm: [hits: NormalizedSearchHit[]];
}>();
</script>
