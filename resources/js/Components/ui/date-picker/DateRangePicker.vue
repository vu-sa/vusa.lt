<template>
  <div v-if="isCoarsePointer" role="group" :class="cn('grid grid-cols-2 gap-2', props.class)">
    <DatePicker
      :id
      :aria-label="$t('Laikotarpio pradžia')"
      :model-value="internalValue?.start"
      :min-date
      :max-date
      :disabled
      @update:model-value="(value) => updateRange('start', value)"
      @blur="emit('blur')"
    />
    <DatePicker
      :aria-label="$t('Laikotarpio pabaiga')"
      :model-value="internalValue?.end"
      :min-date="internalValue?.start ?? minDate"
      :max-date
      :disabled
      @update:model-value="(value) => updateRange('end', value)"
      @blur="emit('blur')"
    />
  </div>
  <PickerField
    v-else
    v-bind="$attrs"
    :id
    v-slot="{ focusPicker }"
    v-model:open="open"
    :icon="CalendarIcon"
    mode="press"
    :text
    :placeholder="placeholder ?? $t('Pasirinkti laikotarpį')"
    :disabled
    :open-label="$t('Pasirinkti laikotarpį')"
    :class="props.class"
    @blur="emit('blur')"
  >
    <RangeCalendar
      :model-value="internalValue"
      :initial-focus="focusPicker"
      :number-of-months="numberOfMonths ?? 2"
      :min-value="minDate"
      :max-value="maxDate"
      @update:model-value="pick"
    />
  </PickerField>
</template>

<script setup lang="ts">
import { CalendarDate, CalendarDateTime, type DateValue } from '@internationalized/date';
import { Calendar as CalendarIcon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import type { DateRange } from 'reka-ui';
import { computed, ref, type HTMLAttributes } from 'vue';

import { PickerField } from '@/Components/ui/picker-field';
import { RangeCalendar } from '@/Components/ui/range-calendar';
import { useCoarsePointer } from '@/Composables/useCoarsePointer';
import { cn } from '@/Utils/Shadcn/utils';

import DatePicker from './DatePicker.vue';
import { formatDay } from './dateText';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
  id?: string;
  modelValue?: DateRange;
  minDate?: DateValue;
  maxDate?: DateValue;
  placeholder?: string;
  disabled?: boolean;
  numberOfMonths?: number;
  class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: DateRange): void;
  (e: 'change', value: DateRange): void;
  (e: 'blur'): void;
}>();

const isCoarsePointer = useCoarsePointer();

const open = ref(false);

const internalValue = computed({
  get: () => props.modelValue,
  set: (value: DateRange | undefined) => {
    if (value) {
      emit('update:modelValue', value);
      emit('change', value);
    }
  },
});

const text = computed(() =>
  [internalValue.value?.start, internalValue.value?.end]
    .filter((value) => value !== undefined)
    .map(formatDay)
    .join(' – '),
);

/** Closes once the end is picked; the first click only sets the start. */
function pick(range: DateRange): void {
  internalValue.value = range;

  if (range.start && range.end) {
    open.value = false;
  }
}

function updateRange(part: 'start' | 'end', value: Date | undefined): void {
  if (!value) {
    return;
  }

  const current = internalValue.value;
  const previous = current?.[part];
  const next = toDateValue(value, previous);
  const range: DateRange = {
    start: part === 'start' ? next : (current?.start ?? next),
    end: part === 'end' ? next : (current?.end ?? next),
  };

  if (part === 'start' && !current?.end) {
    range.end = next;
  }

  internalValue.value = range;
}

function toDateValue(value: Date, previous?: DateValue): DateValue {
  const year = value.getUTCFullYear();
  const month = value.getUTCMonth() + 1;
  const day = value.getUTCDate();

  if (previous instanceof CalendarDateTime) {
    return new CalendarDateTime(year, month, day, previous.hour, previous.minute, previous.second);
  }

  return new CalendarDate(year, month, day);
}
</script>
