<template>
  <RangeCalendarRoot
    v-slot="{ grid, weekDays }"
    :class="cn('p-3', props.class)"
    v-bind="forwarded"
    :placeholder="shownMonth"
    :locale="calendarLocale"
    @update:placeholder="shownMonth = $event"
  >
    <CalendarNav v-model="shownMonth" :locale="calendarLocale" :year-range>
      <RangeCalendarPrevButton />
      <RangeCalendarNextButton />
    </CalendarNav>

    <div class="mt-4 flex flex-col gap-y-4 sm:flex-row sm:gap-x-4 sm:gap-y-0">
      <div v-for="month in grid" :key="month.value.toString()">
        <!-- The selects name only the first month. -->
        <p
          v-if="grid.length > 1"
          class="mb-2 text-center text-xs font-medium text-muted-foreground"
          aria-hidden="true"
        >
          {{ monthTitle(month.value) }}
        </p>
        <RangeCalendarGrid>
          <RangeCalendarGridHead>
            <RangeCalendarGridRow>
              <RangeCalendarHeadCell v-for="day in weekDays" :key="day">
                {{ day }}
              </RangeCalendarHeadCell>
            </RangeCalendarGridRow>
          </RangeCalendarGridHead>
          <RangeCalendarGridBody>
            <RangeCalendarGridRow
              v-for="(weekDates, index) in month.rows"
              :key="`weekDate-${index}`"
              class="mt-2 w-full"
            >
              <RangeCalendarCell
                v-for="weekDate in weekDates"
                :key="weekDate.toString()"
                :date="weekDate"
              >
                <RangeCalendarCellTrigger :day="weekDate" :month="month.value" />
              </RangeCalendarCell>
            </RangeCalendarGridRow>
          </RangeCalendarGridBody>
        </RangeCalendarGrid>
      </div>
    </div>
  </RangeCalendarRoot>
</template>

<script lang="ts" setup>
import type { DateValue } from '@internationalized/date';
import { reactiveOmit } from '@vueuse/core';
import type { RangeCalendarRootEmits, RangeCalendarRootProps } from 'reka-ui';
import { RangeCalendarRoot, useForwardPropsEmits } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { CalendarNav, useCalendarMonth } from '@/Components/ui/calendar';
import { formatDateWith } from '@/Utils/dateTime';
import { cn } from '@/Utils/Shadcn/utils';

import {
  RangeCalendarCell,
  RangeCalendarCellTrigger,
  RangeCalendarGrid,
  RangeCalendarGridBody,
  RangeCalendarGridHead,
  RangeCalendarGridRow,
  RangeCalendarHeadCell,
  RangeCalendarNextButton,
  RangeCalendarPrevButton,
} from '.';

// Lithuanian weeks start on Monday (.ai/rules/pickers.md); reka defaults to Sunday.
const props = withDefaults(
  defineProps<
    RangeCalendarRootProps & { class?: HTMLAttributes['class']; yearRange?: [number, number] }
  >(),
  {
    class: undefined,
    yearRange: undefined,
    weekStartsOn: 1,
    weekdayFormat: 'short',
  },
);

const emits = defineEmits<RangeCalendarRootEmits>();

const { shownMonth, calendarLocale } = useCalendarMonth({
  locale: () => props.locale,
  placeholder: () => props.placeholder,
  selected: () => props.modelValue?.start,
});

const monthTitle = (month: DateValue) =>
  formatDateWith(
    month.toDate('UTC'),
    { year: 'numeric', month: 'long' },
    { locale: calendarLocale.value, timeZone: 'UTC' },
  );

const delegatedProps = reactiveOmit(props, 'class', 'yearRange', 'placeholder');

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>
