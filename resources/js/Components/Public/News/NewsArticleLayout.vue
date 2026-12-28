<template>
  <div>
    <article :class="['relative', className]" data-slot="news-article">
      <!-- ── Title band ───────────────────────────────────────────────────────────────────────
           The masthead the article emerges from: warm tint on light, the near-black `--ink` slab on
           dark (see `.band-masthead`). -->
      <header class="band-masthead border-b border-border">
        <div class="mx-auto max-w-3xl px-5 py-12 sm:px-6 lg:py-16">
          <PublicBreadcrumbs v-if="showBreadcrumbs" variant="inline" class="mb-8" />

          <div class="border-l-2 border-brand pl-5 sm:pl-7">
            <h1 class="u-display text-3xl text-pretty sm:text-4xl">
              {{ article.title }}
            </h1>
          </div>

          <div
            class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-3 pl-5 text-xs font-medium text-muted-foreground sm:pl-7"
          >
            <span v-if="article.tenant" class="flex items-center gap-1.5">
              <IFluentOrganization16Regular class="size-3.5 text-brand" aria-hidden="true" />
              {{ article.tenant }}
            </span>
            <span v-if="article.publish_time" class="flex items-center gap-1.5">
              <IFluentCalendarLtr16Regular class="size-3.5 text-brand" aria-hidden="true" />
              <time :datetime="isoPublishTime">{{ publishedOn }}</time>
            </span>
            <span v-if="article.reading_time" class="flex items-center gap-1.5">
              <IFluentClock24Regular class="size-3.5 text-brand" aria-hidden="true" />
              {{ $t('news.reading_time', { minutes: String(article.reading_time) }) }}
            </span>

            <!-- The design has no per-article language switch; this is built in its idiom rather
                 than bolted on — the same hairline box the header's utility controls use, sitting
                 with the other article metadata because that is what it is. -->
            <Link
              v-if="otherLangURL"
              :href="otherLangURL"
              class="inline-flex items-center gap-2 border border-border px-2.5 py-1 transition-colors hover:border-brand hover:text-brand sm:-my-[5px]"
            >
              <LocaleFlag :locale="otherLocale" />
              <span>{{ $t('news.read_in_other_language') }}</span>
            </Link>
          </div>

          <!-- Tags are ours too, and they are links: the old markup used <button> + router.visit,
               which cannot be middle-clicked, opened in a tab, or followed by a crawler. -->
          <ul v-if="tags.length > 0" class="mt-5 flex flex-wrap gap-2 pl-5 sm:pl-7">
            <li v-for="tag in tags" :key="tag.id">
              <TagChip :label="tag.name" :href="tag.href" variant="muted" />
            </li>
          </ul>
        </div>
      </header>

      <!-- ── Hero image ───────────────────────────────────────────────────────────────────────
           Deliberately wider than the reading measure and pulled up so it straddles the band's
           bottom edge — the one element that ties the masthead to the article below it. Full
           colour: the grayscale treatment is for photography sitting *behind* type. -->
      <figure v-if="article.image" class="mx-auto max-w-4xl px-5 sm:px-6">
        <MediaFrame
          as="div"
          :image="article.image_media"
          :src="article.image as string"
          sizes="(min-width: 896px) 848px, (min-width: 640px) calc(100vw - 48px), calc(100vw - 40px)"
          :alt="article.title"
          ratio="16/9"
          eager
          class="sm:-mt-8 sm:aspect-[2/1]"
          :style="{ viewTransitionName: `news-image-${article.id}` }"
        />
        <figcaption
          v-if="article.image_media?.author ?? article.image_author"
          class="mt-2 text-right text-xs text-muted-foreground"
        >
          {{ article.image_media?.author ?? article.image_author }}
        </figcaption>
      </figure>

      <!-- ── Body ─────────────────────────────────────────────────────────────────────────── -->
      <div class="mx-auto max-w-3xl px-5 py-12 sm:px-6 lg:py-16">
        <ReadingSizeControl>
          <!-- v-html: sanitized on write (News short mutator) -->
          <div v-if="article.short" class="rc-lead" v-html="article.short" />

          <HighlightsCallout
            v-if="article.highlights?.length"
            class="my-8"
            :highlights="article.highlights as string[]"
          />

          <!-- A nested canvas, not a `.wrapper` child, so its gutter/wide steps are zeroed out:
               the width here is already bounded by the column above. -->
          <div
            class="rc-canvas mt-8 text-base md:text-[1.0625rem]"
            style="
              --rc-measure: 45rem;
              --rc-gutter: 0px;
              --rc-wide-step: 0px;
              --rc-content-step: 0px;
            "
          >
            <slot />
          </div>
        </ReadingSizeControl>

        <div
          class="mt-12 flex flex-wrap items-center justify-between gap-4 border-t border-border pt-6"
        >
          <SmartLink
            :href="archiveHref"
            prefetch
            class="inline-flex items-center gap-2 text-xs font-bold tracking-wide text-foreground uppercase transition-colors hover:text-brand"
          >
            <IFluentArrowLeft16Regular class="size-4" />
            {{ $t('news.all_news') }}
          </SmartLink>
          <ShareButton :title="article.title" />
        </div>
      </div>
    </article>

    <!-- ── Related ──────────────────────────────────────────────────────────────────────── -->
    <section v-if="relatedArticles.length > 0" class="border-t border-border bg-secondary/40">
      <div class="mx-auto max-w-7xl px-5 py-10 sm:px-6 sm:py-12 lg:px-8 lg:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-border pb-5">
          <div>
            <EyebrowLabel>{{ $t('news.read_on') }}</EyebrowLabel>
            <h2 class="u-display mt-2 text-2xl text-foreground sm:text-3xl">
              {{ $t('news.other_news') }}
            </h2>
          </div>
          <SmartLink
            :href="archiveHref"
            prefetch
            class="inline-flex items-center gap-2 text-xs font-bold tracking-wide text-foreground uppercase transition-colors hover:text-brand"
          >
            {{ $t('Žiūrėti visas') }}
            <IFluentArrowUpRight16Regular class="size-4" />
          </SmartLink>
        </div>

        <ul class="grid gap-x-8 gap-y-10 pt-10 sm:grid-cols-2 lg:grid-cols-3">
          <li v-for="related in relatedArticles" :key="related.id">
            <NewsCard :news="related" class="h-full" />
          </li>
        </ul>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';
import IFluentArrowLeft16Regular from '~icons/fluent/arrow-left-16-regular';
import IFluentArrowUpRight16Regular from '~icons/fluent/arrow-up-right-16-regular';
import IFluentCalendarLtr16Regular from '~icons/fluent/calendar-ltr-16-regular';
import IFluentClock24Regular from '~icons/fluent/clock-24-regular';
import IFluentOrganization16Regular from '~icons/fluent/organization-16-regular';

import {
  EyebrowLabel,
  MediaFrame,
  ReadingSizeControl,
  ShareButton,
  TagChip,
} from '@/Components/Public/Base';
import PublicBreadcrumbs from '@/Components/Public/PublicBreadcrumbs.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import LocaleFlag from '@/Components/Shared/LocaleFlag.vue';
import { providePageHeading } from '@/Composables/usePageHeading';
import type { ImageData } from '@/Types/media';
import { formatDate, parseDate } from '@/Utils/dateTime';

import HighlightsCallout from '../HighlightsCallout.vue';
import NewsCard from './NewsCard.vue';

interface Article {
  id: number;
  title: string;
  tenant: string;
  publish_time: string | null;
  reading_time: number;
  image: string | null;
  image_media: ImageData | null;
  image_author: string | null;
  short: string;
  highlights: unknown[] | Record<string, unknown> | null;
  tags: { id: number; name: string; alias: string }[];
}

interface RelatedArticle {
  id: number;
  title: string;
  short: string;
  lang: string;
  image: string | null;
  image_media: ImageData | null;
  permalink: string | null;
  publish_time: string | null;
  url: string;
}

providePageHeading();

const props = withDefaults(
  defineProps<{
    article: Article;
    otherLangURL?: string;
    locale?: string;
    /** Author-controlled (Advanced Settings in NewsForm) — the band still renders, just untrailed. */
    showBreadcrumbs?: boolean;
    relatedArticles?: RelatedArticle[];
    className?: string;
  }>(),
  {
    otherLangURL: undefined,
    locale: 'lt',
    showBreadcrumbs: true,
    relatedArticles: () => [],
    className: undefined,
  },
);

const page = usePage();

const subdomain = computed(() => page.props.tenant?.subdomain ?? 'www');

const otherLocale = computed(() => (props.locale === 'lt' ? 'en' : 'lt'));

const isoPublishTime = computed(() => parseDate(props.article.publish_time)?.toISOString());

const publishedOn = computed(() =>
  props.article.publish_time
    ? formatDate(props.article.publish_time, { format: 'full', locale: props.locale })
    : '',
);

const archiveHref = computed(() =>
  route('newsArchive', {
    subdomain: subdomain.value,
    lang: props.locale,
  }),
);

// Keep translation-object support for callers outside the public article page.
function tagName(tag: { name: unknown }): string {
  if (typeof tag.name === 'string') return tag.name;

  if (tag.name && typeof tag.name === 'object' && !Array.isArray(tag.name)) {
    const names = tag.name as Record<string, string>;

    return names[props.locale] ?? names.lt ?? names.en ?? '';
  }

  return '';
}

const tags = computed(() =>
  (props.article.tags ?? [])
    .filter((tag) => tag.alias)
    .map((tag) => ({
      id: tag.id,
      name: tagName(tag),
      href: route('newsArchive', {
        lang: props.locale,
        subdomain: subdomain.value,
        tag: tag.alias,
      }),
    })),
);
</script>
