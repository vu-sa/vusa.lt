<template>
  <div v-if="form.type === 'voting'" data-slot="agenda-item-body" class="space-y-8">
    <section
      id="agenda-item-votes"
      aria-labelledby="agenda-item-votes-title"
      class="space-y-3"
    >
      <div :class="HEADER_CLASS">
        <h3 id="agenda-item-votes-title" :class="HEADING_CLASS">
          <Vote class="size-4 shrink-0 text-brand" aria-hidden="true" />
          {{ $t('meetings.item.outcome') }}
        </h3>
        <AdminVotingHelpButton />
      </div>
      <AgendaItemVotes :form :editable :requires-student-perspective @manage="emit('manageVotes')" @unexpected-benefit="emit('unexpectedBenefit')" />
      <p v-if="nextIfAdopted.length" class="flex items-start gap-2 text-sm text-muted-foreground" data-testid="agenda-item-if-adopted">
        <CornerUpRight class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span class="min-w-0 wrap-anywhere">{{ $t('agenda_confirmation.if_adopted', { institutions: nextIfAdopted.join(', ') }) }}</span>
      </p>
    </section>
  </div>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { CornerUpRight, Vote } from '@lucide/vue';

import AdminVotingHelpButton from '@/Components/AgendaItems/AdminVotingHelpButton.vue';
import AgendaItemVotes from '@/Components/AgendaItems/AgendaItemVotes.vue';
import type { AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';

withDefaults(defineProps<{
  form: InertiaForm<AgendaItemFormData>;
  /** Live controls that autosave; without it the same layout reads as text and badges. */
  editable?: boolean;
  /** False for VU SA's own bodies: only the outcome is recorded, not a student position. */
  requiresStudentPerspective?: boolean;
  /** Bodies that consider the item next if it is adopted. */
  nextIfAdopted?: string[];
}>(), {
  editable: false,
  nextIfAdopted: () => [],
  requiresStudentPerspective: true,
});

const emit = defineEmits<{
  manageVotes: [];
  unexpectedBenefit: [];
}>();

// The branded section heading (OverviewSection's home variant), kept inline for the anchors.
const HEADER_CLASS = 'flex items-center justify-between gap-3';
const HEADING_CLASS = 'flex items-center gap-2 text-sm u-caps text-foreground';
</script>
