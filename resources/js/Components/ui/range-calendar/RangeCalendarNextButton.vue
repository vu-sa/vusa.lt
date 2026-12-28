<template>
  <RangeCalendarNext
    data-slot="calendar-next-button"
    :class="cn(calendarArrowClass, props.class)"
    v-bind="forwardedProps"
  >
    <slot>
      <ChevronRight class="size-4" />
    </slot>
  </RangeCalendarNext>
</template>

<script lang="ts" setup>
import { ChevronRight } from '@lucide/vue';
import { reactiveOmit } from '@vueuse/core';
import type { RangeCalendarNextProps } from 'reka-ui';
import { RangeCalendarNext, useForwardProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { calendarArrowClass } from '@/Components/ui/calendar';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<RangeCalendarNextProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>
