<template>
  <SearchSelectDialog
    v-model:open="open"
    multiple
    :title="$t('Laukia SharePoint')"
    :description="
      $t('Šio padalinio failai, dar nepaskelbti vusa.lt. Susietas failas bus paskelbtas.')
    "
    :confirm-label="$t('Paskelbti ir susieti')"
    @confirm="
      (hits) =>
        $emit(
          'confirm',
          hits.map((hit) => Number(hit.recordId)),
        )
    "
  >
    <template #trigger>
      <SectionHeaderAction tone="muted" :icon="FileClock" data-slot="meeting-pending-trigger">
        {{ $t('Laukia SharePoint') }}
        <span class="text-muted-foreground tabular-nums"
          >· {{ suggestions.length }}{{ suggestions.length >= SUGGESTION_COUNT ? '+' : '' }}</span
        >
      </SectionHeaderAction>
    </template>

    <template #default="{ selectedIds, toggle }">
      <div class="flex min-h-0 flex-1 flex-col gap-3" data-slot="meeting-pending-documents">
        <SearchField
          v-model="search"
          :loading="isFetching"
          :placeholder="$t('Ieškoti failo pagal pavadinimą...')"
          class="shrink-0"
          data-slot="meeting-pending-search"
        />
        <div class="min-h-0 flex-1 rounded-md border border-border bg-background">
          <!-- No detail pane here, so a row click toggles instead of highlighting. -->
          <SearchResultList
            :hits
            :is-loading="isFetching"
            has-searched
            :empty-message="$t('common.nothing_found')"
            selectable
            multiple
            :selected-ids
            @select="toggle"
            @toggle="toggle"
          />
        </div>
      </div>
    </template>
  </SearchSelectDialog>
</template>

<script setup lang="ts">
import { FileClock } from '@lucide/vue';
import { refDebounced } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import type { DocumentFolderRow } from '@/Components/Files';
import { SectionHeaderAction } from '@/Components/Patterns';
import SearchSelectDialog from '@/Components/Pickers/SearchSelectDialog.vue';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import SearchResultList from '@/Components/Search/SearchResultList.vue';
import SearchField from '@/Components/Shared/SearchField.vue';
import { useApi } from '@/Composables/useApi';

const props = defineProps<{
  meetingId: string;
  /** The page's first suggestions (MeetingController::pendingDocumentsFor); the rest are a search away. */
  suggestions: DocumentFolderRow[];
}>();

defineEmits<{
  confirm: [documentIds: number[]];
}>();

const SUGGESTION_COUNT = 8;

const open = ref(false);
const search = ref('');
const debouncedSearch = refDebounced(search, 300);
const searching = computed(() => debouncedSearch.value.trim() !== '');

const searchUrl = computed(() =>
  route('api.v1.admin.meetings.pendingDocuments', {
    meeting: props.meetingId,
    search: debouncedSearch.value.trim(),
  }),
);
const {
  data: found,
  isFetching,
  abort,
} = useApi<DocumentFolderRow[]>(searchUrl, {
  immediate: false,
  refetch: computed(() => open.value && searching.value && search.value.trim() !== ''),
});

watch(open, (isOpen) => {
  if (!isOpen) {
    abort();
    search.value = '';
  }
});

const toHit = (row: DocumentFolderRow): NormalizedSearchHit => ({
  id: `documents-${row.id}`,
  recordId: String(row.id),
  collection: 'documents',
  title: row.title || row.name,
  subtitle: [row.sharepoint_path, row.document_date].filter(Boolean).join(' · '),
  raw: row,
});

const hits = computed(() => (searching.value ? (found.value ?? []) : props.suggestions).map(toHit));
</script>
