<template>
  <svg
    viewBox="0 0 24 24"
    fill="none"
    role="status"
    data-slot="spinner"
    :aria-label="$t('common.loading')"
    :class="cn('spinner shrink-0', SIZE_CLASSES[size], props.class)"
  >
    <circle cx="12" cy="12" r="9.5" stroke="currentColor" stroke-width="2" stroke-opacity="0.16" />
    <circle
      cx="12"
      cy="12"
      r="9.5"
      stroke="currentColor"
      stroke-width="2"
      stroke-linecap="round"
      pathLength="100"
      class="spinner-arc"
    />
  </svg>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import type { HTMLAttributes } from 'vue';

import { cn } from '@/Utils/Shadcn/utils';

const SIZE_CLASSES = {
  xs: 'size-3',
  sm: 'size-3.5',
  default: 'size-4',
  md: 'size-6',
  lg: 'size-8',
} as const;

export type SpinnerSize = keyof typeof SIZE_CLASSES;

const props = withDefaults(
  defineProps<{
    size?: SpinnerSize;
    class?: HTMLAttributes['class'];
  }>(),
  {
    size: 'default',
    class: undefined,
  },
);
</script>

<style scoped>
.spinner {
  animation: spinner-rotate 1.6s linear infinite;
}

.spinner-arc {
  stroke-dasharray: 28 100;
  stroke-dashoffset: 0;
  animation: spinner-arc 1.6s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}

@keyframes spinner-rotate {
  to {
    transform: rotate(360deg);
  }
}

@keyframes spinner-arc {
  0% {
    stroke-dasharray: 8 100;
    stroke-dashoffset: 0;
  }
  50% {
    stroke-dasharray: 62 100;
    stroke-dashoffset: -18;
  }
  100% {
    stroke-dasharray: 8 100;
    stroke-dashoffset: -100;
  }
}

@keyframes spinner-calm {
  0%,
  100% {
    opacity: 0.35;
  }
  50% {
    opacity: 1;
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinner {
    animation: none;
  }
  .spinner-arc {
    stroke-dasharray: 28 100;
    stroke-dashoffset: 0;
    animation: spinner-calm 1.8s ease-in-out infinite;
  }
}

:global(.reduce-motion) .spinner {
  animation: none;
}

:global(.reduce-motion) .spinner-arc {
  stroke-dasharray: 28 100;
  stroke-dashoffset: 0;
  animation: spinner-calm 1.8s ease-in-out infinite;
}
</style>
