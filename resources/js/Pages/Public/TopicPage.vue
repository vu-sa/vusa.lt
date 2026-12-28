<template>
  <div class="topic-page">
    <PageTitleBand :title="topic.name">
      <template #breadcrumbs>
        <PublicBreadcrumbs variant="inline" />
      </template>
      <template v-if="hasHtmlText(topic.description)" #lead>
        <!-- v-html: sanitized on write (Tag::sanitizedHtmlTranslations) -->
        <div
          class="[&_a]:text-foreground [&_a]:underline [&_p]:m-0 [&_p+p]:mt-3"
          data-slot="topic-lead"
          v-html="topic.description"
        />
      </template>
    </PageTitleBand>

    <SectionBand v-if="pages.length > 0" divider="bottom" spacing="tight">
      <EyebrowLabel as="h2" class="mb-6 inline-flex items-center gap-1.5">
        <IFluentPage class="size-4" /> {{ $t('topics.pages_heading') }}
      </EyebrowLabel>

      <HairlineList as="ul">
        <HairlineRow
          v-for="pageItem in pages"
          :key="pageItem.id"
          as="li"
          :title="pageItem.title"
          :meta="pageItem.tenant_name ?? undefined"
          :href="pageItem.public_url ?? undefined"
        >
          <template #trailing>
            <IFluentChevronRight16Regular class="size-4" />
          </template>
        </HairlineRow>
      </HairlineList>
    </SectionBand>

    <SectionBand v-if="news.length > 0" divider="bottom" spacing="tight">
      <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <EyebrowLabel as="h2" class="inline-flex items-center gap-1.5">
          <IFluentNews class="size-4" /> {{ $t('topics.news_heading') }}
        </EyebrowLabel>
        <SmartLink
          :href="newsArchiveHref"
          prefetch
          class="inline-flex items-center gap-2 text-xs font-bold tracking-wide text-foreground uppercase transition-colors hover:text-brand"
        >
          {{ $t('Žiūrėti visas') }}
          <IFluentChevronRight16Regular class="size-4" />
        </SmartLink>
      </div>

      <ul class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="article in news" :key="article.id">
          <NewsCard :news="article" size="sm" show-excerpt class="h-full" />
        </li>
      </ul>
    </SectionBand>

    <SectionBand v-if="events.length > 0" spacing="tight">
      <EyebrowLabel as="h2" class="mb-6 inline-flex items-center gap-1.5">
        <IFluentCalendar class="size-4" /> {{ $t('topics.events_heading') }}
      </EyebrowLabel>

      <HairlineList as="ul">
        <li v-for="event in events" :key="event.id">
          <EventRow
            :title="event.title"
            :date="event.date"
            :end-date="event.end_date"
            :all-day="event.is_all_day"
            :location="event.location"
            :eyebrow="event.tenant_name"
            :href="event.public_url"
          />
        </li>
      </HairlineList>
    </SectionBand>

    <section
      v-if="pages.length === 0 && news.length === 0 && events.length === 0"
      class="mx-auto max-w-7xl px-5 py-8 sm:px-6 sm:py-12 lg:px-8"
    >
      <PublicEmptyState :title="$t('topics.empty')" />
    </section>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentCalendar from '~icons/fluent/calendar20-regular';
import IFluentChevronRight16Regular from '~icons/fluent/chevron-right-16-regular';
import IFluentPage from '~icons/fluent/document-text20-regular';
import IFluentNews from '~icons/fluent/news20-regular';

import EyebrowLabel from '@/Components/Brand/EyebrowLabel.vue';
import HairlineList from '@/Components/Public/Base/HairlineList.vue';
import HairlineRow from '@/Components/Public/Base/HairlineRow.vue';
import PageTitleBand from '@/Components/Public/Base/PageTitleBand.vue';
import PublicEmptyState from '@/Components/Public/Base/PublicEmptyState.vue';
import SectionBand from '@/Components/Public/Base/SectionBand.vue';
import EventRow from '@/Components/Public/Calendar/EventRow.vue';
import NewsCard from '@/Components/Public/News/NewsCard.vue';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import { usePageBreadcrumbs, BreadcrumbHelpers } from '@/Composables/useBreadcrumbsUnified';
import type { NewsItem } from '@/Types/contentParts';
import { LocaleEnum } from '@/Types/enums';
import { hasHtmlText } from '@/Utils/String';

interface TopicListItem {
  id: number;
  title: string;
  tenant_name: string | null;
  public_url: string | null;
}

interface TopicEventItem extends TopicListItem {
  date: string;
  end_date: string | null;
  is_all_day: boolean;
  location: string | null;
}

const props = defineProps<{
  topic: {
    id: number;
    name: string;
    description?: string | null;
    alias: string;
  };
  news: NewsItem[];
  pages: TopicListItem[];
  events: TopicEventItem[];
}>();

const page = usePage();
const locale = computed(() => (page.props.app.locale ?? LocaleEnum.LT) as LocaleEnum);
const subdomain = computed(() => page.props.tenant?.subdomain ?? 'www');

// Pre-filters the archive to this topic's tag. The `?tag=` param is read two different
// ways depending on where: NewsController::newsArchive() resolves the initial SSR list
// by alias, but the page hydrates to Typesense within moments (useNewsSearch's
// `parseUrlParams()` feeds the raw param straight into a `tag_names:=[...]` filter,
// and `tag_names` in the search index holds each tag's *name*, not its alias) — so the
// name is what has to survive past that hydration.
const newsArchiveHref = computed(() =>
  route('newsArchive', {
    lang: locale.value,
    subdomain: subdomain.value,
    tag: props.topic.name,
  }),
);

usePageBreadcrumbs(
  () => {
    return BreadcrumbHelpers.publicContent([
      BreadcrumbHelpers.createBreadcrumbItem(props.topic.name || $t('topics.pages_heading')),
    ]);
  },
  { placement: 'band' },
);
</script>
