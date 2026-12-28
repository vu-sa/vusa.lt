<template>
  <div
    :class="
      cn(
        'flex shrink-0 flex-col items-center justify-center border-b-2 border-brand bg-background/90 leading-none backdrop-blur-sm',
        SIZE_CLASS[size].plate,
        props.class,
      )
    "
    data-slot="date-plate"
  >
    <span :class="['font-bold text-muted-foreground uppercase', SIZE_CLASS[size].month]">
      {{ monthLabel }}
    </span>
    <span :class="['font-bold text-foreground tabular-nums', SIZE_CLASS[size].day]">{{
      dayLabel
    }}</span>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import type { HTMLAttributes } from 'vue';
import { computed } from 'vue';

import { formatDateWith, formatMonthAbbr } from '@/Utils/dateTime';
import { cn } from '@/Utils/Shadcn/utils';

/**
 * The square day/month plate of a public event or meeting, on a photograph or in a list.
 * `Patterns/DateBadge` is its admin counterpart.
 */
const props = withDefaults(
  defineProps<{
    /** ISO string (what the API returns) or an already-parsed Date. */
    date: string | Date;
    /** `sm` inside a card, `default` in rows and on card photos, `lg` in a page's hero. */
    size?: 'sm' | 'default' | 'lg';
    class?: HTMLAttributes['class'];
  }>(),
  {
    size: 'default',
    class: undefined,
  },
);

const SIZE_CLASS = {
  sm: { plate: 'w-12 px-1.5 py-1.5', month: 'text-2xs tracking-wider', day: 'mt-0.5 text-base' },
  default: { plate: 'w-16 px-2 py-2', month: 'text-2xs tracking-[0.16em]', day: 'mt-0.5 text-xl' },
  lg: {
    plate: 'min-w-24 px-5 py-3',
    month: 'text-xs tracking-[0.18em]',
    day: 'mt-1.5 text-4xl lg:text-5xl',
  },
};

const page = usePage();
const locale = computed(() => page.props.app?.locale ?? 'lt');

const dayLabel = computed(() =>
  formatDateWith(props.date, { day: '2-digit' }, { locale: locale.value }),
);

/** Month sits above the day, as on the printed key visuals. */
const monthLabel = computed(() => formatMonthAbbr(props.date, { locale: locale.value }));
</script>
