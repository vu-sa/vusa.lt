<template>
  <button
    type="button"
    :aria-expanded="open"
    :class="cn(controlVariants({ active, voice }), props.class)"
    data-slot="filter-toggle"
    @click="emit('toggle')"
  >
    <slot name="icon" />
    <span :class="labelClass">{{ $t('Filtrai') }}</span>
    <span v-if="count > 0" :class="controlCountClass">{{ count }}</span>
    <slot name="trailing" />
  </button>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import type { HTMLAttributes } from 'vue';

import { controlCountClass, controlVariants, type ControlVariants } from '@/Components/ui/control';
import { cn } from '@/Utils/Shadcn/utils';

/** The „Filtrai“ button beside a list's search, with how many are set. Icons come from the caller: each site has its own set. */
const props = withDefaults(
  defineProps<{
    open: boolean;
    count: number;
    /** Tinted: admin while the filters show, public also while any is set. */
    active: boolean;
    voice?: ControlVariants['voice'];
    labelClass?: HTMLAttributes['class'];
    class?: HTMLAttributes['class'];
  }>(),
  {
    voice: 'brand',
    labelClass: undefined,
    class: undefined,
  },
);

const emit = defineEmits<{
  toggle: [];
}>();
</script>
