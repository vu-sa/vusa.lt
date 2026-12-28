<template>
  <CollectionSelectDialog
    :open
    collection="institutions"
    :multiple="false"
    :title="$t('Pasirinkti instituciją')"
    :description="$t('Ieškok ir filtruok institucijas pagal padalinį.')"
    :confirm-label="$t('common.select')"
    :base-filter-by
    :initial-hits
    :allow-empty
    :empty-message="entityText('not_found', 'institution')"
    :search-placeholder="$t('Ieškoti institucijos pagal pavadinimą...')"
    @update:open="$emit('update:open', $event)"
    @confirm="$emit('confirm', $event)"
  >
    <template v-if="$slots.trigger" #trigger>
      <slot name="trigger" />
    </template>
  </CollectionSelectDialog>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { entityText } from '@/Utils/entityText';

import CollectionSelectDialog from './CollectionSelectDialog.vue';
import type { InstitutionOption } from './institutionOption';

const props = defineProps<{
  open: boolean;
  institutions: InstitutionOption[];
  initialHits?: NormalizedSearchHit[];
  allowEmpty?: boolean;
}>();

defineEmits<{
  'update:open': [open: boolean];
  confirm: [hits: NormalizedSearchHit[]];
}>();

// The assignable set is scoped by whole tenants (InstitutionQueries), so filtering the
// institutions collection by those tenant ids reproduces it exactly while staying
// compact even for global-scope admins.
const baseFilterBy = computed(() => {
  const tenantIds = [
    ...new Set(
      props.institutions.map((i) => i.tenant?.id).filter((id): id is number => id != null),
    ),
  ];
  return tenantIds.length > 0 ? `tenant_ids:[${tenantIds.join(',')}]` : undefined;
});
</script>
