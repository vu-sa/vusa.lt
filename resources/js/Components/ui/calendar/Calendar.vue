<template>
  <CalendarRoot
    v-slot="{ grid, weekDays }"
    data-slot="calendar"
    :class="cn('p-3', props.class)"
    :placeholder="shownMonth"
    v-bind="forwarded"
    :locale="calendarLocale"
    @update:placeholder="shownMonth = $event"
  >
    <CalendarNav v-model="shownMonth" :locale="calendarLocale" :year-range>
      <CalendarPrevButton />
      <CalendarNextButton />
    </CalendarNav>

    <div class="flex flex-col gap-y-4 mt-4 sm:flex-row sm:gap-x-4 sm:gap-y-0">
      <CalendarGrid v-for="month in grid" :key="month.value.toString()">
        <CalendarGridHead>
          <CalendarGridRow>
            <CalendarHeadCell
              v-for="day in weekDays" :key="day"
            >
              {{ day }}
            </CalendarHeadCell>
          </CalendarGridRow>
        </CalendarGridHead>
        <CalendarGridBody>
          <CalendarGridRow v-for="(weekDates, index) in month.rows" :key="`weekDate-${index}`" class="mt-2 w-full">
            <CalendarCell
              v-for="weekDate in weekDates"
              :key="weekDate.toString()"
              :date="weekDate"
            >
              <CalendarCellTrigger
                :day="weekDate"
                :month="month.value"
              />
            </CalendarCell>
          </CalendarGridRow>
        </CalendarGridBody>
      </CalendarGrid>
    </div>
  </CalendarRoot>
</template>

<script lang="ts" setup>
import { computed, type HTMLAttributes } from 'vue';
import type { DateValue } from '@internationalized/date';
import { CalendarRoot, type CalendarRootEmits, type CalendarRootProps, useForwardPropsEmits } from 'reka-ui';

import { cn } from '@/Utils/Shadcn/utils';

import { CalendarCell, CalendarCellTrigger, CalendarGrid, CalendarGridBody, CalendarGridHead, CalendarGridRow, CalendarHeadCell, CalendarNav, CalendarNextButton, CalendarPrevButton, useCalendarMonth } from '.';

interface CalendarPropsExtended extends CalendarRootProps {
  class?: HTMLAttributes['class'];
  yearRange?: [number, number];
}

const props = withDefaults(defineProps<CalendarPropsExtended>(), {
  class: undefined,
  yearRange: undefined,
  // Lithuanian weeks start on Monday (.ai/rules/pickers.md); reka defaults to Sunday.
  weekStartsOn: 1,
  weekdayFormat: 'short',
});
const emits = defineEmits<CalendarRootEmits>();

const { shownMonth, calendarLocale } = useCalendarMonth({
  locale: () => props.locale,
  placeholder: () => props.placeholder,
  selected: () => (Array.isArray(props.modelValue) ? props.modelValue[0] : props.modelValue) as DateValue | undefined,
});

// placeholder only seeds shownMonth; forwarding it would override the month/year selects.
const delegatedProps = computed(() => {
  const { class: _, yearRange: __, placeholder: ___, ...delegated } = props;
  return delegated;
});

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>
