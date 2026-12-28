<template>
  <time
    :datetime="date"
    class="flex w-10 shrink-0 flex-col items-center justify-center border-r border-border pr-3 text-center"
    data-slot="row-date"
  >
    <span class="mb-0.5 text-2xs leading-none font-semibold text-brand uppercase">{{
      formatMonthAbbr(date)
    }}</span>
    <span class="text-lg leading-none font-semibold tabular-nums">{{
      formatDateWith(date, { day: '2-digit' })
    }}</span>
  </time>
</template>

<script setup lang="ts">
import { useDateFormatter } from '@/Composables/useDateFormatter';

/** The month and day that lead a dated row: upcoming meetings and public events. */
defineProps<{ date: string }>();

const { formatDateWith, formatMonthAbbr } = useDateFormatter();
</script>
