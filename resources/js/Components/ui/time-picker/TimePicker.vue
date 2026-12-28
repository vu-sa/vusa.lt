<template>
  <PickerField
    v-bind="$attrs"
    v-model:open="open"
    :icon="Clock"
    :mode="isCoarsePointer ? 'native' : 'type'"
    native-type="time"
    :text
    :placeholder
    :size
    :variant
    :clearable
    :disabled
    :open-label="$t('common.choose_time')"
    :inputmode="isCoarsePointer ? undefined : 'numeric'"
    :maxlength="isCoarsePointer ? undefined : 5"
    autocomplete="off"
    :class="props.class"
    @input="onInput"
    @blur="commit"
    @commit="commit"
    @clear="clear"
  >
    <ListboxRoot :model-value="format(selectedTime)" @update:model-value="pick">
      <ListboxContent
        ref="list"
        class="relative max-h-60 w-28 overflow-y-auto p-1 outline-none"
        :aria-label="$t('common.choose_time')"
        data-slot="time-list"
      >
        <ListboxItem
          v-for="time in suggestions"
          :key="time"
          :value="time"
          class="flex h-8 cursor-pointer items-center rounded-sm px-2.5 text-sm tabular-nums outline-none data-highlighted:bg-accent data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground pointer-coarse:h-11"
        >
          {{ time }}
        </ListboxItem>
      </ListboxContent>
    </ListboxRoot>
  </PickerField>
</template>

<script setup lang="ts">
import { Clock } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ListboxContent, ListboxItem, ListboxRoot, type AcceptableValue } from 'reka-ui';
import {
  computed,
  ref,
  useTemplateRef,
  watch,
  type ComponentPublicInstance,
  type HTMLAttributes,
} from 'vue';

import type { InputVariants } from '@/Components/ui/input';
import { PickerField } from '@/Components/ui/picker-field';
import { useCoarsePointer } from '@/Composables/useCoarsePointer';

import { formatTimeValue as format, parseTimeValue } from './timeValue';
import type { TimeValue } from './types';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    modelValue?: TimeValue;
    class?: HTMLAttributes['class'];
    minuteStep?: number;
    hourRange?: [number, number]; // [min, max]
    disabled?: boolean;
    /** Shown when no time is set. */
    placeholder?: string;
    /** Adds an inline clear affordance that emits `undefined`. */
    clearable?: boolean;
    size?: InputVariants['size'];
    /** `ghost` for editing in place, without an icon or a list. */
    variant?: InputVariants['variant'];
    /** Starts the suggestion list here and runs it `suggestionHours` forward, instead of the whole day. */
    suggestFrom?: TimeValue;
    suggestionHours?: number;
  }>(),
  {
    suggestFrom: undefined,
    suggestionHours: 6,
    minuteStep: 5,
    hourRange: () => [0, 23] as [number, number],
    disabled: false,
    placeholder: '--:--',
    size: 'default',
    variant: 'default',
    clearable: false,
  },
);

const emit = defineEmits<(e: 'update:modelValue', value: TimeValue | undefined) => void>();

const isCoarsePointer = useCoarsePointer();
const open = ref(false);
const list = useTemplateRef<ComponentPublicInstance>('list');

const selectedTime = ref<TimeValue | undefined>(props.modelValue);
/** What the field shows while typing; it snaps back to a saved time on blur. */
const text = ref(format(selectedTime.value));

watch(
  () => format(props.modelValue),
  () => {
    selectedTime.value = props.modelValue ? { ...props.modelValue } : undefined;
    text.value = format(selectedTime.value);
  },
);

const minutesOf = (time: TimeValue) => time.hour * 60 + time.minute;

const suggestions = computed(() => {
  const [minHour, maxHour] = props.hourRange;
  const step = props.minuteStep;
  const from = props.suggestFrom
    ? Math.max(minHour * 60, Math.floor(minutesOf(props.suggestFrom) / step) * step)
    : minHour * 60;
  const to = props.suggestFrom
    ? Math.min(maxHour * 60 + 59, from + props.suggestionHours * 60)
    : maxHour * 60 + 59;
  const result: string[] = [];

  for (let minutes = from; minutes <= to; minutes += step) {
    result.push(format({ hour: Math.floor(minutes / 60), minute: minutes % 60 }));
  }

  return result;
});

// The list opens at the chosen time, or in the morning rather than at midnight.
watch(list, async (mounted) => {
  if (!mounted) {
    return;
  }

  // After reka's own focus pass, which scrolls to the first item when nothing is chosen.
  await new Promise((resolve) => requestAnimationFrame(resolve));
  const element = list.value?.$el as HTMLElement | undefined;
  const target = format(selectedTime.value ?? { hour: 8, minute: 0 });
  const index = Math.max(0, suggestions.value.filter((time) => time <= target).length - 1);
  const item = element?.querySelectorAll<HTMLElement>('[role="option"]')[index];
  if (element && item) {
    element.scrollTop = item.offsetTop - item.offsetHeight * 2;
  }
});

function select(time: TimeValue): void {
  if (format(time) !== format(selectedTime.value)) {
    selectedTime.value = time;
    emit('update:modelValue', { ...time });
  }
  text.value = format(time);
}

function pick(value: AcceptableValue): void {
  // Choosing the current time again deselects it in reka; here it only closes the list.
  const time = parseTimeValue(value ? String(value) : undefined);
  if (time) {
    select(time);
  }
  open.value = false;
}

function clear(): void {
  selectedTime.value = undefined;
  text.value = '';
  emit('update:modelValue', undefined);
}

function onInput(event: Event): void {
  const input = event.target as HTMLInputElement;
  // One colon, digits only; written back so a rejected key never shows.
  const [hours = '', ...rest] = input.value.replace(/[^\d:]/g, '').split(':');
  const sanitized = (rest.length ? `${hours}:${rest.join('')}` : hours).slice(0, 5);
  input.value = sanitized;
  text.value = sanitized;

  // A full time is saved at once; shorter forms wait for blur.
  if (/^\d{2}:\d{2}$/.test(sanitized)) {
    const time = parseTimeValue(sanitized, props.hourRange);
    if (time) {
      select(time);
    }
  }
}

function commit(): void {
  if (text.value === '' && (props.clearable || isCoarsePointer.value)) {
    if (selectedTime.value) {
      clear();
    }
    return;
  }

  const time = parseTimeValue(text.value, props.hourRange);
  if (time) {
    select(time);
  } else {
    text.value = format(selectedTime.value);
  }
}
</script>
