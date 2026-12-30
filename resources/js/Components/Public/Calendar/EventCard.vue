<template>
  <article class="group flex flex-col transition-colors" data-slot="event-card">
    <!-- 16:10 fixed-ratio image frame per v0 design -->
    <div class="relative aspect-[16/9] overflow-hidden border border-border bg-secondary">
      <component
        :is="useInertia ? Link : 'a'"
        :href="eventHref"
        tabindex="-1"
        aria-hidden="true"
        class="block size-full"
      >
        <img
          v-if="imageUrl && !imageLoadError"
          class="size-full object-cover transition-transform duration-400 group-hover:scale-103"
          :class="{ 'opacity-75': variant === 'past' }"
          :src="imageUrl"
          :srcset="mainImageSrcset"
          sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
          alt=""
          :style="{ objectPosition: event.main_image_focal_point ?? '50% 30%' }"
          :loading="eager ? 'eager' : 'lazy'"
          :fetchpriority="eager ? 'high' : undefined"
          @error="imageLoadError = true"
          @load="imageLoadError = false"
        />
        <div
          v-else
          class="flex size-full items-center justify-center bg-secondary text-muted-foreground/40"
        >
          <IFluentCalendarLtr24Regular class="size-10" />
        </div>
      </component>

      <!-- Date plate (top-left) -->
      <DatePlate
        v-if="eventDateObj"
        :date="eventDateObj"
        class="absolute top-0 left-0 border-r border-b border-brand"
      />

      <!-- Badges (top-right) -->
      <div
        v-if="showBadges && (eventTypeName || tenantShortname)"
        class="absolute top-0 right-0 flex max-w-[65%] flex-wrap justify-end"
      >
        <span
          v-if="eventTypeName"
          :class="[
            'border-b border-l border-border bg-background/90 px-2 py-0.5',
            'truncate text-2xs font-bold tracking-wider text-brand uppercase backdrop-blur-xs',
          ]"
        >
          {{ eventTypeName }}
        </span>
        <span
          v-if="tenantShortname"
          :class="[
            'border-b border-l border-border bg-background/90 px-2 py-0.5',
            'truncate text-2xs font-bold tracking-wider text-muted-foreground uppercase backdrop-blur-xs',
          ]"
        >
          {{ tenantShortname }}
        </span>
      </div>
    </div>

    <!-- Content -->
    <div class="flex flex-1 flex-col pt-4">
      <!-- Title -->
      <h2
        class="text-lg leading-snug font-bold text-pretty text-foreground transition-colors group-hover:text-brand"
      >
        <component :is="useInertia ? Link : 'a'" :href="eventHref">
          <SearchMatch v-if="titleMatch" :match="titleMatch" /><template v-else>
            {{ eventTitle }}
          </template>
        </component>
      </h2>

      <!-- Metadata -->
      <div class="mt-2 flex flex-col gap-1 text-sm text-muted-foreground">
        <span class="flex items-center gap-1.5">
          <IFluentCalendarLtr20Regular class="size-3.5 shrink-0 text-brand" />
          <EventDateLabel
            :start="eventDateObj"
            :end="eventEndDate"
            :label="formattedDateTime"
            :locale="page.props.app.locale"
            :date-only="event.is_all_day"
          />
        </span>

        <span v-if="event.is_remote" class="flex items-center gap-1.5">
          <IFluentGlobe20Regular class="size-3.5 shrink-0 text-brand" />
          <span>{{ $t('Nuotolinis renginys') }}</span>
        </span>
        <span v-else-if="eventLocation" class="flex min-w-0 items-center gap-1.5">
          <IFluentLocation16Regular class="size-3.5 shrink-0 text-brand" />
          <span class="truncate"
            ><SearchMatch :match="locationMatch" :title="eventLocation"
          /></span>
        </span>
      </div>

      <!-- Action -->
      <div class="mt-auto flex items-center justify-between gap-3 pt-4">
        <component
          :is="useInertia ? Link : 'a'"
          :href="eventHref"
          class="inline-flex items-center gap-1.5 text-xs font-bold tracking-wide text-foreground uppercase transition-colors group-hover:text-brand"
        >
          <span>{{ variant === 'past' ? $t('common.view') : $t('common.more') }}</span>
          <IFluentArrowUpRight20Regular class="size-4" />
        </component>
      </div>
    </div>
  </article>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ref, computed } from 'vue';
import IFluentArrowUpRight20Regular from '~icons/fluent/arrow-up-right-20-regular';
import IFluentCalendarLtr20Regular from '~icons/fluent/calendar-ltr-20-regular';
import IFluentCalendarLtr24Regular from '~icons/fluent/calendar-ltr-24-regular';
import IFluentGlobe20Regular from '~icons/fluent/globe-20-regular';
import IFluentLocation16Regular from '~icons/fluent/location-16-regular';

import DatePlate from '@/Components/Brand/DatePlate.vue';
import SearchMatch from '@/Components/ui/SearchMatch.vue';
import { highlightText, matchTitle, type SearchMatchDocument } from '@/Search/core/matches';
import { imageFromSearch } from '@/Types/media';
import type { ImageData } from '@/Types/media';
import { formatEventDateSpan, parseDate } from '@/Utils/dateTime';
import { getCalendarEvent2Route } from '@/Utils/Route';

import EventDateLabel from './EventDateLabel.vue';

interface CalendarEventLike extends SearchMatchDocument {
  id: number | string;
  title: string | string[] | Record<string, unknown>;
  date: string | number | Date;
  end_date?: string | number | Date | null;
  is_all_day?: boolean;
  is_remote?: boolean;
  location?: string | string[] | null;
  main_image_url?: string | null;
  main_image_media?: ImageData | null;
  main_image_focal_point?: string | null;
  facebook_url?: string | null;
  event_type?: { name: string } | null;
  event_type_name?: string | null;
  tenant?: { shortname: string } | null;
  tenant_shortname?: string | null;
  public_url?: string | null;
}

const page = usePage();

const props = withDefaults(
  defineProps<{
    event: CalendarEventLike | App.Entities.Calendar;
    variant?: 'upcoming' | 'past';
    showBadges?: boolean;
    inertia?: boolean;
    /** For the first card on a page: its photo is likely the largest thing on screen. */
    eager?: boolean;
  }>(),
  {
    variant: 'upcoming',

    showBadges: true,

    inertia: true,
  },
);

const imageLoadError = ref(false);

const eventTitle = computed(() => {
  const t = props.event.title;
  if (Array.isArray(t)) return t.join(' ');
  if (typeof t === 'string') return t;
  return String(t ?? '');
});

const eventLocation = computed(() => {
  const loc = props.event.location;
  if (!loc) return null;
  if (Array.isArray(loc)) return loc.join(' ');
  return String(loc);
});

const searchMatches = computed(() => props.event as SearchMatchDocument);
const titleMatch = computed(() =>
  matchTitle(eventTitle.value, searchMatches.value._searchTitleMatches),
);
const locationMatch = computed(() =>
  eventLocation.value
    ? highlightText(eventLocation.value, searchMatches.value._searchFieldMatches?.location)
    : undefined,
);

const eventTypeName = computed(() => {
  const ev = props.event as CalendarEventLike;
  return ev.event_type?.name ?? ev.event_type_name ?? null;
});

const tenantShortname = computed(() => {
  const ev = props.event as CalendarEventLike;
  return ev.tenant?.shortname ?? ev.tenant_shortname ?? null;
});

const eventHref = computed(() => getCalendarEvent2Route(props.event, page.props.app.locale));
const useInertia = computed(() => {
  if (!props.inertia || typeof window === 'undefined') return false;
  return new URL(eventHref.value, window.location.href).origin === window.location.origin;
});

const imageUrl = computed(() => {
  const ev = props.event as CalendarEventLike;
  return ev.main_image_url ?? null;
});

const mainImageSrcset = computed(
  () =>
    (
      (props.event as CalendarEventLike).main_image_media ??
      imageFromSearch(props.event as unknown as Record<string, unknown>, 'main_image')
    )?.srcset ?? undefined,
);

const normalizeDate = (value: CalendarEventLike['date'] | null | undefined) =>
  parseDate(typeof value === 'number' && value < 10000000000 ? value * 1000 : value);

const eventDateObj = computed(() => normalizeDate(props.event.date));
const eventEndDate = computed(() => normalizeDate(props.event.end_date));

const formattedDateTime = computed(() => {
  const span = formatEventDateSpan(eventDateObj.value, eventEndDate.value, {
    allDay: props.event.is_all_day,
    locale: page.props.app.locale,
  });

  return `${span.primary} · ${span.secondary}`;
});
</script>
