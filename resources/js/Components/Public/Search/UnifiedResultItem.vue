<template>
  <HairlineRow
    as="li"
    :href
    :target="isExternal ? '_blank' : undefined"
    :rel="isExternal ? 'noopener' : undefined"
    :title
    :meta="metaText"
  >
    <template #leading>
      <div class="flex size-9 items-center justify-center overflow-hidden bg-secondary">
        <img
          v-if="thumbnailUrl && !imageFailed"
          :src="thumbnailUrl"
          alt=""
          class="size-full object-cover"
          @error="imageFailed = true"
        />
        <component :is="icon" v-else class="size-4 text-muted-foreground" />
      </div>
    </template>

    <SearchMatch :match="titleMatch" :title />

    <template #meta>
      <!-- A search excerpt stands in for the subtitle, so the row never grows a line. -->
      <template v-if="subtitle || subtitleMatch">
        <span v-if="foundInText" class="font-medium text-foreground"
          >{{ $t('search.document_found_in_text') }}:
        </span>
        <SearchMatch :match="subtitleMatch" :title="subtitle" /><template v-if="formattedDate">
          ·
        </template> </template
      ><time v-if="formattedDate" :datetime="isoDate">{{ formattedDate }}</time>
    </template>

    <template #trailing>
      <component
        :is="isExternal ? IFluentArrowUpRight16Regular : IFluentArrowRight16Regular"
        class="size-4 text-muted-foreground/60 transition-colors group-hover:text-brand"
      />
    </template>
  </HairlineRow>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, type Component } from 'vue';
import IFluentArrowRight16Regular from '~icons/fluent/arrow-right-16-regular';
import IFluentArrowUpRight16Regular from '~icons/fluent/arrow-up-right-16-regular';

import HairlineRow from '@/Components/Public/Base/HairlineRow.vue';
import SearchMatch from '@/Components/ui/SearchMatch.vue';
import { getDocumentTargetUrl, type DocumentDisplayItem } from '@/Composables/useDocumentDisplay';
import type { SearchCollectionId } from '@/Composables/usePublicMultiSearch';
import {
  descriptionMatch,
  fileTextMatch,
  highlightText,
  matchTitle,
  type SearchMatchDocument,
} from '@/Search/core/matches';
import { formatDate, formatDateWith, parseDate } from '@/Utils/dateTime';
import { stripHtml } from '@/Utils/html';
import { localizedRoute } from '@/Utils/LocalizedRoutes';

interface Props {
  collection: SearchCollectionId;
  // oxlint-disable-next-line typescript/no-explicit-any -- every collection has its own fields
  doc: Record<string, any>;
  icon: Component;
}

const props = defineProps<Props>();

const page = usePage();

const locale = computed(() => (page.props.app as { locale?: string })?.locale || 'lt');
const subdomain = computed(() => (page.props.tenant as { subdomain?: string })?.subdomain ?? 'www');
const appUrl = computed(() => (page.props.app as { url?: string })?.url || '');

// -- Title (locale-aware) -----------------------------------------------------

const title = computed(() => {
  const { doc } = props;
  switch (props.collection) {
    case 'institutions':
      return doc.name_lt || doc.name_en || doc.short_name_lt || doc.short_name_en || '';
    case 'calendar':
      return doc.title_lt || doc.title_en || doc.title || '';
    default:
      return doc.title || doc.name || '';
  }
});

// -- Subtitle (snippet / type label) -----------------------------------------

const subtitle = computed(() => {
  const { doc } = props;
  let text: string;
  switch (props.collection) {
    case 'news':
      text = doc.short || doc.summary || '';
      break;
    case 'documents':
      text = doc.summary || '';
      break;
    case 'institutions':
      // Not the alias/slug — it reads as noise, not helpful context, next to the name.
      return (
        (locale.value === 'en' ? doc.type_titles_en : doc.type_titles_lt)?.[0] ||
        doc.type_titles_lt?.[0] ||
        ''
      );
    case 'meetings':
      return doc.institution_name_lt || doc.institution_name_en || '';
    case 'pages':
      text = doc.meta_description || doc.category_name || '';
      break;
    default:
      return '';
  }
  return stripHtml(text);
});

// -- Thumbnail (news only — the only public collection with indexed images) --

const imageFailed = ref(false);
const thumbnailUrl = computed<string | null>(() => {
  if (props.collection !== 'news') return null;
  const { image } = props.doc;
  if (!image || typeof image !== 'string') return null;
  return image.startsWith('http') ? image : `${appUrl.value}/uploads/${image}`;
});

// -- Date --------------------------------------------------------------------

const timestamp = computed<number | null>(() => {
  const { doc } = props;
  const raw = doc.start_time ?? doc.document_date ?? doc.publish_time ?? doc.date;
  if (!raw) return null;
  return typeof raw === 'number' ? raw : null;
});

const date = computed(() => (timestamp.value === null ? null : parseDate(timestamp.value * 1000)));
const isoDate = computed(() =>
  props.collection === 'calendar' || props.collection === 'news'
    ? date.value?.toISOString()
    : formatDate(date.value),
);

const formattedDate = computed(() => {
  return formatDateWith(
    date.value,
    { year: 'numeric', month: 'short', day: 'numeric' },
    {
      locale: locale.value === 'en' ? 'en-GB' : 'lt-LT',
    },
  );
});

const metaText = computed(() => [subtitle.value, formattedDate.value].filter(Boolean).join(' · '));

const titleMatch = computed(() =>
  matchTitle(title.value, (props.doc as SearchMatchDocument)._searchTitleMatches),
);

/** The field each collection's subtitle comes from; prose fields may be replaced by a body excerpt. */
const subtitleField: Partial<Record<SearchCollectionId, { field: string; prose: boolean }>> = {
  news: { field: 'short', prose: true },
  documents: { field: 'summary', prose: true },
  pages: { field: 'meta_description', prose: true },
  meetings: { field: 'institution_name_lt', prose: false },
};

const subtitleMatch = computed(() => {
  const source = subtitleField[props.collection];
  const doc = props.doc as SearchMatchDocument;
  if (!source) return undefined;
  if (props.collection === 'documents')
    return descriptionMatch(doc, source.field) ?? fileTextMatch(doc);

  return source.prose
    ? descriptionMatch(doc, source.field)
    : highlightText(subtitle.value, doc._searchFieldMatches?.[source.field]);
});

/** A document's file text is not on the page it links from, so say where the excerpt comes from. */
const foundInText = computed(
  () => props.collection === 'documents' && subtitleMatch.value?.field === 'body',
);

// -- URL / routing -----------------------------------------------------------

const isExternal = computed(() => props.collection === 'documents');

const href = computed(() => {
  const { doc } = props;
  const base = { lang: locale.value, subdomain: subdomain.value };

  try {
    switch (props.collection) {
      case 'meetings':
        return route('publicMeetings.show', {
          meeting: doc.id,
          ...(subdomain.value ? { subdomain: subdomain.value } : {}),
        });
      case 'documents':
        return getDocumentTargetUrl(doc as DocumentDisplayItem) || '#';
      case 'institutions':
        if (doc.alias) {
          return route('contacts.alias', { ...base, institution: doc.alias });
        }
        return route('contacts.institution', { ...base, institution: doc.id });
      case 'news':
        return (
          (doc.public_url as string | undefined) ||
          localizedRoute(
            'news',
            { subdomain: base.subdomain, news: doc.permalink },
            (doc.lang as string | undefined) || base.lang,
          )
        );
      case 'pages':
        return (
          (doc.public_url as string | undefined) ||
          route('page', {
            ...base,
            lang: (doc.lang as string | undefined) || base.lang,
            permalink: doc.permalink,
          })
        );
      case 'calendar':
        return (
          (doc.public_url as string | undefined) ||
          route('calendar.event', { ...base, calendar: doc.id })
        );
      default:
        return '#';
    }
  } catch {
    return '#';
  }
});
</script>
