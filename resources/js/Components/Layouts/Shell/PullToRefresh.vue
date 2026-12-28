<template>
  <div
    v-if="isPulling || isRefreshing"
    class="pointer-events-none absolute inset-x-0 top-(--shell-chrome-height) z-30 flex justify-center"
    data-slot="pull-to-refresh"
    role="status"
  >
    <span
      :class="[
        'mt-3 grid size-10 place-items-center rounded-full border border-border bg-popover shadow-md',
        !isPulling && 'transition-transform duration-200 ease-out motion-reduce:transition-none',
        progress >= 1 || isRefreshing ? 'text-brand' : 'text-muted-foreground',
      ]"
      :style="{ transform: `translateY(${isRefreshing ? 0 : distance - 52}px)` }"
    >
      <LoaderCircle v-if="isRefreshing" class="size-5 animate-spin" aria-hidden="true" />
      <ArrowDown
        v-else
        class="size-5 transition-transform"
        :class="progress >= 1 && 'rotate-180'"
        :style="{ opacity: progress }"
        aria-hidden="true"
      />
    </span>
    <span v-if="isRefreshing" class="sr-only">{{ $t('common.loading') }}</span>
  </div>
</template>

<script setup lang="ts">
import { ArrowDown, LoaderCircle } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

defineProps<{
  distance: number;
  progress: number;
  isPulling: boolean;
  isRefreshing: boolean;
}>();
</script>
