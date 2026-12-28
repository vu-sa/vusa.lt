<template>
  <ActionWindowScreen
    :title="$t('action_window.institution.search_title')"
    :subtitle="
      draft.calendarEvent
        ? $t('action_window.institution.subtitle_internal')
        : $t('action_window.institution.search_subtitle')
    "
  >
    <div class="pb-3">
      <SearchField
        :model-value="controller.query.value"
        :placeholder="$t('action_window.institution.search')"
        :loading="controller.isSearching.value"
        @update:model-value="(value) => controller.search(value)"
      />
    </div>

    <div v-if="controller.isSearching.value && hits.length === 0" class="flex flex-col gap-2">
      <Skeleton v-for="n in 3" :key="n" class="h-16 w-full" />
    </div>

    <EmptyState
      plain
      v-else-if="hits.length === 0"
      :title="emptyTitle"
      :description="$t('action_window.institution.search_empty')"
    >
      <template #icon>
        <Landmark class="size-10 text-muted-foreground" />
      </template>
    </EmptyState>

    <template v-else>
      <ActionChoiceList>
        <ActionChoiceButton
          v-for="hit in hits"
          :key="hit.id"
          :title="hit.title"
          :description="hit.subtitle"
          :icon="Landmark"
          indicator="check"
          :selected="draft.institution?.id === hit.recordId"
          @click="pick(hit)"
        >
          <template #title>
            <SearchHitCardText :hit field="title" />
          </template>
          <template #description>
            <SearchHitCardText :hit field="description" />
          </template>
        </ActionChoiceButton>
      </ActionChoiceList>

      <Button
        v-if="controller.hasMoreResults.value"
        variant="ghost"
        class="mt-2 w-full"
        :disabled="controller.isLoadingMore.value"
        @click="controller.loadMore"
      >
        {{ $t('common.show_more') }}
      </Button>
    </template>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { Landmark } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { EmptyState } from '@/Components/Patterns';
import { normalizeHit, type NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import SearchHitCardText from '@/Components/Search/SearchHitCardText.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useActionWindowData } from '@/Composables/useActionWindowData';
import { useAdminCollectionSearch } from '@/Search/admin/Composables/useAdminCollectionSearch';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';

const { draft, advance, setInstitution } = useActionWindow();
const { institutionSearch } = useActionWindowData();

/**
 * The tenants the caller may file a meeting under. All-scope callers send no tenant filter —
 * the scoped Typesense key still bounds what they may read, and StoreMeetingRequest decides.
 * From a calendar event, only VU SA's own bodies (mirrors InstitutionScopeResolver::forInstitution()).
 */
const buildBaseFilterBy = (): string | undefined => {
  const { tenant_ids, internal_type_ids, external_type_ids } = institutionSearch.value;
  const clauses: string[] = [];

  if (tenant_ids.length > 0) {
    clauses.push(`tenant_ids:[${tenant_ids.join(',')}]`);
  }

  if (draft.calendarEvent) {
    // No internal type at all means no internal body; 0 is never a type id.
    clauses.push(`type_ids:[${internal_type_ids.length > 0 ? internal_type_ids.join(',') : 0}]`);
    if (external_type_ids.length > 0) {
      clauses.push(`type_ids:!=[${external_type_ids.join(',')}]`);
    }
  }

  return clauses.length > 0 ? clauses.join(' && ') : undefined;
};

const baseFilterBy = buildBaseFilterBy();

const controller = useAdminCollectionSearch({
  collection: 'institutions',
  syncToUrl: false,
  loadFacetsOnMount: false,
  searchOnMount: true,
  perPage: 20,
  baseFilterBy,
});

const hits = computed<NormalizedSearchHit[]>(() =>
  controller.results.value.map((doc) => normalizeHit('institutions', doc)),
);

const emptyTitle = computed(() =>
  controller.error.value ? $t('action_window.common.error') : $t('action_window.institution.empty'),
);

const pick = (hit: NormalizedSearchHit) => {
  // Governance scope is not in the search document, so `isInternal` is known only when the
  // filter above enforced it; otherwise the review hides the "announce publicly" option.
  setInstitution({
    id: hit.recordId,
    name: hit.title,
    isInternal: draft.calendarEvent ? true : undefined,
  });
  advance('meeting.type');
};
</script>
