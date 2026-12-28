<template>
  <SheetForm
    v-model:locale="locale"
    :created-at
    :updated-at
    :open
    :title="$t('meetings.item.manage_votes')"
    :description="$t('meetings.item.manage_votes_description')"
    :processing="form.processing"
    :dirty
    :available-locales="['lt', 'en']"
    @update:open="emit('update:open', $event)"
    @cancel="load"
    @submit="save"
  >
    <p v-if="draft.length === 0" class="border-y border-border py-3 text-sm text-muted-foreground">
      {{ $t('Nėra balsavimo rezultato') }}
    </p>

    <ol class="space-y-3">
      <li
        v-for="(vote, index) in draft"
        :key="vote.source"
        class="space-y-3 rounded-lg border border-border p-3"
        data-slot="manage-vote"
      >
        <div class="flex items-center gap-1">
          <span class="mr-auto text-sm font-semibold text-foreground">
            {{ $t('Balsavimas') }} {{ index + 1 }}
          </span>
          <Button
            v-if="draft.length > 1"
            type="button"
            variant="ghost"
            size="sm"
            voice="sentence"
            :aria-pressed="vote.is_main"
            :class="['pointer-coarse:h-11', vote.is_main ? 'text-brand' : 'text-muted-foreground']"
            data-testid="manage-vote-main"
            @click="setMain(index)"
          >
            <Star :class="['size-4', vote.is_main ? 'fill-current' : undefined]" />
            {{ vote.is_main ? $t('meetings.item.main_vote') : $t('meetings.item.make_main') }}
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="u-touch"
            :disabled="index === 0"
            :aria-label="$t('common.move_up')"
            @click="move(index, -1)"
          >
            <ChevronUp class="size-4" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="u-touch"
            :disabled="index === draft.length - 1"
            :aria-label="$t('common.move_down')"
            @click="move(index, 1)"
          >
            <ChevronDown class="size-4" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="text-muted-foreground u-touch hover:text-destructive"
            :aria-label="$t('meetings.item.remove_vote')"
            @click="remove(index)"
          >
            <Trash2 class="size-4" />
          </Button>
        </div>

        <FormFieldWrapper
          :id="`manage-vote-title-${vote.source}`"
          :label="$t('meetings.item.vote_title')"
        >
          <Input
            :id="`manage-vote-title-${vote.source}`"
            v-model="vote.title[locale]"
            maxlength="200"
          />
        </FormFieldWrapper>
        <FormFieldWrapper
          :id="`manage-vote-note-${vote.source}`"
          :label="$t('meetings.item.vote_note')"
        >
          <Textarea
            :id="`manage-vote-note-${vote.source}`"
            v-model="vote.note[locale]"
            rows="2"
            maxlength="2000"
          />
        </FormFieldWrapper>
      </li>
    </ol>
  </SheetForm>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { ChevronDown, ChevronUp, Star, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, watch } from 'vue';

import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { SheetForm } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { sameValue } from '@/Composables/mergeAgendaItem';
import type {
  AgendaItemFormData,
  EditableVote,
  TranslatedField,
} from '@/Composables/useAgendaItemAutosave';

const props = withDefaults(
  defineProps<{
    open: boolean;
    createdAt?: string | null;
    updatedAt?: string | null;
    /** The live, autosaving form: the sheet edits a draft and writes it back on save. */
    form: InertiaForm<AgendaItemFormData>;
    /** Saves the form, then calls back once the server accepted it. */
    saveThen: (callback: () => void) => void;
    /** Runs a change to the outcome, asking first when it takes a confirmation back. */
    guard?: (change: () => void) => void;
  }>(),
  {
    guard: (change: () => void) => change(),
  },
);

const emit = defineEmits<{
  'update:open': [value: boolean];
}>();

interface VoteDraft {
  /** Index into `sources`, the votes the sheet opened with. */
  source: number;
  is_main: boolean;
  title: TranslatedField;
  note: TranslatedField;
}

const fromForm = (): VoteDraft[] =>
  props.form.votes.map((vote, source) => ({
    source,
    is_main: vote.is_main ?? false,
    title: { ...vote.title },
    note: { ...vote.note },
  }));

/** The live votes themselves: a colleague may reorder, add or remove some while the sheet is open. */
let sources: EditableVote[] = [...props.form.votes];
const draft = ref<VoteDraft[]>(fromForm());
const baseline = ref(JSON.stringify(draft.value));
const locale = ref<'lt' | 'en'>('lt');

const load = () => {
  sources = [...props.form.votes];
  draft.value = fromForm();
  baseline.value = JSON.stringify(draft.value);
  locale.value = 'lt';
};

watch(
  () => props.open,
  (open) => {
    if (open) {
      load();
    }
  },
);

const dirty = computed(() => JSON.stringify(draft.value) !== baseline.value);

/** At most one main vote; toggling it off again leaves the outcome to all the votes. */
const setMain = (index: number) => {
  const makeMain = !draft.value[index]!.is_main;
  draft.value.forEach((vote, position) => {
    vote.is_main = makeMain && position === index;
  });
};

const move = (index: number, direction: -1 | 1) => {
  const destination = index + direction;
  if (destination < 0 || destination >= draft.value.length) {
    return;
  }
  const [vote] = draft.value.splice(index, 1);
  draft.value.splice(destination, 0, vote!);
};

const remove = (index: number) => {
  draft.value.splice(index, 1);
};

const apply = async () => {
  const opened = JSON.parse(baseline.value) as VoteDraft[];
  const live = [...props.form.votes];
  const kept = draft.value.flatMap((vote): EditableVote[] => {
    const target = sources[vote.source]!;
    const before = opened[vote.source]!;
    const changes = Object.fromEntries(
      (['is_main', 'title', 'note'] as const)
        .filter((key) => !sameValue(vote[key], before[key]))
        .map((key) => [key, JSON.parse(JSON.stringify(vote[key]))]),
    );
    // Removed by a colleague: only what was written here brings it back, as a new vote.
    if (!live.includes(target) && !Object.keys(changes).length) return [];

    return [Object.assign(target, changes, live.includes(target) ? {} : { id: null })];
  });
  const added = live.filter((vote) => !sources.includes(vote));
  const reordered = draft.value.some(
    (vote, index) => index > 0 && vote.source < draft.value[index - 1]!.source,
  );

  // `order` follows array position on save (useAgendaItemAutosave), so rebuilding the array is enough.
  // eslint-disable-next-line vue/no-mutating-props -- Commit the draft to the parent-owned Inertia form on save.
  props.form.votes = reordered
    ? [...kept, ...added]
    : [
        ...live.filter((vote) => kept.includes(vote) || added.includes(vote)),
        ...kept.filter((vote) => !live.includes(vote)),
      ];
  // Inertia recalculates isDirty through a watcher before saveThen decides whether to submit.
  await nextTick();

  // A rejected save never calls back, so the sheet stays open on its errors.
  props.saveThen(() => {
    baseline.value = JSON.stringify(draft.value);
    emit('update:open', false);
  });
};

const save = () => {
  const opened = JSON.parse(baseline.value) as VoteDraft[];
  const changesOutcome =
    draft.value.length !== opened.length ||
    draft.value.some((vote) => vote.is_main !== opened[vote.source]!.is_main);
  if (changesOutcome) props.guard(() => void apply());
  else void apply();
};
</script>
