<template>
  <PickerField
    v-bind="$attrs"
    :id
    v-slot="{ focusPicker }"
    v-model:open="open"
    :icon="CalendarIcon"
    :mode="isCoarsePointer ? 'press' : 'type'"
    :text
    :placeholder="
      placeholder ?? (isCoarsePointer ? $t('Pasirinkti datą ir laiką') : 'YYYY-MM-DD HH:MM')
    "
    :clearable
    :disabled
    :open-label="$t('Pasirinkti datą ir laiką')"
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
      :min-value="minDate"
      :max-value="maxDate"
      @update:model-value="pickDay"
    />
    <div class="flex items-center justify-between gap-3 border-t border-border px-3 py-2">
      <span class="text-sm text-muted-foreground" aria-hidden="true">{{ $t('Laikas') }}</span>
      <TimePicker
        class="w-28"
        size="sm"
        :model-value="time"
        :minute-step
        :hour-range
        :disabled
        @update:model-value="pickTime"
      />
    </div>
    <div class="grid grid-cols-2 divide-x divide-border border-t border-border">
      <PopoverFooterAction tone="muted" voice="sentence" @click="emitValue(new Date())">
        {{ $t('Dabar') }}
      </PopoverFooterAction>
      <PopoverFooterAction voice="sentence" @click="open = false">
        {{ $t('Gerai') }}
      </PopoverFooterAction>
    </div>
  </PickerField>
</template>

<script setup lang="ts">
import {
  CalendarDate,
  CalendarDateTime,
  fromDate,
  getLocalTimeZone,
  type DateValue,
} from '@internationalized/date';
import { Calendar as CalendarIcon } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch, type HTMLAttributes } from 'vue';

import { Calendar } from '@/Components/ui/calendar';
import { PickerField } from '@/Components/ui/picker-field';
import { PopoverFooterAction } from '@/Components/ui/popover';
import {
  formatTimeValue,
  parseTimeValue,
  TimePicker,
  type TimeValue,
} from '@/Components/ui/time-picker';
import { useCoarsePointer } from '@/Composables/useCoarsePointer';

import { formatDay, parseDay } from './dateText';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    id?: string;
    modelValue?: Date | string | null;
    minDate?: DateValue;
    maxDate?: DateValue;
    placeholder?: string;
    disabled?: boolean;
    clearable?: boolean;
    hourRange?: [number, number];
    minuteStep?: number;
    timeZone?: string;
    class?: HTMLAttributes['class'];
  }>(),
  {
    hourRange: () => [0, 23],
    minuteStep: 5,
    clearable: false,
  },
);

const emit = defineEmits<{
  (e: 'update:modelValue', value: Date | null): void;
  (e: 'change', value: Date | null): void;
  (e: 'blur'): void;
}>();

const isCoarsePointer = useCoarsePointer();
const open = ref(false);

const zone = computed(() => props.timeZone ?? getLocalTimeZone());

const wallClock = computed(() => {
  const value =
    typeof props.modelValue === 'string' ? new Date(props.modelValue) : props.modelValue;
  return value && !Number.isNaN(value.getTime()) ? fromDate(value, zone.value) : null;
});

const day = computed(() =>
  wallClock.value
    ? new CalendarDate(wallClock.value.year, wallClock.value.month, wallClock.value.day)
    : undefined,
);

const time = computed<TimeValue | undefined>(() =>
  wallClock.value ? { hour: wallClock.value.hour, minute: wallClock.value.minute } : undefined,
);

const savedText = computed(() =>
  day.value ? `${formatDay(day.value)} ${formatTimeValue(time.value)}` : '',
);
const text = ref('');

watch(
  savedText,
  (value) => {
    text.value = value;
  },
  { immediate: true },
);

function emitValue(date: Date | null): void {
  emit('update:modelValue', date);
  emit('change', date);
}

function save(date: DateValue, { hour, minute }: TimeValue): void {
  emitValue(new CalendarDateTime(date.year, date.month, date.day, hour, minute).toDate(zone.value));
}

/** A date alone keeps the current time. */
function pickDay(date: DateValue | undefined): void {
  if (date) {
    save(date, time.value ?? { hour: 12, minute: 0 });
  }
}

function pickTime(value: TimeValue | undefined): void {
  if (value) {
    save(day.value ?? fromDate(new Date(), zone.value), value);
  }
}

/** Saves typed text when it names an allowed moment that differs from the saved one. */
function saveTyped(): void {
  const [, dayText = '', timeText] =
    text.value.trim().match(/^(\d{4}-\d{2}-\d{2})(?:[ T]+([\d:]+))?$/) ?? [];
  const date = parseDay(dayText);
  const typedTime = timeText
    ? parseTimeValue(timeText, props.hourRange)
    : (time.value ?? { hour: 12, minute: 0 });

  if (
    !date ||
    !typedTime ||
    (props.minDate && date.compare(props.minDate) < 0) ||
    (props.maxDate && date.compare(props.maxDate) > 0)
  ) {
    return;
  }

  if (`${formatDay(date)} ${formatTimeValue(typedTime)}` !== savedText.value) {
    save(date, typedTime);
  }
}

function onInput(event: Event): void {
  text.value = (event.target as HTMLInputElement).value;

  // A full moment is saved at once; shorter forms wait for blur.
  if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(text.value)) {
    saveTyped();
  }
}

function commit(): void {
  if (text.value === savedText.value) {
    return;
  }

  if (text.value.trim() === '' && props.clearable) {
    emitValue(null);
    return;
  }

  saveTyped();
  text.value = savedText.value;
}

function onBlur(): void {
  commit();
  emit('blur');
}

function clear(): void {
  text.value = '';
  emitValue(null);
}
</script>
