<template>
  <PickerField
    v-bind="$attrs"
    :id
    v-slot="{ focusPicker }"
    v-model:open="open"
    :icon="CalendarIcon"
    :mode="isCoarsePointer ? 'native' : 'type'"
    :text
    :placeholder="placeholder ?? 'YYYY-MM-DD'"
    :min="isCoarsePointer && minDate ? formatDay(minDate) : undefined"
    :max="isCoarsePointer && maxDate ? formatDay(maxDate) : undefined"
    :size
    :clearable
    :disabled
    :open-label="$t('common.choose_date')"
    :inputmode="isCoarsePointer ? undefined : 'numeric'"
    autocomplete="off"
    :class="props.class"
    @input="onInput"
    @blur="onBlur"
    @commit="commit"
    @clear="clear"
  >
    <Calendar
      :model-value="day"
      :initial-focus="focusPicker"
      :locale
      :min-value="minDate"
      :max-value="maxDate"
      @update:model-value="pick"
    />
  </PickerField>
</template>

<script setup lang="ts">
import { CalendarDate, type DateValue } from '@internationalized/date';
import { Calendar as CalendarIcon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch, type HTMLAttributes } from 'vue';

import { Calendar } from '@/Components/ui/calendar';
import type { InputVariants } from '@/Components/ui/input';
import { PickerField } from '@/Components/ui/picker-field';
import { useCoarsePointer } from '@/Composables/useCoarsePointer';

import { formatDay, parseDay } from './dateText';

defineOptions({ inheritAttrs: false });

const props = defineProps<{
  id?: string;
  modelValue?: Date | DateValue | string | null;
  minDate?: DateValue;
  maxDate?: DateValue;
  placeholder?: string;
  locale?: string;
  disabled?: boolean;
  clearable?: boolean;
  size?: InputVariants['size'];
  class?: HTMLAttributes['class'];
}>();

const emit = defineEmits<{
  /** Noon UTC on the chosen day; `toIsoDay()` turns it into `YYYY-MM-DD`. */
  (e: 'update:modelValue', value: Date | undefined): void;
  (e: 'change', value: Date | undefined): void;
  (e: 'blur'): void;
}>();

const isCoarsePointer = useCoarsePointer();
const open = ref(false);

const day = computed<CalendarDate | undefined>(() => {
  const { modelValue: value } = props;

  if (value instanceof Date) {
    return Number.isNaN(value.getTime())
      ? undefined
      : new CalendarDate(value.getUTCFullYear(), value.getUTCMonth() + 1, value.getUTCDate());
  }

  if (typeof value === 'string') {
    return parseDay(value);
  }

  return value ? new CalendarDate(value.year, value.month, value.day) : undefined;
});

const savedText = computed(() => (day.value ? formatDay(day.value) : ''));
const text = ref('');

watch(
  savedText,
  (value) => {
    text.value = value;
  },
  { immediate: true },
);

function emitDay(value: DateValue | undefined): void {
  const date = value ? new Date(Date.UTC(value.year, value.month - 1, value.day, 12)) : undefined;
  emit('update:modelValue', date);
  emit('change', date);
}

function onInput(event: Event): void {
  text.value = (event.target as HTMLInputElement).value;

  if (isCoarsePointer.value) {
    emitDay(parseDay(text.value));
    return;
  }

  const typed = /^\d{4}-\d{2}-\d{2}$/.test(text.value) ? parseDay(text.value) : undefined;
  if (typed) {
    emitDay(typed);
  }
}

function commit(): void {
  if (text.value === '' && day.value) {
    emitDay(undefined);
  } else {
    text.value = savedText.value;
  }
}

function onBlur(): void {
  commit();
  emit('blur');
}

function pick(value: DateValue | undefined): void {
  // Choosing the current day again deselects it in reka; here it only closes the calendar.
  if (value) {
    text.value = formatDay(value);
    emitDay(value);
  }
  open.value = false;
}

function clear(): void {
  text.value = '';
  emitDay(undefined);
}
</script>
