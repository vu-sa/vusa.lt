<template>
  <!-- Solid: a step the record needs. Dashed: an empty slot that would only enrich it. -->
  <ul v-if="actions.length || fillActions.length" class="flex flex-wrap items-center gap-2" data-slot="record-next-action-list">
    <li v-for="action in actions" :key="action.key">
      <Button
        variant="outline"
        size="sm"
        voice="sentence"
        :class="[
          'pointer-coarse:h-11 backdrop-blur-sm [.a11y-contrast_&]:backdrop-blur-none',
          action.attention
            ? 'border-brand bg-brand/5 text-brand hover:bg-brand/10 motion-safe:animate-attention-wash [.a11y-contrast_&]:bg-background'
            : action.tone === 'attention'
              ? 'border-status-attention-border bg-status-attention-surface/75 text-status-attention hover:border-status-attention hover:bg-status-attention-surface hover:text-status-attention [.a11y-contrast_&]:bg-status-attention-surface'
              : 'bg-card/55 [.a11y-contrast_&]:bg-card',
        ]"
        :data-attention="action.attention || undefined"
        :data-testid="`record-next-action-${action.key}`"
        @click="action.run()"
      >
        <component :is="action.icon" v-if="action.icon" class="size-4" aria-hidden="true" />
        <span>{{ action.label }}</span>
        <span v-if="action.count != null" class="tabular-nums opacity-75">· {{ action.count }}</span>
      </Button>
    </li>
    <li v-if="actions.length && fillActions.length" role="separator" aria-orientation="vertical" class="mx-1 h-6 w-px bg-border" />
    <li v-for="entry in fillActions" :key="entry.id">
      <FillActionButton :label="entry.action.label" :icon="entry.action.icon" :data-testid="`record-fill-action-${entry.id}`" @click="entry.action.run()" />
    </li>
  </ul>
</template>

<script setup lang="ts">
import { computed, inject, type Component } from 'vue';

import { Button } from '@/Components/ui/button';

import FillActionButton from './FillActionButton.vue';
import { OVERVIEW_STATUS_KEY, type OverviewStatusEntry } from './overviewStatus';

export interface RecordNextAction {
  key: string;
  label: string;
  icon?: Component;
  /** Quiet inline count beside the label, e.g. incomplete tasks. */
  count?: number | null;
  /** The record is blocked on this step: outline it in brand, not as a second primary button. */
  attention?: boolean;
  /** Soft status tint for non-blocking workflow reminders (e.g. uploading a missing protocol). */
  tone?: 'attention';
  run: () => void;
}

const props = withDefaults(defineProps<{
  /** Steps the record needs, ahead of the empty sections' fill-in actions. */
  actions?: RecordNextAction[];
  /** Fill-ins for parts the page hides while empty (a tab), beside those empty sections register. */
  fill?: RecordNextAction[];
}>(), {
  actions: () => [],
  fill: () => [],
});

// Empty `OverviewSection`s register here through the page's status registry; one without an action
// (a viewer who cannot fill it) is simply left out.
const registry = inject(OVERVIEW_STATUS_KEY, null);

const fillActions = computed(() => [
  ...props.fill.map(action => ({ id: action.key, action: { label: action.label, icon: action.icon, run: action.run } })),
  ...[...(registry?.entries ?? [])]
    .filter((pair): pair is [string, OverviewStatusEntry & { action: NonNullable<OverviewStatusEntry['action']> }] => Boolean(pair[1].action))
    .map(([id, entry]) => ({ id, action: entry.action })),
]);
</script>
