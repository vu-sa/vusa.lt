<template>
  <RangeCalendarHeadCell :class="cn(calendarHeadCellClass, props.class)" v-bind="forwardedProps">
    <slot />
  </RangeCalendarHeadCell>
</template>

<script lang="ts" setup>
import { reactiveOmit } from '@vueuse/core';
import type { RangeCalendarHeadCellProps } from 'reka-ui';
import { RangeCalendarHeadCell, useForwardProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { calendarHeadCellClass } from '@/Components/ui/calendar';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<RangeCalendarHeadCellProps & { class?: HTMLAttributes['class'] }>();

const delegatedProps = reactiveOmit(props, 'class');

const forwardedProps = useForwardProps(delegatedProps);
</script>
