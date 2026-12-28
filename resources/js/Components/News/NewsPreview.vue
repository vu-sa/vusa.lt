<template>
  <PreviewPane
    entity-type="news"
    :eyebrow="$t('Naujiena')"
    :title="news.title || $t('Be pavadinimo')"
    :href="trashed ? undefined : editHref"
  >
    <template v-if="news.image" #media>
      <div class="size-20 overflow-hidden rounded-md border border-border bg-muted">
        <img :src="news.image" :alt="news.title" class="size-full object-cover" />
      </div>
    </template>

    <template #actions>
      <slot name="actions">
        <Button as-child variant="outline" voice="sentence" size="sm">
          <PreviewLink action :href="editHref">
            {{ entityText('edit', 'news') }}
          </PreviewLink>
        </Button>
        <Button v-if="publicUrl" as-child variant="outline" size="sm">
          <a :href="publicUrl" target="_blank" rel="noopener noreferrer">
            <ExternalLink aria-hidden="true" />
            {{ $t('Atidaryti viešąjį puslapį') }}
          </a>
        </Button>
      </slot>
    </template>

    <p v-if="summary" class="text-sm text-muted-foreground">
      {{ summary }}
    </p>

    <PreviewFacts>
      <PreviewFact :label="$t('Būsena')">
        <div data-slot="news-preview-status">
          <slot name="status">
            <StatusBadge :status="newsStatus(news)" />
          </slot>
        </div>
      </PreviewFact>
      <PreviewFact
        v-if="date ?? publishedAt"
        :label="publicationLabel"
        :value="date ?? publishedAt"
        tabular
      />
      <PreviewFact
        :label="$t('forms.fields.tenant')"
        :value="news.tenant_shortname ?? news.tenant_name"
      />
      <PreviewFact :label="$t('Kalba')" :value="news.lang === 'en' ? 'English' : 'Lietuvių'" />
    </PreviewFacts>
  </PreviewPane>
</template>

<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { PreviewFact, PreviewFacts, PreviewPane, StatusBadge } from '@/Components/Patterns';
import PreviewLink from '@/Components/Patterns/PreviewLink.vue';
import { Button } from '@/Components/ui/button';
import { resolveTenantSubdomain } from '@/Composables/useTenantSubdomain';
import { contentStatuses } from '@/Constants/statusIcons';
import { stripHtml } from '@/Search/admin/Utils/html';
import { newsStatus } from '@/Search/admin/Utils/newsStatus';
import type { NewsSearchResult } from '@/Search/core/types';
import { formatDateTime } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import { localizedRoute } from '@/Utils/LocalizedRoutes';

const props = defineProps<{
  news: NewsSearchResult;
  /** A trashed article has no editor to open. */
  trashed?: boolean;
  /** The trash shows when it was deleted instead. */
  dateLabel?: string;
  date?: string;
}>();

const editHref = computed(() => route('news.edit', props.news.id));
const publicationLabel = computed(
  () =>
    props.dateLabel ??
    $t(newsStatus(props.news) === contentStatuses.scheduled ? 'Suplanuota' : 'Paskelbta'),
);
const summary = computed(() => stripHtml(props.news.short));
// Search documents store Unix seconds.
const publishedAt = computed(() =>
  props.news.publish_time ? formatDateTime(props.news.publish_time * 1000) : null,
);

const publicUrl = computed(() => {
  if (
    props.trashed ||
    !props.news.permalink ||
    newsStatus(props.news) !== contentStatuses.published
  ) {
    return undefined;
  }

  return localizedRoute(
    'news',
    {
      subdomain: resolveTenantSubdomain(props.news.tenant_id),
      news: props.news.permalink,
    },
    props.news.lang ?? 'lt',
  );
});
</script>
