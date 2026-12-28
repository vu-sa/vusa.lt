<template>
  <div v-if="form.type === 'voting'" data-slot="agenda-item-body" class="space-y-8">
    <section id="agenda-item-votes" aria-labelledby="agenda-item-votes-title" class="space-y-3">
      <div :class="HEADER_CLASS">
        <h2 id="agenda-item-votes-title" :class="HEADING_CLASS">
          <Vote class="size-4 shrink-0 text-brand" aria-hidden="true" />
          {{ $t('meetings.item.outcome') }}
        </h2>
        <!-- Taller than the heading; the other sections' gap stays the same. -->
        <div class="-my-2 flex items-center gap-1">
          <AdminVotingHelpButton />
          <DropdownMenu v-if="editable && form.votes.length === 1">
            <DropdownMenuTrigger as-child>
              <button
                type="button"
                :class="inlineIconButtonClass"
                :aria-label="$t('meetings.item.manage_votes')"
                data-testid="agenda-item-votes-menu"
              >
                <Ellipsis class="size-4" aria-hidden="true" />
              </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
              <DropdownMenuItem @select="votes?.addVote()">
                <Plus class="size-4" aria-hidden="true" />
                {{ entityText('add', 'vote') }}
              </DropdownMenuItem>
              <DropdownMenuItem @select="emit('manageVotes')">
                <Settings2 class="size-4" aria-hidden="true" />
                {{ $t('meetings.item.manage_votes') }}
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </div>
      <AgendaItemVotes
        ref="votes"
        :form
        :editable
        :requires-student-perspective
        :guard
        @manage="emit('manageVotes')"
        @unexpected-benefit="emit('unexpectedBenefit')"
      />
    </section>
  </div>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { Ellipsis, Plus, Settings2, Vote } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { useTemplateRef } from 'vue';

import AdminVotingHelpButton from '@/Components/AgendaItems/AdminVotingHelpButton.vue';
import AgendaItemVotes from '@/Components/AgendaItems/AgendaItemVotes.vue';
import { inlineIconButtonClass } from '@/Components/ui/control';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import type { AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import { entityText } from '@/Utils/entityText';

withDefaults(
  defineProps<{
    form: InertiaForm<AgendaItemFormData>;
    /** Live controls that autosave; without it the same layout reads as text and badges. */
    editable?: boolean;
    /** False for VU SA's own bodies: only the outcome is recorded, not a student position. */
    requiresStudentPerspective?: boolean;
    guard?: (change: () => void) => void;
  }>(),
  {
    editable: false,
    requiresStudentPerspective: true,
    guard: undefined,
  },
);

const emit = defineEmits<{
  manageVotes: [];
  unexpectedBenefit: [];
}>();

const votes = useTemplateRef<InstanceType<typeof AgendaItemVotes>>('votes');

// The branded section heading (OverviewSection's home variant), kept inline for the anchors.
const HEADER_CLASS = 'flex items-center justify-between gap-3';
const HEADING_CLASS = 'flex items-center gap-2 text-sm u-caps text-foreground';
</script>
