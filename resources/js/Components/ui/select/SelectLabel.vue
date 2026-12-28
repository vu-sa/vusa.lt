<template>
  <SelectLabel data-slot="select-label" :class="cn(menuLabelClass, props.class)">
    <slot />
  </SelectLabel>
</template>

<script setup lang="ts">
import { SelectLabel, type SelectLabelProps } from 'reka-ui';
import type { HTMLAttributes } from 'vue';

import { menuLabelClass } from '@/Components/ui/menu';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<SelectLabelProps & { class?: HTMLAttributes['class'] }>();
</script>
