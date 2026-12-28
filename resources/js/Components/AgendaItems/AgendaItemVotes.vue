<template>
  <div ref="root" data-slot="agenda-item-votes" class="space-y-3">
    <p
      v-if="form.votes.length === 0"
      class="border-y border-border py-3 text-sm text-muted-foreground"
    >
      {{ $t('Nėra balsavimo rezultato') }}
    </p>

    <ol v-else class="space-y-3">
      <li
        v-for="(vote, index) in form.votes"
        :key="keyFor(vote)"
        :class="dense ? 'space-y-2' : 'space-y-4 u-panel p-4'"
        data-slot="agenda-item-vote"
      >
        <div v-if="form.votes.length > 1 || voteTitle(vote)" class="space-y-1.5">
          <p
            v-if="form.votes.length > 1"
            class="flex items-center gap-2 text-sm font-semibold text-foreground"
          >
            {{ $t('Balsavimas') }} {{ index + 1 }}
            <span
              v-if="vote.is_main"
              class="inline-flex items-center gap-1 rounded-md border border-border px-1.5 py-0.5 text-xs font-medium text-brand"
            >
              <Star class="size-3.5 fill-current" aria-hidden="true" />
              {{ $t('meetings.item.main_vote') }}
            </span>
          </p>

          <!-- Titles are rare, so they are edited in "Tvarkyti balsavimus" rather than on every card. -->
          <p v-if="voteTitle(vote)" class="text-sm text-foreground">
            {{ voteTitle(vote) }}
          </p>
        </div>

        <label
          v-if="editable && !dense"
          class="flex w-fit cursor-pointer items-center gap-3 text-sm text-foreground pointer-coarse:min-h-11"
        >
          <Switch
            :model-value="vote.is_consensus ?? false"
            @update:model-value="(value: boolean) => setConsensus(vote, value)"
          />
          <Handshake class="size-4 text-muted-foreground" aria-hidden="true" />
          {{ $t('meetings.item.consensus') }}
        </label>
        <p v-else-if="vote.is_consensus" class="flex items-center gap-2 text-sm text-foreground">
          <Handshake class="size-4 text-muted-foreground" aria-hidden="true" />
          {{ $t('meetings.item.consensus') }}
        </p>

        <div
          :class="
            dense && !editable
              ? 'flex flex-wrap gap-x-5 gap-y-2 sm:gap-x-6'
              : dense
                ? 'space-y-2'
                : 'space-y-3'
          "
        >
          <div
            v-for="row in rowsFor(vote)"
            :key="row.key"
            :class="
              dense
                ? editable
                  ? 'grid gap-1 sm:grid-cols-[8rem_1fr] sm:items-center sm:gap-x-4'
                  : 'flex gap-1 max-sm:flex-col sm:items-center sm:gap-2'
                : [
                    'grid gap-2 sm:grid-cols-[10rem_1fr] sm:gap-x-4',
                    row.optional ? 'border-t border-border pt-3 sm:items-center' : 'sm:items-start',
                  ]
            "
            :data-testid="`vote-row-${row.key}`"
            :data-row="rowKey(vote, row.key)"
          >
            <span v-if="row.optional" class="flex items-center gap-1 text-sm text-muted-foreground">
              {{ row.label }}
              <InfoHint :title="row.label" :text="$t('voting.field_student_benefit_tooltip')" />
            </span>
            <span
              v-else
              :class="
                dense
                  ? 'text-xs text-muted-foreground'
                  : 'text-sm font-medium text-muted-foreground sm:pt-3'
              "
              >{{ row.label }}</span
            >

            <template v-if="editable">
              <!-- An answered row collapses to its answer; tapping it brings the choices back. -->
              <button
                v-if="!isOpen(vote, row.key)"
                type="button"
                :class="[
                  'relative flex min-w-0 items-center gap-2 rounded-md border px-3 text-left text-sm font-medium transition-colors',
                  row.optional || dense
                    ? ['min-h-9 max-w-full py-1 pointer-coarse:min-h-11', row.optional && 'w-fit']
                    : 'min-h-11 py-2 pointer-coarse:min-h-12',
                  'focus-visible:ring-2 focus-visible:ring-brand/40 focus-visible:outline-none',
                  statusRoleClasses[chosen(row, vote[row.key])!.role],
                ]"
                :data-testid="`vote-${row.key}-answer`"
                @click="open(vote, row.key)"
              >
                <span class="sr-only">{{ row.label }}:</span>
                <component
                  :is="chosen(row, vote[row.key])!.icon"
                  class="size-4 shrink-0"
                  aria-hidden="true"
                />
                <span class="min-w-0 flex-1 truncate">{{ chosen(row, vote[row.key])!.label }}</span>
                <span class="flex shrink-0 items-center gap-1 text-xs font-normal">
                  {{ $t('meetings.item.change_answer') }}
                  <ChevronDown class="size-3.5" aria-hidden="true" />
                </span>
              </button>

              <div v-else class="space-y-1.5">
                <div
                  :class="row.optional ? 'flex flex-wrap gap-1.5' : 'grid grid-cols-3 gap-1.5'"
                  role="group"
                  :aria-label="row.label"
                >
                  <button
                    v-for="option in row.options"
                    :key="String(option.value)"
                    type="button"
                    :aria-pressed="vote[row.key] === option.value"
                    :data-testid="`vote-${row.key}-${option.value}`"
                    :class="[
                      'flex min-w-0 items-center justify-center gap-1.5 rounded-md border text-sm transition-colors max-sm:gap-1',
                      row.optional
                        ? 'min-h-9 px-2.5 py-1 pointer-coarse:min-h-11'
                        : dense
                          ? 'min-h-9 px-2 py-1 font-medium max-sm:px-1 pointer-coarse:min-h-11'
                          : 'min-h-11 px-2 py-2 font-medium max-sm:px-1 pointer-coarse:min-h-12',
                      'focus-visible:ring-2 focus-visible:ring-brand/40 focus-visible:outline-none',
                      optionClass(vote, row.key, option),
                    ]"
                    @click="choose(vote, row.key, option.value)"
                  >
                    <component :is="option.icon" class="size-4 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ option.label }}</span>
                  </button>
                </div>
                <button
                  v-if="vote[row.key] !== null && vote[row.key] !== undefined"
                  type="button"
                  class="text-xs text-muted-foreground underline underline-offset-4 hover:text-foreground pointer-coarse:min-h-11"
                  :data-testid="`vote-${row.key}-clear`"
                  @click="answer(vote, row.key, null)"
                >
                  {{ $t('common.clear') }}
                </button>
              </div>
            </template>
            <StatusBadge
              v-else
              :status="readStatus(row, vote[row.key])"
              :class="dense ? undefined : row.optional ? 'w-fit' : 'sm:mt-2.5'"
            />
          </div>
        </div>

        <div
          v-if="!dense && voteNote(vote)"
          class="grid gap-x-4 gap-y-1 border-t border-border pt-3 text-sm sm:grid-cols-[10rem_minmax(0,1fr)]"
          data-slot="vote-note"
        >
          <span class="font-medium text-muted-foreground">{{ $t('meetings.item.vote_note') }}</span>
          <p class="max-w-prose wrap-anywhere whitespace-pre-line text-foreground">
            {{ voteNote(vote) }}
          </p>
        </div>
      </li>
    </ol>

    <!-- One vote is the rule, so its section header holds these behind ⋯. -->
    <div
      v-if="editable && !dense && form.votes.length !== 1"
      class="flex flex-wrap items-center gap-2"
    >
      <Button variant="outline" size="sm" voice="sentence" @click="addVote">
        <Plus class="size-4" />
        {{ entityText('add', 'vote') }}
      </Button>
      <Button
        v-if="form.votes.length"
        variant="ghost"
        size="sm"
        voice="sentence"
        class="text-muted-foreground"
        @click="emit('manage')"
      >
        <Settings2 class="size-4" />
        {{ $t('meetings.item.manage_votes') }}
      </Button>
    </div>
  </div>
</template>

<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import {
  ChevronDown,
  CircleCheck,
  CircleDashed,
  CircleMinus,
  CircleX,
  Handshake,
  Plus,
  Settings2,
  Star,
  ThumbsDown,
  ThumbsUp,
} from '@lucide/vue';
import { usePreferredReducedMotion } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, nextTick, ref, useTemplateRef, type Component } from 'vue';

import { InfoHint, StatusBadge } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { Switch } from '@/Components/ui/switch';
import {
  createVote,
  type AgendaItemFormData,
  type EditableVote,
  type VoteValue,
} from '@/Composables/useAgendaItemAutosave';
import { isUnexpectedBenefit } from '@/Composables/useAgendaItemStyling';
import { EASE } from '@/Composables/useLiveRowMotion';
import { useToasts } from '@/Composables/useToasts';
import {
  statusRoleClasses,
  type StatusPresentation,
  type StatusRole,
} from '@/Constants/statusIcons';
import { entityText } from '@/Utils/entityText';

const props = withDefaults(
  defineProps<{
    form: InertiaForm<AgendaItemFormData>;
    /** Big tap choices that autosave; otherwise each answer reads as a status badge. */
    editable?: boolean;
    /** False for VU SA's own bodies: they record only the outcome, not a student position. */
    requiresStudentPerspective?: boolean;
    /** Inside a list row: only the decision and the students' vote, without panels. */
    dense?: boolean;
    /** Runs a change to the outcome, asking first when it takes a confirmation back. */
    guard?: (change: () => void) => void;
  }>(),
  {
    editable: false,
    requiresStudentPerspective: true,
    guard: (change: () => void) => change(),
  },
);

const emit = defineEmits<{
  manage: [];
  /** An unlikely student benefit was confirmed, so its reason is worth writing down. */
  unexpectedBenefit: [];
}>();

type VoteField = 'decision' | 'student_vote' | 'student_benefit';

interface VoteOption {
  value: VoteValue;
  label: string;
  icon: Component;
  role: StatusRole;
}

interface VoteRow {
  key: VoteField;
  label: string;
  /** The recordable answers; an empty row already means "not recorded". */
  options: VoteOption[];
  /** What a reader sees for an empty row; an optional row is left out instead. */
  unanswered?: VoteOption;
  /** A judgement nobody has to record, so it never looks missing. */
  optional?: boolean;
}

/** Unchosen options are outlined, so only the recorded answer carries colour. */
const INACTIVE_OPTION_CLASS =
  'border-border bg-background text-muted-foreground hover:border-foreground/30 hover:text-foreground';

const option = (
  value: VoteValue,
  label: string,
  icon: Component,
  role: StatusRole,
): VoteOption => ({ value, label, icon, role });

const decisionRow: VoteRow = {
  key: 'decision',
  label: $t('Sprendimas'),
  options: [
    option('positive', $t('Priimtas'), CircleCheck, 'success'),
    option('negative', $t('Nepriimtas'), CircleX, 'danger'),
    option('neutral', $t('Susilaikyta'), CircleMinus, 'neutral'),
  ],
  unanswered: option(null, $t('Nefiksuota'), CircleDashed, 'attention'),
};

const studentVoteRow: VoteRow = {
  key: 'student_vote',
  label: $t('Studentų balsas'),
  options: [
    option('positive', $t('Pritarė'), CircleCheck, 'success'),
    option('negative', $t('Nepritarė'), CircleX, 'danger'),
    option('neutral', $t('Susilaikė'), CircleMinus, 'neutral'),
  ],
  unanswered: option(null, $t('Nebalsuota'), CircleDashed, 'attention'),
};

const benefitRow: VoteRow = {
  key: 'student_benefit',
  optional: true,
  label: $t('Nauda studentams'),
  options: [
    option('positive', $t('Palanku'), ThumbsUp, 'success'),
    option('negative', $t('Nepalanku'), ThumbsDown, 'danger'),
    option('neutral', $t('Neutralu'), CircleMinus, 'neutral'),
  ],
};

const voteRows = computed<VoteRow[]>(() =>
  props.requiresStudentPerspective ? [decisionRow, studentVoteRow, benefitRow] : [decisionRow],
);

const rowsFor = (vote: EditableVote) =>
  voteRows.value.filter((row) =>
    row.optional ? !props.dense && (props.editable || chosen(row, vote[row.key])) : true,
  );

const chosen = (row: VoteRow, value: VoteValue | undefined): VoteOption | undefined =>
  row.options.find((candidate) => candidate.value === value);

const readStatus = (row: VoteRow, value: VoteValue | undefined): StatusPresentation => {
  const picked = (chosen(row, value) ?? row.unanswered)!;

  return {
    label: picked.label,
    role: picked.role,
    icon: picked.icon as StatusPresentation['icon'],
  };
};

// The read view is Lithuanian-first; English only fills a vote that has no Lithuanian text.
const voteTitle = (vote: EditableVote) => vote.title.lt || vote.title.en;
const voteNote = (vote: EditableVote) => vote.note.lt || vote.note.en;

/** Identity that survives reordering; a new vote has no id until it is saved. */
const keys = new WeakMap<object, string>();
let keySeq = 0;
const keyFor = (vote: EditableVote): string => {
  let key = keys.get(vote);
  if (!key) {
    key = `vote-${(keySeq += 1)}`;
    keys.set(vote, key);
  }
  return key;
};

/** One answered row reopened at a time, so the card never shows every choice at once. */
const openRow = ref<string | null>(null);
const rowKey = (vote: EditableVote, field: VoteField) => `${keyFor(vote)}:${field}`;

const isOpen = (vote: EditableVote, field: VoteField) =>
  vote[field] === null || vote[field] === undefined || openRow.value === rowKey(vote, field);

const reducedMotion = usePreferredReducedMotion();
const root = useTemplateRef<HTMLElement>('root');
/** The tapped button is replaced, so focus moves to what took its place in the same row. */
const focusRow = async (vote: EditableVote, field: VoteField, from?: DOMRect) => {
  await nextTick();
  const row = root.value?.querySelector(`[data-row="${rowKey(vote, field)}"]`);
  const target =
    row?.querySelector<HTMLElement>('[data-testid$="-answer"], [aria-pressed="true"]') ??
    row?.querySelector<HTMLElement>('[aria-pressed]');
  target?.focus({ preventScroll: true });
  if (from && target && reducedMotion.value !== 'reduce' && typeof target.animate === 'function') {
    const to = target.getBoundingClientRect();
    const inset = [from.left - to.left, to.right - from.right].map(
      (side) => `${Math.max(0, side)}px`,
    );
    target.animate(
      [
        { clipPath: `inset(0 ${inset[1]} 0 ${inset[0]} round 6px)` },
        { clipPath: 'inset(0 0 0 0 round 6px)' },
      ],
      { duration: 250, easing: EASE },
    );
  }
};

const open = (vote: EditableVote, field: VoteField) => {
  openRow.value = rowKey(vote, field);
  void focusRow(vote, field);
};

const sameAnswer = (a: VoteValue | undefined, b: VoteValue) => (a ?? null) === b;

/** Consensus means adopted with the students for it; benefit is a separate judgement. */
const matchesConsensus = (vote: EditableVote) =>
  vote.decision === 'positive' &&
  (!props.requiresStudentPerspective || vote.student_vote === 'positive');

const answer = (vote: EditableVote, field: VoteField, value: VoteValue, answered?: () => void) => {
  const change = () => {
    // The answer grows out of the tapped option.
    const from = value
      ? root.value
          ?.querySelector(
            `[data-row="${rowKey(vote, field)}"] [data-testid="vote-${field}-${value}"]`,
          )
          ?.getBoundingClientRect()
      : undefined;
    vote[field] = value;
    openRow.value = null;
    if (vote.is_consensus && !matchesConsensus(vote)) {
      vote.is_consensus = false;
    }
    void focusRow(vote, field, from);
    answered?.();
  };

  if (sameAnswer(vote[field], value)) change();
  else props.guard(change);
};

const isUnexpected = (vote: EditableVote, field: VoteField, value: VoteValue) =>
  field === 'student_benefit' && isUnexpectedBenefit(vote, value);

const optionClass = (vote: EditableVote, field: VoteField, { value, role }: VoteOption) => {
  if (vote[field] === value) return statusRoleClasses[role];

  return isUnexpected(vote, field, value)
    ? [INACTIVE_OPTION_CLASS, 'border-dashed']
    : INACTIVE_OPTION_CLASS;
};

const toasts = useToasts();
/** The unlikely answer already asked about; another decision or vote makes it a new question. */
const askedAbout = ref<string | null>(null);

const choose = (vote: EditableVote, field: VoteField, value: VoteValue) => {
  if (!isUnexpected(vote, field, value) || vote[field] === value) {
    answer(vote, field, value);
    return;
  }

  const question = [keyFor(vote), vote.decision, vote.student_vote, value].join(':');
  if (askedAbout.value !== question) {
    askedAbout.value = question;
    const adopted = vote.decision === 'positive';
    const votedFor = vote.student_vote === 'positive';
    toasts.warning(
      $t(
        value === 'positive'
          ? 'voting.unexpected_benefit.positive'
          : 'voting.unexpected_benefit.negative',
      ),
      {
        description: $t(
          adopted
            ? votedFor
              ? 'voting.unexpected_benefit.adopted_for'
              : 'voting.unexpected_benefit.adopted_against'
            : votedFor
              ? 'voting.unexpected_benefit.refused_for'
              : 'voting.unexpected_benefit.refused_against',
        ),
      },
    );
    return;
  }

  askedAbout.value = null;
  answer(vote, field, value, () => emit('unexpectedBenefit'));
};

const setConsensus = (vote: EditableVote, value: boolean) =>
  props.guard(() => {
    vote.is_consensus = value;
    openRow.value = null;
    if (!value) {
      return;
    }

    vote.decision = 'positive';
    if (props.requiresStudentPerspective) {
      vote.student_vote = 'positive';
    }
  });

const addVote = () =>
  props.guard(() => {
    // eslint-disable-next-line vue/no-mutating-props -- Parent-owned Inertia form holds the live vote list.
    props.form.votes.push(createVote());
  });

defineExpose({ addVote });
</script>
