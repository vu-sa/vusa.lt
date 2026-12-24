<template>
  <!-- Single trigger Popover mode (ideal for sidebars and compact forms) -->
  <div v-if="variant === 'popover'" :class="cn('relative w-full', props.class)">
    <Popover v-model:open="isOpen" @close="emit('blur')">
      <PopoverTrigger as-child>
        <button
          :id
          type="button"
          :disabled
          :class="[
            'flex min-h-11 w-full items-center justify-between rounded-md border border-border bg-field px-3 text-sm text-left transition-[color,background-color,border-color,box-shadow]',
            'focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none',
            // The open calendar takes the focus, so the field keeps its ring by state.
            'data-[state=open]:border-brand data-[state=open]:ring-2 data-[state=open]:ring-brand/20',
            disabled && 'cursor-not-allowed opacity-50',
            !modelDate && 'text-muted-foreground',
            isClearShown && 'pr-10',
          ]"
        >
          <span class="flex items-center gap-2 truncate">
            <CalendarIcon class="size-4 shrink-0 text-brand" />
            <span v-if="formattedDisplay" class="font-medium text-foreground">{{ formattedDisplay }}</span>
            <span v-else>{{ placeholder || $t('Pasirinkti datą ir laiką...') }}</span>
          </span>
        </button>
      </PopoverTrigger>
      <PopoverContent class="w-auto p-0" align="start">
        <Calendar
          :model-value="calendarValue"
          initial-focus
          :min-date
          :max-date
          @update:model-value="updateFromCalendar"
        />
        <div class="flex flex-col border-t border-border bg-secondary/20">
          <div class="flex items-center justify-between gap-3 border-b border-border px-3 py-2">
            <span class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted-foreground">
              <Clock class="size-3.5 text-brand" />
              {{ $t('Laikas') }}
            </span>
            <div class="w-28">
              <TimePicker
                :model-value="timeValue"
                :minute-step
                :hour-range
                :disabled
                size="sm"
                @update:model-value="updateTime"
              />
            </div>
          </div>
          <div class="grid grid-cols-2 divide-x divide-border">
            <PopoverFooterAction tone="muted" class="bg-transparent" @click="setNow">
              {{ $t('Dabar') }}
            </PopoverFooterAction>
            <PopoverFooterAction class="bg-transparent" @click="isOpen = false">
              {{ $t('Gerai') }}
            </PopoverFooterAction>
          </div>
        </div>
      </PopoverContent>
    </Popover>
    <button
      v-if="isClearShown"
      type="button"
      class="absolute inset-y-0 right-1 flex w-9 items-center justify-center text-muted-foreground hover:text-foreground"
      :aria-label="$t('Išvalyti')"
      @click="clear"
    >
      <X class="size-4" />
    </button>
  </div>

  <!-- Inline 2-column mode (traditional wide form layout) -->
  <div v-else :class="cn('grid gap-2 sm:grid-cols-2', props.class)">
    <DatePicker
      :id
      :model-value="dateValue"
      :min-date
      :max-date
      :disabled
      :placeholder
      clearable
      :aria-label="$t('Pasirinkti datą')"
      @update:model-value="updateDate"
      @blur="emit('blur')"
    />
    <TimePicker
      :model-value="timeValue"
      :hour-range
      :minute-step
      :disabled
      clearable
      :aria-label="$t('Pasirinkti laiką')"
      @update:model-value="updateTime"
    />
  </div>
</template>

<script setup lang="ts">
import { CalendarDate, CalendarDateTime, fromDate, getLocalTimeZone, type DateValue } from '@internationalized/date';
import { Calendar as CalendarIcon, Clock, X } from '@lucide/vue';
import { computed, ref, type HTMLAttributes } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';
import { Calendar } from '@/Components/ui/calendar';
import { Popover, PopoverContent, PopoverFooterAction, PopoverTrigger } from '@/Components/ui/popover';
import { TimePicker, type TimeValue } from '@/Components/ui/time-picker';
import { formatDateTime } from '@/Utils/dateTime';
import { cn } from '@/Utils/Shadcn/utils';

import DatePicker from './DatePicker.vue';

const props = withDefaults(defineProps<{
  /** The field's label target: the trigger, or the date input when inline. */
  id?: string;
  modelValue?: Date | string | null;
  minDate?: DateValue;
  maxDate?: DateValue;
  placeholder?: string;
  disabled?: boolean;
  clearable?: boolean;
  variant?: 'inline' | 'popover';
  hourRange?: [number, number];
  minuteStep?: number;
  timeZone?: string;
  class?: HTMLAttributes['class'];
}>(), {
  hourRange: () => [0, 23],
  minuteStep: 5,
  variant: 'inline',
  clearable: false,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: Date | null): void;
  (e: 'change', value: Date | null): void;
  (e: 'blur', event?: Event): void;
}>();

const isOpen = ref(false);

const modelDate = computed(() => {
  const value = typeof props.modelValue === 'string' ? new Date(props.modelValue) : props.modelValue;
  return value && !Number.isNaN(value.getTime()) ? value : null;
});

const isClearShown = computed(() => props.clearable && modelDate.value !== null && !props.disabled);

const formattedDisplay = computed(() => {
  if (!modelDate.value) return '';
  return formatDateTime(modelDate.value, { format: 'iso', timeZone: props.timeZone });
});

const pickerTimeZone = computed(() => props.timeZone ?? getLocalTimeZone());
const wallClock = computed(() => modelDate.value ? fromDate(modelDate.value, pickerTimeZone.value) : null);

const calendarValue = computed<CalendarDate | undefined>(() => {
  const { value } = wallClock;
  return value ? new CalendarDate(value.year, value.month, value.day) : undefined;
});

const dateValue = computed(() => calendarValue.value);

const timeValue = computed<TimeValue | undefined>(() => {
  const { value } = wallClock;
  return value ? { hour: value.hour, minute: value.minute } : undefined;
});

function emitValue(date: Date | null): void {
  emit('update:modelValue', date);
  emit('change', date);
}

function updateDate(value: Date | undefined): void {
  if (!value) {
    emitValue(null);
    return;
  }

  updateFromCalendar(new CalendarDate(value.getFullYear(), value.getMonth() + 1, value.getDate()));
}

function updateFromCalendar(date: DateValue | undefined): void {
  if (!date) {
    emitValue(null);
    return;
  }

  const current = wallClock.value;
  emitValue(new CalendarDateTime(date.year, date.month, date.day, current?.hour ?? 12, current?.minute ?? 0).toDate(pickerTimeZone.value));
}

function updateTime(value: TimeValue | undefined): void {
  if (!value) {
    emitValue(null);
    return;
  }

  const current = wallClock.value ?? fromDate(new Date(), pickerTimeZone.value);
  emitValue(new CalendarDateTime(current.year, current.month, current.day, value.hour, value.minute).toDate(pickerTimeZone.value));
}

function setNow(): void {
  emitValue(new Date());
}

function clear(): void {
  emitValue(null);
}
</script>
