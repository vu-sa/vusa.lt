<template>
  <div
    :class="['flex shrink-0 flex-col border border-border bg-card text-center', navigation ? 'w-18 pointer-coarse:w-[5.625rem] sm:w-29 sm:pointer-coarse:w-32' : 'w-16']"
    data-slot="meeting-date-plate"
  >
    <time :datetime="date.toISOString()" class="flex h-[3.875rem] flex-col items-center justify-center">
      <!-- Month first, as Lithuanian dates are read ("RGS 24"). -->
      <span class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ month }}</span>
      <span class="mt-1 text-2xl font-semibold leading-none text-foreground">{{ day }}</span>
    </time>

    <!-- Both halves stay, so ‹ and › never swap places at either end of the series. -->
    <div v-if="navigation" role="group" class="grid grid-cols-2 divide-x divide-border border-t border-border" :aria-label="$t('meetings.record.other_meetings')">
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
