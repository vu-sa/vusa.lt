<template>
  <div
    v-if="events.length || newsRows.length"
    class="grid min-w-0 gap-8"
    :class="{ 'lg:grid-cols-2': events.length > 0 && newsRows.length > 0 }"
    data-slot="site-content"
  >
    <!-- Native links throughout: these open the public site, outside the admin's Inertia app. -->
    <OverviewSection v-if="events.length" :title="$t('Renginiai')" class="min-w-0">
      <CollectionRowList
        :items="events"
        frame="panel"
        :item-key="(event) => event.id"
        :row-hover="(event) => Boolean(event.public_url)"
      >
        <template #default="{ item: event }">
          <component
            :is="linkFor(event.public_url) ? 'a' : 'div'"
            :href="linkFor(event.public_url)"
            :class="cn(ROW_LINK_CLASS, 'items-center gap-4')"
            data-slot="site-content-event"
          >
            <RowDate :date="event.date" />
            <span class="min-w-0 flex-1">
              <span :class="[ROW_TITLE_CLASS, 'line-clamp-2 text-pretty']">{{ event.title }}</span>
              <span
                :class="[ROW_SUB_CLASS, 'mt-0.5 block tabular-nums']"
                data-slot="site-content-event-when"
                >{{ eventWhen(event) }}</span
              >
            </span>
          </component>
        </template>
      </CollectionRowList>
    </OverviewSection>

    <OverviewSection v-if="newsRows.length" :title="$t('Naujienos')" class="min-w-0">
      <CollectionRowList
        :items="newsRows"
        frame="panel"
        :item-key="(article) => article.id"
        :row-hover="(article) => Boolean(article.public_url)"
      >
        <template #default="{ item: article }">
          <component
            :is="linkFor(article.public_url) ? 'a' : 'div'"
            :href="linkFor(article.public_url)"
            :class="
              cn(
                ROW_LINK_CLASS,
                article.isLead
                  ? 'flex-col gap-3 sm:flex-row sm:gap-4'
                  : 'items-baseline justify-between gap-4',
              )
            "
            :data-lead="article.isLead || undefined"
            data-slot="site-content-news"
          >
            <span
              v-if="article.isLead"
              class="block aspect-video w-full shrink-0 overflow-hidden rounded-md bg-secondary sm:w-1/2"
            >
              <MediaImage
                :image="article.image"
                sizes="(min-width: 1024px) 18rem, (min-width: 640px) 50vw, 100vw"
                alt=""
                class="size-full object-cover"
                @error="leadImageFailed = true"
              />
            </span>
            <span :class="article.isLead ? 'flex min-w-0 flex-1 flex-col gap-1.5' : 'contents'">
              <span
                :class="[
                  'min-w-0 font-medium text-pretty text-foreground',
                  article.isLead
                    ? 'line-clamp-4 text-lg leading-snug'
                    : 'line-clamp-2 flex-1 text-[0.9375rem]',
                ]"
                >{{ article.title }}</span
              >
              <time class="shrink-0 text-xs text-muted-foreground" :datetime="article.publish_time">
                {{ formatNearDate(article.publish_time, { thresholdDays: 30 }) }}
              </time>
            </span>
          </component>
        </template>
      </CollectionRowList>
    </OverviewSection>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { MediaImage } from '@/Components/Brand';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS, ROW_SUB_CLASS, ROW_TITLE_CLASS } from '@/Components/Collection/rowList';
import OverviewSection from '@/Components/Patterns/OverviewSection.vue';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { formatEventDateSpan, isSameDay } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';
import { cn } from '@/Utils/Shadcn/utils';

import RowDate from './RowDate.vue';
import type { HomeCalendarPreview, HomeNewsPreview } from './types';

const props = defineProps<{
  events: HomeCalendarPreview[];
  news: HomeNewsPreview[];
}>();

const { formatNearDate, locale } = useDateFormatter();

const linkFor = (url: string | null) => safeHref(url ?? undefined);

const leadImageFailed = ref(false);

// Only the newest article leads, and only with a photo; without one it is a row like the rest.
const newsRows = computed(() =>
  props.news.map((article, index) => ({
    ...article,
    isLead: index === 0 && article.image !== null && !leadImageFailed.value,
  })),
);

/** The date block carries the first day, so one-day events add only the time. */
const eventWhen = (event: HomeCalendarPreview) => {
  const span = formatEventDateSpan(event.date, event.end_date, {
    allDay: event.is_all_day,
    locale: locale.value,
  });
  const isMultiDay = event.end_date !== null && !isSameDay(event.date, event.end_date);

  return isMultiDay ? span.primary : span.secondary;
};
</script>
