<template>
  <ol class="relative space-y-4 border-l border-border pl-5" data-slot="dated-timeline">
    <li
      v-for="event in events"
      :key="`${event.kind}-${event.date}`"
      class="relative"
      :data-testid="`lineage-event-${event.kind}`"
    >
      <span
        class="absolute top-1.5 -left-[1.4rem] size-2 bg-muted-foreground/60"
        aria-hidden="true"
      />
      <p class="text-xs font-semibold text-muted-foreground tabular-nums">
        {{ until?.(event) ? $t('Iki') : $t('Nuo') }} {{ formatDate(event.date) }}
      </p>
      <slot :event />
    </li>
  </ol>
</template>

<script setup lang="ts" generic="T extends { kind: string; date: string }">
import { trans as $t } from 'laravel-vue-i18n';

import { useDateFormatter } from '@/Composables/useDateFormatter';

/** What a record used to be and what it became, by day. */
defineProps<{
  events: T[];
  /** The date is the last day of what the event describes, not the first. */
  until?: (event: T) => boolean;
}>();
defineSlots<{ default(props: { event: T }): unknown }>();

const { formatDate } = useDateFormatter();
</script>
