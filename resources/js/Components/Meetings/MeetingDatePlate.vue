<template>
  <div
    :class="['flex shrink-0 flex-col gap-1.5 text-center', navigation || time ? 'w-20 pointer-coarse:w-[5.625rem] sm:w-31 sm:pointer-coarse:w-32' : 'w-16']"
    data-slot="meeting-date-plate"
  >
    <!-- A box apart from the arrows, which belong to neither the date nor the clock. -->
    <time :datetime="date.toISOString()" class="flex h-16 items-center justify-center gap-1 border border-border bg-card pointer-coarse:gap-1.5 sm:gap-3 sm:pointer-coarse:gap-3">
      <!-- Month first, as Lithuanian dates are read ("RGS 24"). -->
      <span class="flex flex-col items-center justify-center">
        <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ month }}</span>
        <span class="mt-1 text-2xl font-semibold leading-none text-foreground">{{ day }}</span>
      </span>
      <span v-if="time" class="h-7 w-px bg-border" aria-hidden="true" />
      <span v-if="time" class="flex flex-col items-center justify-center" data-slot="meeting-date-plate-time">
        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke-linecap="round" aria-hidden="true">
          <circle cx="12" cy="12" r="11" class="stroke-muted-foreground/60" />
          <path v-for="angle in [0, 90, 180, 270]" :key="angle" d="M12 2.5v1.5" :transform="`rotate(${angle} 12 12)`" class="stroke-muted-foreground" />
          <path d="M12 12V7" stroke-width="2" :transform="`rotate(${hands.hour} 12 12)`" class="stroke-foreground" data-hand="hour" />
          <path d="M12 12V4.5" stroke-width="1.25" :transform="`rotate(${hands.minute} 12 12)`" class="stroke-brand" data-hand="minute" />
        </svg>
        <span class="mt-1 text-xs leading-4 font-semibold text-foreground tabular-nums">{{ time }}</span>
      </span>
    </time>

    <!-- Both halves stay, so ‹ and › never swap places at either end of the series. -->
    <div v-if="navigation" role="group" class="relative grid grid-cols-2 border border-border bg-card" :aria-label="$t('meetings.record.other_meetings')">
      <span v-if="navigation.previousHref && navigation.nextHref" class="absolute top-1/2 left-1/2 h-3.5 w-px -translate-y-1/2 bg-border" aria-hidden="true" />
      <template v-for="step in steps" :key="step.key">
        <Link v-if="step.href" :href="step.href" :class="STEP_CLASS" :title="step.description" :data-step="step.key">
          <ChevronLeft v-if="step.key === 'previous'" class="size-3.5 shrink-0" aria-hidden="true" />
          <span class="sr-only">{{ step.description }}</span>
          <span class="max-sm:hidden" aria-hidden="true">{{ step.label }}</span>
          <ChevronRight v-if="step.key === 'next'" class="size-3.5 shrink-0" aria-hidden="true" />
        </Link>
        <span v-else aria-hidden="true" />
      </template>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { ChevronLeft, ChevronRight } from '@lucide/vue';

import type { MeetingNavigation } from '@/Types/MeetingPage';
import { formatDate, formatDateWith, formatMonthAbbr, parseDate } from '@/Utils/dateTime';

const props = defineProps<{
  value: string;
  /** "14:00", drawn as a clock; an email decision has none. */
  time?: string | null;
  /** Turns the plate's foot into ‹ › to the institution's neighbouring meetings. */
  navigation?: MeetingNavigation | null;
}>();

const STEP_CLASS = [
  'flex h-8 items-center justify-center gap-0.5 text-xs text-muted-foreground tabular-nums transition-colors pointer-coarse:h-11',
  'hover:bg-foreground/[0.07] hover:text-foreground',
  'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring',
];

const date = computed(() => parseDate(props.value) ?? new Date(Number.NaN));
const day = computed(() => formatDateWith(date.value, { day: 'numeric' }));
const month = computed(() => formatMonthAbbr(date.value));

/** Read off the label, which is already Vilnius time. */
const hands = computed(() => {
  const [hour = 0, minute = 0] = (props.time ?? '').split(/\D/).map(Number);

  return { hour: (hour % 12) * 30 + minute / 2, minute: minute * 6 };
});

const describe = (name: string, value: string | null) => [
  name,
  value ? formatDate(value, { format: 'full', locale: getActiveLanguage() }) : null,
].filter(Boolean).join(': ');

const steps = computed(() => [
  {
    key: 'previous' as const,
    href: props.navigation?.previousHref,
    label: props.navigation?.previousLabel,
    description: describe($t('meetings.record.previous_meeting'), props.navigation?.previousDate ?? null),
  },
  {
    key: 'next' as const,
    href: props.navigation?.nextHref,
    label: props.navigation?.nextLabel,
    description: describe($t('meetings.record.next_meeting'), props.navigation?.nextDate ?? null),
  },
]);
</script>
