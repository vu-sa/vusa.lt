<template>
  <span v-if="endTime">
    <span aria-hidden="true">{{ label }}</span>
    <span class="sr-only">
      <time :datetime="startTime">{{ endpointText(start) }}</time>
      –
      <time :datetime="endTime">{{ endpointText(end) }}</time>
    </span>
  </span>
  <time v-else-if="startTime" :datetime="startTime">{{ label }}</time>
</template>

<script setup lang="ts">
import { computed } from 'vue';

import { formatDate, formatDateTime, parseDate, type DateInput } from '@/Utils/dateTime';

const props = defineProps<{
  start: DateInput;
  end?: DateInput;
  label: string;
  locale?: string;
  dateOnly?: boolean;
}>();

function datetime(value: DateInput): string | undefined {
  const date = parseDate(value);
  return props.dateOnly ? formatDate(date) || undefined : date?.toISOString();
}

const startTime = computed(() => datetime(props.start));
const endTime = computed(() => {
  const end = datetime(props.end);
  return startTime.value && end && end > startTime.value ? end : undefined;
});

function endpointText(value: DateInput): string {
  const options = { format: 'full', locale: props.locale } as const;
  return props.dateOnly ? formatDate(value, options) : formatDateTime(value, options);
}
</script>
