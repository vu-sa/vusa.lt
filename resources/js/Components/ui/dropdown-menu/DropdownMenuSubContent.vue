<template>
  <DropdownMenuSubContent
    data-slot="dropdown-menu-sub-content"
    v-bind="forwarded"
    :class="
      cn(
        overlayPanelClass,
        overlayMotionClass,
        'min-w-[8rem] origin-(--reka-dropdown-menu-content-transform-origin) overflow-hidden p-1',
        props.class,
      )
    "
  >
    <slot />
  </DropdownMenuSubContent>
</template>

<script setup lang="ts">
import {
  DropdownMenuSubContent,
  type DropdownMenuSubContentEmits,
  type DropdownMenuSubContentProps,
  useForwardPropsEmits,
} from 'reka-ui';
import { computed, type HTMLAttributes } from 'vue';

import { overlayMotionClass, overlayPanelClass } from '@/Components/ui/menu';
import { cn } from '@/Utils/Shadcn/utils';

// The panel's padding and border, so its first row stands level with the row that opened it.
const props = withDefaults(
  defineProps<DropdownMenuSubContentProps & { class?: HTMLAttributes['class'] }>(),
  { alignOffset: -5 },
);
const emits = defineEmits<DropdownMenuSubContentEmits>();

const delegatedProps = computed(() => {
  const { class: _, ...delegated } = props;

  return delegated;
});

const forwarded = useForwardPropsEmits(delegatedProps, emits);
</script>
