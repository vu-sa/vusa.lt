<template>
  <div data-slot="templated-agenda-rows" class="space-y-3">
    <PendingAgendaPicker v-if="pending" v-model="rows" :pending class="pb-3" />

    <ol v-if="rows.length" class="divide-y divide-border border-y border-border">
      <li
        v-for="(row, index) in rows"
        :key="row.key"
        class="flex gap-3 py-3"
        :data-kind="row.kind"
        data-testid="templated-agenda-row"
      >
        <span class="w-5 shrink-0 pt-3 text-right text-sm text-muted-foreground tabular-nums"
          >{{ index + 1 }}.</span
        >

        <div v-if="row.kind === 'template'" class="min-w-0 flex-1 space-y-2">
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-3 text-sm">
            <p class="font-medium text-foreground">
              {{ schemaOf(row)?.label }}
            </p>
            <p
              v-if="schemaOf(row)?.always_private"
              class="flex items-center gap-1 text-xs text-muted-foreground"
              data-testid="templated-rows-private"
            >
              <Lock class="size-3.5" aria-hidden="true" />
              {{ $t('agenda_templates.ui.private_short') }}
            </p>
            <p
              v-if="row.originName"
              class="text-xs text-muted-foreground"
              data-testid="templated-row-origin"
            >
              {{ $t('pending_agenda.from', { institution: row.originName }) }}
            </p>
            <span v-if="row.startTime" class="text-xs text-muted-foreground tabular-nums">
              {{ row.endTime ? `${row.startTime}–${row.endTime}` : row.startTime }}
            </span>
          </div>
          <template v-for="field in textFields(row)" :key="field.key">
            <Input
              :model-value="row.data[field.key] ?? ''"
              :placeholder="field.label"
              :aria-label="field.label"
              :aria-invalid="Boolean(errorFor(index, field.key))"
              :maxlength="field.max_length ?? undefined"
              autocomplete="off"
              :data-field="field.key"
              :aria-describedby="helpFor(row, field) ? `${row.key}-${field.key}-help` : undefined"
              @update:model-value="(value: string | number) => setField(index, field.key, value)"
            />
            <p
              v-if="helpFor(row, field)"
              :id="`${row.key}-${field.key}-help`"
              class="text-xs text-muted-foreground"
            >
              {{ field.help }}
            </p>
          </template>
          <div class="grid gap-2 sm:grid-cols-2">
            <NativeSelect
              v-for="field in selectFields(row)"
              :key="field.key"
              :model-value="row.data[field.key] ?? ''"
              :options="field.options"
              :placeholder="field.label"
              :aria-label="field.label"
              :error="errorFor(index, field.key)"
              :data-field="field.key"
              @update:model-value="
                (value: string | number | null | undefined) => setField(index, field.key, value)
              "
            />
          </div>
          <p
            v-for="message in rowErrors(index)"
            :key="message"
            class="text-sm text-destructive"
            role="alert"
          >
            {{ message }}
          </p>
        </div>

        <div v-else class="min-w-0 flex-1">
          <Input
            :model-value="row.title"
            :placeholder="$t('action_window.meeting.agenda.placeholder')"
            :aria-label="$t('agenda_templates.ui.plain')"
            @update:model-value="(value: string | number) => setTitle(index, String(value))"
          />
          <StudentNumberWarning v-if="!row.is_private" class="mt-2" :texts="[row.title]" />
          <p
            v-for="message in rowErrors(index)"
            :key="message"
            class="mt-2 text-sm text-destructive"
            role="alert"
          >
            {{ message }}
          </p>
        </div>

        <div class="mt-1 flex shrink-0 items-start gap-1">
          <Button
            v-if="canTogglePrivate(row)"
            type="button"
            data-action="toggle-private"
            :variant="row.is_private ? 'outline' : 'ghost'"
            size="icon"
            :class="[
              'shrink-0',
              row.is_private
                ? 'border-status-attention-border bg-status-attention-surface text-status-attention hover:border-status-attention'
                : 'text-muted-foreground hover:text-foreground',
            ]"
            :aria-pressed="Boolean(row.is_private)"
            :aria-label="
              row.is_private
                ? $t('meetings.privacy.mark_public')
                : $t('meetings.privacy.mark_private')
            "
            :title="
              row.is_private
                ? $t('meetings.privacy.internal_only')
                : $t('meetings.privacy.mark_private')
            "
            @click="togglePrivate(index)"
          >
            <Lock v-if="row.is_private" class="size-4" aria-hidden="true" />
            <LockOpen v-else class="size-4" aria-hidden="true" />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon"
            class="shrink-0 text-muted-foreground hover:text-destructive"
            :aria-label="$t('common.remove_row')"
            data-action="remove-row"
            @click="remove(index)"
          >
            <X class="size-4" />
          </Button>
        </div>
      </li>
    </ol>

    <AgendaTemplateChoices :schemas :compact="rows.length > 0" @choose="add" />

    <p
      v-if="rows.some(canTogglePrivate)"
      class="text-xs text-muted-foreground"
      data-testid="templated-rows-plain-hint"
    >
      {{ $t('meetings.privacy.creation_hint') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { Lock, LockOpen, X } from '@lucide/vue';
import { computed } from 'vue';

import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';
import type { PendingAgendaItems } from '@/Types/PendingAgendaItem';

import AgendaTemplateChoices from './AgendaTemplateChoices.vue';
import type { AgendaTemplateField, AgendaTemplateSchema } from './agendaTemplates';
import PendingAgendaPicker from './PendingAgendaPicker.vue';
import StudentNumberWarning from './StudentNumberWarning.vue';
import { filledTemplatedRows, newAgendaRow, type TemplatedAgendaRow } from './templatedAgendaRows';

const props = withDefaults(
  defineProps<{
    schemas: AgendaTemplateSchema[];
    /** Items other bodies passed on to this one. */
    pending?: PendingAgendaItems | null;
    /** Server errors for the rows, keyed `{errorPrefix}.{index}.{field}`. */
    errors?: Partial<Record<string, string>>;
    errorPrefix?: string;
  }>(),
  {
    pending: null,
    errors: () => ({}),
    errorPrefix: 'templateData',
  },
);

const rows = defineModel<TemplatedAgendaRow[]>({ required: true });

const schemaOf = (row: TemplatedAgendaRow) =>
  row.kind === 'template'
    ? [...props.schemas, ...(props.pending?.schemas ?? [])].find(
        (schema) => schema.key === row.template,
      )
    : undefined;

// What identifies the item, and whatever the server requires; the rest is filled in on the item after the sitting.
const identityFields = (row: TemplatedAgendaRow) => {
  const schema = schemaOf(row);
  return schema?.fields.filter((field) => field.group === null || field.required) ?? [];
};
const textFields = (row: TemplatedAgendaRow) =>
  identityFields(row).filter((field) => field.kind !== 'select');
const selectFields = (row: TemplatedAgendaRow) =>
  identityFields(row).filter((field) => field.kind === 'select');

/** Items that may be public say what not to write; always-private ones keep the row short. */
const helpFor = (row: TemplatedAgendaRow, field: AgendaTemplateField) =>
  schemaOf(row)?.always_private ? null : field.help;

const replace = (index: number, row: TemplatedAgendaRow) => {
  rows.value = rows.value.map((current, i) => (i === index ? row : current));
};

const setField = (index: number, key: string, value: string | number | null | undefined) => {
  const row = rows.value[index];
  if (row?.kind !== 'template') return;
  const text = value === null || value === undefined ? '' : String(value);
  replace(index, { ...row, data: { ...row.data, [key]: text === '' ? null : text } });
};

const setTitle = (index: number, title: string) => {
  const row = rows.value[index];
  if (row?.kind !== 'other') return;
  replace(index, { ...row, title });
};

const canTogglePrivate = (row: TemplatedAgendaRow) =>
  row.kind === 'other' || !schemaOf(row)?.always_private;

const togglePrivate = (index: number) => {
  const row = rows.value[index];
  if (!row || !canTogglePrivate(row)) return;
  replace(index, { ...row, is_private: !row.is_private });
};

const add = (template: string | null) => {
  rows.value = [
    ...rows.value,
    newAgendaRow(props.schemas.find((schema) => schema.key === template) ?? null),
  ];
};

const remove = (index: number) => {
  rows.value = rows.value.filter((_, i) => i !== index);
};

// Blank rows are dropped before posting, so the server numbers rows by their place among the filled ones.
const payloadIndex = computed(() => {
  const filled = filledTemplatedRows(rows.value);
  return rows.value.map((row) => filled.indexOf(row));
});

const errorFor = (index: number, key: string) => {
  const position = payloadIndex.value[index] ?? -1;
  return position === -1 ? undefined : props.errors[`${props.errorPrefix}.${position}.${key}`];
};

const rowErrors = (index: number) => {
  const row = rows.value[index];
  const position = payloadIndex.value[index] ?? -1;
  if (!row || position === -1) return [];

  return [
    ...identityFields(row).map((field) => errorFor(index, field.key)),
    ...['agendaItemTitles', 'templates', 'originItemIds', props.errorPrefix].map(
      (list) => props.errors[`${list}.${position}`],
    ),
  ].filter((message): message is string => Boolean(message));
};
</script>
