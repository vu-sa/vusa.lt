<template>
  <p
    v-if="left > 0"
    class="inline-flex items-baseline gap-1.5 text-xs text-muted-foreground"
    data-slot="tree-countdown"
  >
    <Clock class="size-3.5 shrink-0 self-center" aria-hidden="true" />
    <!-- Until the last week only the date; the ticking countdown is for the final days. -->
    <template v-if="parts.days >= COUNTDOWN_DAYS">
      {{ $t('season.tree.closes_on') }}
      <time :datetime="locksAt" class="font-semibold text-foreground">{{ closesOn }}</time>
    </template>
    <template v-else>
      {{ $t('season.tree.countdown') }}
      <!-- Ticking every second is too chatty for a screen reader; it gets the time once. -->
      <time :datetime="locksAt" class="font-semibold text-foreground tabular-nums" aria-live="off">
        {{ value }}
      </time>
    </template>
  </p>
</template>

<script setup lang="ts">
import { Clock } from '@lucide/vue';
import { useIntervalFn } from '@vueuse/core';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import { formatDateWith } from '@/Utils/dateTime';

const props = defineProps<{ locksAt: string }>();

/** Days before the lock when the date turns into a ticking countdown. */
const COUNTDOWN_DAYS = 7;

const now = ref(Date.now());
const left = computed(() => Math.max(0, new Date(props.locksAt).getTime() - now.value));
const tickMs = computed(() => (left.value >= COUNTDOWN_DAYS * 86_400_000 ? 60_000 : 1000));
useIntervalFn(() => {
  now.value = Date.now();
}, tickMs);

const parts = computed(() => {
  const seconds = Math.floor(left.value / 1000);
  return {
    days: Math.floor(seconds / 86400),
    hours: Math.floor(seconds / 3600) % 24,
    minutes: Math.floor(seconds / 60) % 60,
    seconds: seconds % 60,
  };
});

/** "gruodžio 25 d." / "December 25". */
const closesOn = computed(() =>
  formatDateWith(props.locksAt, { month: 'long', day: 'numeric' }, { locale: getActiveLanguage() }),
);

const pad = (value: number) => String(value).padStart(2, '0');
const value = computed(() => {
  const clock = `${pad(parts.value.hours)}:${pad(parts.value.minutes)}:${pad(parts.value.seconds)}`;
  return parts.value.days > 0
    ? `${$t('season.tree.countdown_days', { days: String(parts.value.days) })} ${clock}`
    : clock;
});
</script>
