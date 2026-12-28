<template>
  <SelectItem
    data-slot="select-item"
    v-bind="forwardedProps"
    :class="
      cn(
        menuRowClass,
        'w-full pr-8 *:[span]:last:flex *:[span]:last:items-center *:[span]:last:gap-2',
        props.class,
      )
    "
  >
    <span class="absolute right-2 flex size-3.5 items-center justify-center">
      <SelectItemIndicator>
        <Check class="size-4" />
      </SelectItemIndicator>
    </span>

    <template v-if="label">
      <SelectItemText class="sr-only">
        {{ label }}
      </SelectItemText>
      <component :is="icon" v-if="icon" aria-hidden="true" />
      <slot />
    </template>
    <SelectItemText v-else>
      <component :is="icon" v-if="icon" aria-hidden="true" />
      <slot />
    </SelectItemText>
  </SelectItem>
</template>

<script setup lang="ts">
import { Check } from '@lucide/vue';
import {
  SelectItem,
  SelectItemIndicator,
  type SelectItemProps,
  SelectItemText,
  useForwardProps,
} from 'reka-ui';
import { computed, type Component, type HTMLAttributes } from 'vue';

import { menuRowClass } from '@/Components/ui/menu';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<
  SelectItemProps & { class?: HTMLAttributes['class']; label?: string; icon?: Component }
>();

const delegatedProps = computed(() => {
  const { class: _, icon: __, ...delegated } = props;

  return delegated;
});

const forwardedProps = useForwardProps(delegatedProps);
</script>
