<template>
  <div ref="content" class="space-y-2" data-slot="agenda-item-row-details">
    <AgendaItemTypeChoices
      v-if="editable && !form.type"
      :form
      :allowed-types
      @chosen="playTypeChoice"
    />

    <div
      v-if="form.type === 'voting' && (editing || form.votes.length)"
      :class="form.votes.length > 1 ? 'space-y-3' : 'flex items-end gap-x-6'"
    >
      <AgendaItemVotes
        :class="editing && 'w-full'"
        :form
        dense
        :editable="editing"
        :requires-student-perspective
      />
      <button
        v-if="editable && !editing"
        ref="changeButton"
        type="button"
        class="relative text-sm text-muted-foreground underline underline-offset-4 before:absolute before:-inset-3 hover:text-foreground"
        data-testid="agenda-row-change-votes"
        @click="reopen"
      >
        {{ $t('meetings.item.change_answer') }}
      </button>
    </div>

    <dl v-if="texts.length || item.position_progress" class="space-y-2">
      <div v-for="text in texts" :key="text.label" class="grid gap-x-4 sm:grid-cols-[8rem_1fr]">
        <dt class="text-xs text-muted-foreground sm:pt-0.5">
          {{ text.label }}
        </dt>
        <!-- The title leads to the whole text. -->
        <dd class="line-clamp-2 max-w-prose text-sm wrap-anywhere whitespace-pre-line">
          {{ text.value }}
        </dd>
      </div>
      <div v-if="item.position_progress" class="flex gap-4 text-sm sm:grid sm:grid-cols-[8rem_1fr]">
        <dt class="text-xs text-muted-foreground sm:pt-0.5">
          {{ $t('meetings.item.student_position') }}
        </dt>
        <dd class="tabular-nums">
          {{ item.position_progress.written }} / {{ item.position_progress.total }}
        </dd>
      </div>
    </dl>

    <p v-if="isEmpty" class="text-sm text-muted-foreground">
      {{ $t('meetings.agenda.nothing_recorded') }}
    </p>
    <AgendaItemSaveStatus
      v-if="saveStatus === 'failed'"
      :status="saveStatus"
      @retry="saveThen(() => {})"
    />
  </div>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';

import {
  agendaItemFormData,
  createVote,
  useAgendaItemAutosave,
  type AgendaItemFormData,
  type EditableAgendaItemSource,
  type SaveQueue,
} from '@/Composables/useAgendaItemAutosave';
import { getOutcomeVotes, isVoteComplete } from '@/Composables/useAgendaItemStyling';
import { useAgendaItemTypeMotion } from '@/Composables/useAgendaItemTypeMotion';
import type { FullAgendaItem } from '@/Types/MeetingPage';

import AgendaItemSaveStatus from './AgendaItemSaveStatus.vue';
import AgendaItemTypeChoices from './AgendaItemTypeChoices.vue';
import type { AgendaItemType } from './agendaItemTypes';
import AgendaItemVotes from './AgendaItemVotes.vue';

/**
 * What an agenda row shows when it is opened in its meeting. An editor records the type and the votes here; texts,
 * notes and confirming stay on the item's page. A save sends only what changed, so the list's few fields are enough.
 */
const props = defineProps<{
  item: FullAgendaItem;
  editable: boolean;
  requiresStudentPerspective: boolean;
  allowedTypes?: AgendaItemType[];
  queue: SaveQueue;
  /** Deferred props of the page a save cannot change. */
  except?: string[];
}>();

// The list's texts come in one language, so they are only shown, never sent back.
const source = (): EditableAgendaItemSource & { id: string } => ({
  ...props.item,
  description: null,
  student_position: null,
});
const initial = agendaItemFormData(source());
if (props.editable && initial.type === 'voting' && !initial.votes.length) {
  initial.votes.push(createVote());
}
const form = useForm<AgendaItemFormData>(initial);
const { saveStatus, saveThen, sendNow, hasPending, adoptServer } = useAgendaItemAutosave(
  form,
  props.item.id,
  700,
  props.except,
  props.queue,
);
watch([() => props.item, () => form.processing], ([, processing]) => {
  if (processing) return;
  adoptServer(source());
  // A vote a colleague removed while it was answered here is saved as a new one, without the title shown in one language.
  form.votes.filter((vote) => !vote.id).forEach((vote) => (vote.title = createVote().title));
  if (props.editable && form.type === 'voting' && !form.votes.length)
    adoptServer({ ...source(), votes: [createVote()] });
});

const complete = computed(() => {
  const votes = getOutcomeVotes({
    id: props.item.id,
    votes: form.votes.map(({ is_main, decision, student_vote }) => ({
      is_main,
      decision,
      student_vote,
    })),
  });

  return (
    votes.length > 0 &&
    votes.every((vote) => isVoteComplete(vote, props.requiresStudentPerspective))
  );
});
const reopened = ref(false);
const editing = computed(
  () => props.editable && form.type === 'voting' && (reopened.value || !complete.value),
);

const content = useTemplateRef<HTMLElement>('content');
const changeButton = useTemplateRef<HTMLButtonElement>('changeButton');
const firstChoice = () =>
  content.value?.querySelector<HTMLElement>('[data-row] [aria-pressed], [data-row] button');
const reopen = async () => {
  reopened.value = true;
  await nextTick();
  firstChoice()?.focus({ preventScroll: true });
};
// The last answer folds the choices into one line; focus stays in the row.
watch(editing, async (now, before) => {
  const hadFocus = content.value?.contains(document.activeElement);
  await nextTick();
  if (before && !now && hadFocus) changeButton.value?.focus({ preventScroll: true });
});

const playTypeMotion = useAgendaItemTypeMotion(() => content.value);
const titleLink = () => content.value?.closest('[data-row-key]')?.querySelector<HTMLElement>('a');
const playTypeChoice = (button: HTMLElement) =>
  playTypeMotion(button, () => firstChoice() ?? titleLink());

const texts = computed(() =>
  [
    { label: $t('meetings.item.description'), value: props.item.description },
    { label: $t('meetings.item.student_position'), value: props.item.student_position },
  ].filter((text): text is { label: string; value: string } => Boolean(text.value)),
);
const isEmpty = computed(
  () =>
    !texts.value.length &&
    !props.item.position_progress &&
    !(form.type === 'voting' && form.votes.length) &&
    !(props.editable && !form.type),
);

defineExpose({ hasPending, saveThen, sendNow });
</script>
