<template>
  <span
    :class="
      cn(
        'inline-flex w-fit items-center gap-1.5 rounded-sm border px-2 py-1 text-2xs leading-none font-semibold',
        isUppercase ? 'tracking-wide uppercase' : 'tracking-normal normal-case',
        statusRoleClasses[status.role],
        props.class,
      )
    "
    data-slot="status-badge"
    :data-status-role="status.role"
  >
    <component :is="status.icon" class="size-3.5 shrink-0" aria-hidden="true" />
    <span>{{ $t(status.label) }}</span>
  </span>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { computed, type HTMLAttributes } from 'vue';

import { statusRoleClasses, type StatusPresentation } from '@/Constants/statusIcons';
import { cn } from '@/Utils/Shadcn/utils';

const props = defineProps<{
  status: StatusPresentation;
  voice?: 'brand' | 'sentence';
  class?: HTMLAttributes['class'];
}>();

const isUppercase = computed(() => {
  if (props.voice === 'brand') return true;
  if (props.voice === 'sentence') return false;
  return Boolean(props.status?.uppercase);
});
</script>
