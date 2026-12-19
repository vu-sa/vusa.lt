<template>
  <div v-if="groups.length" class="grid min-w-0 gap-8 xl:grid-cols-2" data-slot="site-content">
    <section v-for="group in groups" :key="group.kind" class="min-w-0">
      <h2 class="mb-3 text-lg font-semibold tracking-tight text-foreground">
        {{ group.title }}
      </h2>
      <ul class="flex snap-x snap-mandatory gap-4 overflow-x-auto pb-2 sm:grid sm:grid-cols-3">
        <li v-for="item in group.items" :key="item.key" class="min-w-0 basis-[72%] shrink-0 snap-start">
          <component
            :is="item.href ? 'a' : 'div'"
            :href="item.href ?? undefined"
            class="group block h-full rounded-sm focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring"
            :class="!group.hasPhotos && 'border border-border p-3'"
            :data-slot="group.kind === 'event' ? 'site-content-event' : 'site-content-news'"
          >
            <span
              class="flex items-center overflow-hidden"
              :class="group.hasPhotos ? 'aspect-[16/9] justify-center rounded-sm bg-foreground/5' : 'float-left mr-2'"
              data-slot="site-content-thumb"
            >
              <img
                v-if="item.image && !failedImages.has(item.key)"
                :src="item.image"
                alt=""
                loading="lazy"
                class="size-full object-cover motion-safe:transition-transform motion-safe:group-hover:scale-105"
                @error="failedImages.add(item.key)"
              >
              <component :is="group.icon" v-else :class="group.hasPhotos ? 'size-7 text-brand' : 'size-4 text-brand'" aria-hidden="true" />
            </span>
            <time class="block text-xs text-muted-foreground" :class="group.hasPhotos && 'mt-3'" :datetime="item.date">
              {{ formatNearDate(item.date, { thresholdDays: 30 }) }}
            </time>
            <span class="mt-1 block text-pretty text-sm font-medium text-foreground group-hover:underline">{{ item.title }}</span>
          </component>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { CalendarDays, Newspaper } from '@lucide/vue';
import { computed, reactive } from 'vue';

import { useDateFormatter } from '@/Composables/useDateFormatter';
import { safeHref } from '@/Utils/safeHref';

import type { HomeCalendarPreview, HomeNewsPreview } from './types';

const props = defineProps<{
  events: HomeCalendarPreview[];
  news: HomeNewsPreview[];
}>();

const { formatNearDate } = useDateFormatter();

const failedImages = reactive(new Set<string>());
const groups = computed(() => [
  {
    kind: 'event',
    title: $t('Renginiai'),
    icon: CalendarDays,
    items: props.events.map(event => ({
      key: `event:${event.id}`,
      title: event.title,
      date: event.date,
      image: event.image,
      href: safeHref(event.public_url ?? undefined),
    })),
  },
  {
    kind: 'news',
    title: $t('Naujienos'),
    icon: Newspaper,
    items: props.news.map(item => ({
      key: `news:${item.id}`,
      title: item.title,
      date: item.publish_time,
      image: item.image,
      href: safeHref(item.public_url ?? undefined),
    })),
  },
].filter(group => group.items.length).map(group => ({
  ...group,
  hasPhotos: group.items.some(item => item.image && !failedImages.has(item.key)),
})));
</script>
