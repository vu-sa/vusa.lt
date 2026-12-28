<template>
  <RangeCalendarCellTrigger
    :class="
      cn(
        calendarDayClass,
        'data-[selection-start]:bg-primary data-[selection-start]:text-primary-foreground data-[selection-start]:hover:bg-primary',
        'data-[selection-end]:bg-primary data-[selection-end]:text-primary-foreground data-[selection-end]:hover:bg-primary',
        '[&[data-outside-view][data-selected]]:opacity-30',
        props.class,
      )
    "
    v-bind="forwardedProps"
  >
    <slot />
  </RangeCalendarCellTrigger>
</template>

<script lang="ts" setup>
import { reactiveOmit } from '@vueuse/core';
import type { RangeCalendarCellTriggerProps } from 'reka-ui';
import { RangeCalendarCellTrigger, useForwardProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { calendarDayClass } from '@/Components/ui/calendar';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<RangeCalendarCellTriggerProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>
