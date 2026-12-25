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
import type { RangeCalendarPrevProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';
import { reactiveOmit } from '@vueuse/core';
import { ChevronLeft } from '@lucide/vue';
import { RangeCalendarPrev, useForwardProps } from 'reka-ui';

import { cn } from '@/Utils/Shadcn/utils';
import { calendarArrowClass } from '@/Components/ui/calendar';

const props = defineProps<RangeCalendarPrevProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>
