<template>
  <div class="@container/event-row" data-slot="event-row">
    <SmartLink
      :href
      class="group -mx-4 flex items-center gap-4 px-4 py-5 transition-colors hover:bg-foreground/[0.05] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring @xl/event-row:gap-6"
    >
      <DatePlate :date />

      <div class="min-w-0 flex-1">
        <p v-if="eyebrow" class="mb-1 text-2xs font-bold tracking-[0.18em] text-brand uppercase">
          {{ eyebrow }}
        </p>
        <h3
          class="leading-snug font-bold text-pretty text-foreground transition-colors group-hover:text-brand"
        >
          {{ title }}
        </h3>
        <div
          class="mt-1.5 flex flex-col gap-1 text-sm text-muted-foreground @xl/event-row:flex-row @xl/event-row:items-center @xl/event-row:gap-4"
        >
          <span class="flex shrink-0 items-center gap-1.5">
            <IFluentCalendarLtr20Regular class="size-3.5 shrink-0" aria-hidden="true" />
            <EventDateLabel
              :start="date"
              :end="endDate"
              :label="dateLabel"
              :locale="page.props.app?.locale"
              date-only
            />
          </span>
          <span v-if="location" class="flex min-w-0 items-center gap-1.5">
            <IFluentLocation20Regular class="size-3.5 shrink-0" aria-hidden="true" />
            <span class="truncate">{{ location }}</span>
          </span>
        </div>
      </div>

      <IFluentArrowRight16Regular
        class="hidden size-5 shrink-0 text-muted-foreground transition-transform group-hover:translate-x-1 group-hover:text-brand @xl/event-row:block"
        aria-hidden="true"
      />
    </SmartLink>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import IFluentArrowRight16Regular from '~icons/fluent/arrow-right-16-regular';
import IFluentCalendarLtr20Regular from '~icons/fluent/calendar-ltr-20-regular';
import IFluentLocation20Regular from '~icons/fluent/location-20-regular';

import DatePlate from '@/Components/Brand/DatePlate.vue';
import SmartLink from '@/Components/Public/SmartLink.vue';
import { formatEventDateSpan } from '@/Utils/dateTime';

import EventDateLabel from './EventDateLabel.vue';

/** One event in a public list. Put it in a `HairlineList`, which draws the lines between rows. */
const props = defineProps<{
  title: string;
  date: string;
  endDate?: string | null;
  allDay?: boolean;
  location?: string | null;
  /** The event's type or its unit. */
  eyebrow?: string | null;
  href?: string | null;
}>();

const page = usePage();

const dateLabel = computed(
  () =>
    formatEventDateSpan(props.date, props.endDate, {
      allDay: props.allDay,
      locale: page.props.app?.locale ?? 'lt',
    }).primary,
);
</script>
