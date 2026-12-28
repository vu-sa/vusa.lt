<template>
  <div
    data-slot="calendar-nav"
    class="flex w-full items-center gap-1.5 border-b border-border/60 pb-2"
  >
    <NativeSelect
      size="sm"
      class="w-18 shrink-0"
      :model-value="month.year"
      :options="years"
      :aria-label="$t('Metai')"
      @update:model-value="(year) => show(Number(year), month.month)"
    />
    <NativeSelect
      size="sm"
      class="min-w-0 flex-1"
      :model-value="month.month"
      :options="months"
      :aria-label="$t('Mėnuo')"
      @update:model-value="(value) => show(month.year, Number(value))"
    />
    <slot />
  </div>
</template>

<script setup lang="ts">
import { CalendarDate, type DateValue } from '@internationalized/date';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { NativeSelect } from '@/Components/ui/native-select';

/** Year and month selects over a calendar; the slot takes its arrows, which belong to that calendar's root. */
const props = withDefaults(
  defineProps<{
    locale: string;
    yearRange?: [number, number];
  }>(),
  {
    yearRange: () => [1989, new Date().getFullYear() + 1],
  },
);

const month = defineModel<DateValue>({ required: true });

// 'long': Lithuanian short months are numbers ("09").
const months = computed(() =>
  Array.from({ length: 12 }, (_, index) => {
    const name = new Intl.DateTimeFormat(props.locale, { month: 'long', timeZone: 'UTC' }).format(
      new Date(Date.UTC(2020, index, 1)),
    );
    return {
      value: index + 1,
      label: name.charAt(0).toLocaleUpperCase(props.locale) + name.slice(1),
    };
  }),
);

// Widened to the shown year, so paging past the range never leaves the year select blank.
const years = computed(() => {
  const start = Math.min(props.yearRange[0], month.value.year);
  const end = Math.max(props.yearRange[1], month.value.year);
  return Array.from({ length: end - start + 1 }, (_, index) => ({
    value: end - index,
    label: String(end - index),
  }));
});

function show(year: number, monthNumber: number): void {
  month.value = new CalendarDate(year, monthNumber, 1);
}
</script>
