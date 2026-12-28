<template>
  <p
    class="flex flex-wrap items-center text-xs leading-relaxed text-muted-foreground [&>*:not(:first-child)]:before:px-1.5 [&>*:not(:first-child)]:before:content-['·']"
    data-slot="document-meta"
  >
    <span>{{ getTenantDisplayName() }}</span>
    <span v-if="document.content_type">
      <SearchMatch
        :match="document._searchFieldMatches?.content_type"
        :title="document.content_type"
      />
    </span>
    <span v-if="date" class="whitespace-nowrap"
      ><SearchMatch :match="dateMatch" :title="date"
    /></span>
    <span v-if="isShortcut">{{ $t('search.document_link_badge') }}</span>
    <span v-if="otherLanguage">{{ otherLanguage }}</span>
    <span v-if="document.is_in_effect === false" class="font-bold text-foreground">{{
      $t('Negalioja')
    }}</span>
  </p>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import SearchMatch from '@/Components/ui/SearchMatch.vue';
import {
  parseDocumentDate,
  useDocumentDisplay,
  type DocumentDisplayItem,
} from '@/Composables/useDocumentDisplay';
import { documentDateMatch } from '@/Search/core/matches';
import { formatDate } from '@/Utils/dateTime';

/** What tells one document from the next, as one quiet line. Only the unusual is said: another language, no longer in force. */
const props = defineProps<{
  document: DocumentDisplayItem;
}>();

const page = usePage();
const { getLanguageCode, getTenantDisplayName, isShortcut } = useDocumentDisplay(props.document);

const date = computed(() => {
  const parsed = parseDocumentDate(props.document.document_date);
  return parsed ? formatDate(parsed) : null;
});
const dateMatch = computed(() => documentDateMatch(props.document, date.value ?? ''));

const otherLanguage = computed(() => {
  const code = getLanguageCode();
  if (code === '' || code.toLowerCase() === (page.props.app?.locale ?? 'lt')) return null;

  return code === 'OTHER' ? props.document.language : code;
});
</script>
