<template>
  <div
    :class="['flex shrink-0 flex-col gap-1.5 text-center', navigation || time ? 'w-20 pointer-coarse:w-[5.875rem] sm:w-28 sm:pointer-coarse:w-28' : 'w-16']"
    data-slot="meeting-date-plate"
  >
    <time :datetime="date.toISOString()" :class="['relative grid h-16 border border-border bg-card', time && 'grid-cols-2']">
      <!-- Month first, as Lithuanian dates are read ("RGS 24"). -->
      <span class="flex flex-col items-center justify-center">
        <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ month }}</span>
        <span class="mt-1 text-2xl font-semibold leading-none text-foreground">{{ day }}</span>
      </span>
      <span v-if="time" class="absolute top-1/2 left-1/2 h-7 w-px -translate-1/2 bg-border" aria-hidden="true" />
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

    <!-- Both places stay, so ‹ and › never swap at either end of the series. -->
    <TooltipProvider v-if="navigation" :delay-duration="150">
      <div role="group" class="grid grid-cols-2 gap-1.5" :aria-label="$t('meetings.record.other_meetings')">
        <template v-for="step in steps" :key="step.key">
          <Tooltip v-if="step.href">
            <TooltipTrigger as-child>
              <Link :href="step.href" :class="STEP_CLASS" :data-step="step.key">
                <component :is="step.icon" class="size-4 shrink-0" aria-hidden="true" />
                <span class="sr-only">{{ step.description }}</span>
              </Link>
            </TooltipTrigger>
            <TooltipContent side="bottom">
              {{ step.description }}
            </TooltipContent>
          </Tooltip>
          <span v-else aria-hidden="true" />
        </template>
      </div>
    </TooltipProvider>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { ChevronLeft, ChevronRight } from '@lucide/vue';

import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/Components/ui/tooltip';
import { LocaleEnum } from '@/Types/enums';
import type { MeetingNavigation } from '@/Types/MeetingPage';
import { formatDateWith, formatMonthAbbr, parseDate } from '@/Utils/dateTime';
import { formatMeetingDateTime } from '@/Utils/MeetingDisplay';

const props = defineProps<{
  value: string;
  /** "14:00", drawn as a clock; an email decision has none. */
  time?: string | null;
  /** Adds ‹ › to the institution's neighbouring meetings. */
  navigation?: MeetingNavigation | null;
}>();

const STEP_CLASS = [
  'flex h-8 items-center justify-center rounded-md border border-border text-muted-foreground transition-colors pointer-coarse:h-11',
  'hover:bg-foreground/[0.07] hover:text-foreground',
  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
];

const date = computed(() => parseDate(props.value) ?? new Date(Number.NaN));
const day = computed(() => formatDateWith(date.value, { day: 'numeric' }));
const month = computed(() => formatMonthAbbr(date.value));

/** Read off the label, which is already Vilnius time. */
const hands = computed(() => {
  const [hour = 0, minute = 0] = (props.time ?? '').split(/\D/).map(Number);

  return { hour: (hour % 12) * 30 + minute / 2, minute: minute * 6 };
});

/** An email decision's hour is only a deadline marker, so its type decides whether one is shown. */
const describe = (name: string, startTime?: string | null, type?: string | null) => (startTime
  ? `${name}: ${formatMeetingDateTime({ start_time: startTime, type }, undefined, getActiveLanguage() === 'en' ? LocaleEnum.EN : LocaleEnum.LT)}`
  : name);

const steps = computed(() => [
  {
    key: 'previous',
    icon: ChevronLeft,
    href: props.navigation?.previousHref,
    description: describe($t('meetings.record.previous_meeting'), props.navigation?.previousDate, props.navigation?.previousType),
  },
  {
    key: 'next',
    icon: ChevronRight,
    href: props.navigation?.nextHref,
    description: describe($t('meetings.record.next_meeting'), props.navigation?.nextDate, props.navigation?.nextType),
  },
]);
</script>
