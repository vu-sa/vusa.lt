<template>
  <RangeCalendarPrev
    data-slot="calendar-prev-button"
    :class="cn(calendarArrowClass, props.class)"
    v-bind="forwardedProps"
  >
    <slot>
      <ChevronLeft class="size-4" />
    </slot>
  </RangeCalendarPrev>
</template>

<script lang="ts" setup>
import { ChevronLeft } from '@lucide/vue';
import { reactiveOmit } from '@vueuse/core';
import type { RangeCalendarPrevProps } from 'reka-ui';
import { RangeCalendarPrev, useForwardProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { calendarArrowClass } from '@/Components/ui/calendar';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<RangeCalendarPrevProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>
