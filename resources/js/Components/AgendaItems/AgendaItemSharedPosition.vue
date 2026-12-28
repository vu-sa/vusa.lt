<template>
  <dl class="max-w-prose space-y-4 text-sm" data-slot="shared-position">
    <div v-for="part in position" :key="part.label">
      <dt class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
        {{ part.label }}
      </dt>
      <dd class="mt-1 leading-relaxed whitespace-pre-line text-foreground wrap-anywhere">
        {{ part.value }}
      </dd>
    </div>
  </dl>
</template>

<script setup lang="ts">
import type { SharedPosition } from '@/Types/PendingAgendaItem';

/** What the students wrote at the institution that passed the item on. */
defineProps<{ position: SharedPosition }>();
</script>
