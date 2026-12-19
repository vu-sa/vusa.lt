<template>
  <section v-if="rows.length > 0" class="flex flex-col gap-3" data-slot="overview-status-list" :aria-labelledby="headingId">
    <h2
      :id="headingId"
      :class="['flex items-center gap-2 border-b border-border pb-3 font-semibold text-foreground', editorial ? 'text-lg tracking-tight' : 'text-sm uppercase tracking-[0.06em]']"
    >
      <CircleCheck v-if="!editorial" class="size-4 shrink-0 text-brand" aria-hidden="true" />
      {{ $t('shell.chrome.all_clear') }}
    </h2>
    <ul :class="editorial ? 'flex flex-wrap gap-x-6 gap-y-2' : 'divide-y divide-border/60'">
      <li v-for="entry in rows" :key="entry.id" class="flex items-start text-sm" :class="editorial ? 'gap-2' : 'gap-3 py-3'">
        <component
          :is="editorial ? CircleCheck : (entry.icon ?? CircleCheck)"
          class="mt-0.5 size-4 shrink-0"
          :class="editorial ? 'text-status-success' : 'text-muted-foreground'"
          aria-hidden="true"
        />
        <span class="min-w-0 flex-1">
          <span class="font-semibold text-foreground">{{ entry.title }}</span>
          <span v-if="entry.emptyText" class="text-muted-foreground"> — {{ entry.emptyText }}</span>
        </span>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { trans as $t } from 'laravel-vue-i18n';
import { CircleCheck } from '@lucide/vue';
import { computed, inject, onBeforeUnmount, useId } from 'vue';

import { OVERVIEW_STATUS_KEY, type OverviewStatusEntry } from './overviewStatus';

const props = defineProps<{
  editorial?: boolean;
  /** Omit inside an OverviewPage to place the page's list here instead of at its end. */
  entries?: (OverviewStatusEntry & { id: string })[];
}>();

const registry = props.entries ? null : inject(OVERVIEW_STATUS_KEY, null);

if (registry) {
  registry.placed.value++;
  onBeforeUnmount(() => registry.placed.value--);
}

const rows = computed(() => props.entries
  ?? [...(registry?.entries ?? [])].map(([id, entry]) => ({ id, ...entry })));

const headingId = useId();
</script>
