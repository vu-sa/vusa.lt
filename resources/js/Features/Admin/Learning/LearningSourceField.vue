<template>
  <FormFieldWrapper
    id="step-source"
    :label="$t('learning_library.fields.source')"
    :hint="
      locale === 'en'
        ? $t('learning_library.source.en_optional_hint')
        : $t('learning_library.fields.source_hint')
    "
    :error="errorFor(locale) || otherError"
  >
    <div class="space-y-3" data-slot="source-field" :data-testid="`source-block-${locale}`">
      <FormSegmentedControl
        :model-value="modes[locale]"
        :options="modeOptions"
        :label="$t('learning_library.fields.source')"
        :test-id-prefix="`source-mode-${locale}`"
        @update:model-value="(mode) => setMode(locale, mode)"
      />

      <div v-if="modes[locale] === 'document'" class="space-y-2">
        <InlineSearchField
          v-model:query="query"
          :input-id="`source-doc-search-${locale}`"
          :aria-label="$t('learning_library.source.search_placeholder')"
          :placeholder="$t('learning_library.source.search_placeholder')"
          :hits="results.map(toHit)"
          :selected="selected[locale] ? toHit(selected[locale]!) : null"
          :selected-test-id="`selected-document-${locale}`"
          :clear-label="$t('common.clear')"
          :empty-message="entityText('not_found', 'document')"
          :searching
          @choose="(hit) => selectDocument(hit.raw as LearningDocumentSearchHit)"
          @clear="clearDocument"
        />

        <p
          v-if="selected[locale] && selected[locale]!.status !== DocumentStatus.Published"
          :data-testid="`hidden-document-warning-${locale}`"
          data-slot="hidden-document-warning"
          class="text-xs text-status-attention"
        >
          {{ $t('learning_library.source.hidden_document_warning') }}
        </p>
      </div>

      <div v-else class="space-y-2">
        <Input
          :id="`source-url-${locale}`"
          v-model="sources[locale].url"
          type="url"
          inputmode="url"
          :placeholder="$t('learning_library.source.url_placeholder')"
          :data-testid="`source-url-${locale}`"
        />
        <p
          v-if="isPdfUrl"
          class="text-xs text-muted-foreground"
          :data-testid="`source-pdf-hint-${locale}`"
        >
          {{ $t('learning_library.source.pdf_archive_hint') }}
        </p>
      </div>
    </div>
  </FormFieldWrapper>
</template>

<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, reactive, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FormSegmentedControl, type FormSegmentOption } from '@/Components/Patterns';
import InlineSearchField from '@/Components/Pickers/InlineSearchField.vue';
import type { NormalizedSearchHit } from '@/Components/Search/adminSearchCollections';
import { Input } from '@/Components/ui/input';
import { apiRequest } from '@/Composables/apiRequest';
import { documentStatuses } from '@/Constants/statusIcons';
import { DocumentStatus } from '@/Types/enums';
import type { LearningDocumentSearchHit } from '@/Types/learning';
import { entityText } from '@/Utils/entityText';

type LocaleKey = 'lt' | 'en';
type SourceMode = 'document' | 'url';
export type LearningSourceDraft = Record<LocaleKey, { document_id: number | null; url: string }>;

const props = defineProps<{
  locale: LocaleKey;
  errors: Partial<Record<string, string>>;
  documents?: Partial<Record<string, LearningDocumentSearchHit>>;
}>();
const sources = defineModel<LearningSourceDraft>({ required: true });

const isPdfUrl = computed(() => {
  try {
    return /\.pdf$/i.test(new URL(sources.value[props.locale].url).pathname);
  } catch {
    return false;
  }
});

const isEmpty = (locale: LocaleKey): boolean =>
  !sources.value[locale].url && !sources.value[locale].document_id;
const ownMode = (locale: LocaleKey): SourceMode =>
  sources.value[locale].url && !sources.value[locale].document_id ? 'url' : 'document';
// An empty locale follows the filled one, so an EN-only link also opens the LT tab on "Nuoroda".
const modeFor = (locale: LocaleKey): SourceMode => {
  const other: LocaleKey = locale === 'lt' ? 'en' : 'lt';
  return isEmpty(locale) && !isEmpty(other) ? ownMode(other) : ownMode(locale);
};
const modes = reactive<Record<LocaleKey, SourceMode>>({ lt: modeFor('lt'), en: modeFor('en') });
const drafts = reactive<LearningSourceDraft>({
  lt: { ...sources.value.lt },
  en: { ...sources.value.en },
});

const errorFor = (locale: LocaleKey): string | undefined =>
  props.errors[`sources.${locale}`] ||
  props.errors[`sources.${locale}.document_id`] ||
  props.errors[`sources.${locale}.url`];
const otherError = computed(() => {
  const other: LocaleKey = props.locale === 'lt' ? 'en' : 'lt';
  const message = errorFor(other);
  return message ? `${other.toUpperCase()}: ${message}` : undefined;
});
const URL_PATTERN = /^https?:\/\/\S+$/i;
const selected = reactive<Record<LocaleKey, LearningDocumentSearchHit | null>>({
  lt: props.documents?.lt ?? null,
  en: props.documents?.en ?? null,
});
const query = ref('');
const hits = ref<LearningDocumentSearchHit[]>([]);
const searching = ref(false);
const results = computed(() => (query.value.trim().length >= 2 ? hits.value : []));

const modeOptions = computed<FormSegmentOption<SourceMode>[]>(() => [
  { value: 'document', label: $t('learning_library.source.mode_document') },
  { value: 'url', label: $t('learning_library.source.mode_url') },
]);

function setMode(locale: LocaleKey, mode: SourceMode): void {
  if (modes[locale] === mode) return;
  if (modes[locale] === 'document') drafts[locale].document_id = sources.value[locale].document_id;
  else drafts[locale].url = sources.value[locale].url;
  modes[locale] = mode;
  sources.value[locale] = {
    document_id: mode === 'document' ? drafts[locale].document_id : null,
    url: mode === 'url' ? drafts[locale].url : '',
  };
}

const toHit = (doc: LearningDocumentSearchHit): NormalizedSearchHit => ({
  id: `documents-${doc.id}`,
  recordId: String(doc.id),
  collection: 'documents',
  title: doc.title,
  subtitle: doc.date ?? undefined,
  statusBadge: doc.status === DocumentStatus.Published ? undefined : documentStatuses[doc.status],
  raw: doc,
});

function selectDocument(doc: LearningDocumentSearchHit): void {
  selected[props.locale] = doc;
  sources.value[props.locale] = { document_id: doc.id, url: '' };
  query.value = '';
}

function clearDocument(): void {
  selected[props.locale] = null;
  sources.value[props.locale].document_id = null;
  drafts[props.locale].document_id = null;
}

const search = useDebounceFn(async () => {
  const term = query.value.trim();
  if (term.length < 2) return;
  searching.value = true;
  const result = await apiRequest<LearningDocumentSearchHit[]>(
    route('knowledgeItems.documentSearch', { q: term }),
  );
  // A slower answer to an older query must not replace the newer one.
  if (term !== query.value.trim()) return;
  hits.value = result.ok && Array.isArray(result.data) ? result.data : [];
  searching.value = false;
}, 250);

watch(
  () => props.locale,
  () => {
    query.value = '';
  },
);
watch(query, (typed) => {
  hits.value = [];
  const { locale } = props;
  if (!URL_PATTERN.test(typed.trim())) {
    void search();
    return;
  }
  // A link pasted into the document search is a link source.
  setMode(locale, 'url');
  sources.value[locale].url = typed.trim();
  query.value = '';
  void nextTick(() => document.getElementById(`source-url-${locale}`)?.focus());
});
</script>
