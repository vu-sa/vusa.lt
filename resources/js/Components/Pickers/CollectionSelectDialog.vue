<template>
  <SearchSelectDialog
    :open
    :multiple
    :title
    :description
    :confirm-label
    :initial-hits
    :allow-empty
    :clear-label
    @update:open="$emit('update:open', $event)"
    @confirm="$emit('confirm', $event)"
  >
    <template v-if="$slots.trigger" #trigger>
      <slot name="trigger" />
    </template>
    <template #default="{ selectedIds, multiple: isMultiple, toggle, pinnedHits }">
      <CollectionSelectContent
        :collection
        :base-filter-by
        :multiple="isMultiple"
        :selected-ids
        :disabled-ids
        :pinned-hits
        :mapper-ctx
        :empty-message="emptyMessage ?? $t('Rezultatų nerasta')"
        :search-placeholder="searchPlaceholder ?? $t('common.search_placeholder')"
        @toggle="toggle"
      />
    </template>
  </SearchSelectDialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import type { AdminCollection } from '@/Search/admin/Types/AdminSearchTypes';
import type { MapperContext } from '@/Search/admin/Utils/searchHitMappers';

import CollectionSelectContent from './CollectionSelectContent.vue';
import SearchSelectDialog from './SearchSelectDialog.vue';

withDefaults(
  defineProps<{
    open: boolean;
    collection: AdminCollection;
    title: string;
    multiple?: boolean;
    description?: string;
    confirmLabel?: string;
    baseFilterBy?: string;
    disabledIds?: Set<string>;
    initialHits?: NormalizedSearchHit[];
    allowEmpty?: boolean;
    clearLabel?: string;
    mapperCtx?: MapperContext;
    emptyMessage?: string;
    searchPlaceholder?: string;
  }>(),
  {
    multiple: false,
  },
);

defineEmits<{
  'update:open': [open: boolean];
  confirm: [hits: NormalizedSearchHit[]];
}>();
</script>
