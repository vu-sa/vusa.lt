<template>
  <!-- The advent house standing beside the tree on wide screens; it glows while a door waits to be opened. -->
  <button
    type="button"
    :class="[
      'group flex w-36 flex-col items-center gap-2 text-center',
      'focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring',
    ]"
    :aria-label="$t('season.calendar.open')"
    :data-waiting="waiting > 0 || undefined"
    data-slot="advent-launcher"
    @click="emit('open')"
  >
    <span
      :class="[
        'block w-28 transition-transform duration-300 ease-out group-hover:-translate-y-1 motion-reduce:transition-none',
        waiting > 0 ? 'advent-launcher-glow' : undefined,
      ]"
    >
      <AdventHouseIcon :today />
    </span>
    <span class="text-[11px] font-bold tracking-[0.2em] text-foreground uppercase [text-shadow:0_0_6px_var(--background)]">{{ $t('season.calendar.title') }}</span>
  </button>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';

import AdventHouseIcon from './AdventHouseIcon.vue';

defineProps<{
  /** Today's door number while it is still shut. */
  today: number | null;
  /** Doors whose day has come and that are still shut. */
  waiting: number;
}>();

const emit = defineEmits<{ open: [] }>();
</script>

<style scoped>
.advent-launcher-glow {
  animation: advent-launcher-glow 2.4s ease-in-out infinite;
}

@keyframes advent-launcher-glow {
  0%, 100% { filter: drop-shadow(0 0 2px color-mix(in oklch, var(--season-light-glow) 40%, transparent)); }
  50% { filter: drop-shadow(0 0 8px color-mix(in oklch, var(--season-light-glow) 60%, transparent)); }
}

@media (prefers-reduced-motion: reduce) {
  .advent-launcher-glow {
    animation: none;
    filter: drop-shadow(0 0 6px color-mix(in oklch, var(--season-light-glow) 50%, transparent));
  }
}

:global(html.reduce-motion) .advent-launcher-glow {
  animation: none;
  filter: drop-shadow(0 0 6px color-mix(in oklch, var(--season-light-glow) 50%, transparent));
}
</style>
