<template>
  <div data-slot="templated-agenda-rows" class="space-y-3">
    <ol class="divide-y divide-border border-y border-border">
      <li
        v-for="(row, index) in rows"
        :key="row.key"
        class="flex gap-3 py-3"
        :data-kind="row.kind"
        data-testid="templated-agenda-row"
      >
        <span class="w-5 shrink-0 pt-3 text-right text-sm tabular-nums text-muted-foreground">{{ index + 1 }}.</span>

        <div v-if="row.kind === 'template'" class="min-w-0 flex-1 space-y-2">
          <template v-for="field in textFields" :key="field.key">
            <Input
              :model-value="row.data[field.key] ?? ''"
              :placeholder="field.label"
              :aria-label="field.label"
              :aria-invalid="Boolean(errorFor(index, field.key))"
              :maxlength="field.max_length ?? undefined"
              autocomplete="off"
              :class="fieldSurfaceClass"
              :data-field="field.key"
              @update:model-value="(value: string | number) => setField(index, field.key, value)"
            />
          </template>
          <div class="grid gap-2 sm:grid-cols-2">
            <template v-for="field in selectFields" :key="field.key">
              <FormSegmentedControl
                v-if="field.options.length <= 5"
                :model-value="row.data[field.key] ?? ''"
                :options="field.options"
                :label="field.label"
                :test-id-prefix="`row-${index}-${field.key}`"
                class="h-auto [&>button]:min-h-11"
                @update:model-value="(value: string) => setField(index, field.key, value)"
              />
              <NativeSelect
                v-else
                :model-value="row.data[field.key] ?? ''"
                :options="field.options"
                :placeholder="field.label"
                :aria-label="field.label"
                :error="errorFor(index, field.key)"
                :data-field="field.key"
                @update:model-value="(value: string | number | null | undefined) => setField(index, field.key, value)"
              />
            </template>
          </div>
          <p v-for="message in rowErrors(index)" :key="message" class="text-sm text-destructive" role="alert">
            {{ message }}
          </p>
        </div>

        <div v-else class="min-w-0 flex-1">
          <Input
            :model-value="row.title"
            :placeholder="$t('action_window.meeting.agenda.placeholder')"
            :aria-label="$t('agenda_templates.ui.row_other')"
            :class="fieldSurfaceClass"
            @update:model-value="(value: string | number) => setTitle(index, String(value))"
          />
        </div>

        <Button
          type="button"
          variant="ghost"
          size="icon"
          class="mt-1 size-9 shrink-0 text-muted-foreground hover:text-destructive pointer-coarse:size-11"
          :aria-label="$t('agenda_templates.ui.remove_row')"
          :disabled="rows.length === 1 && isBlank(row)"
          data-action="remove-row"
          @click="remove(index)"
        >
          <X class="size-4" />
        </Button>
      </li>
    </ol>

    <div class="flex flex-wrap gap-2">
      <Button type="button" variant="outline" voice="sentence" size="sm" class="gap-1.5 pointer-coarse:h-11" data-action="add-template-row" @click="add('template')">
        <UserPlus class="size-4" />
        {{ $t('agenda_templates.ui.add_person') }}
      </Button>
      <Button type="button" variant="ghost" voice="sentence" size="sm" class="gap-1.5 pointer-coarse:h-11" data-action="add-other-row" @click="add('other')">
        <Plus class="size-4" />
        {{ $t('agenda_templates.ui.add_other') }}
      </Button>
    </div>

    <p class="text-xs text-muted-foreground">
      {{ $t('agenda_templates.ui.always_private') }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Plus, UserPlus, X } from '@lucide/vue';

import { FormSegmentedControl } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import { fieldSurfaceClass } from '@/Components/ui/control';
import { Input } from '@/Components/ui/input';
import { NativeSelect } from '@/Components/ui/native-select';

import { templateDataFor, templateFieldGroups, type AgendaTemplateData, type AgendaTemplateSchema } from './agendaTemplates';
import { filledTemplatedRows, type TemplatedAgendaRow } from './templatedAgendaRows';

const props = withDefaults(defineProps<{
  schema: AgendaTemplateSchema;
  /** Server errors for the rows, keyed `{errorPrefix}.{index}.{field}`. */
  errors?: Partial<Record<string, string>>;
  errorPrefix?: string;
}>(), {
  errors: () => ({}),
  errorPrefix: 'templateData',
});

const rows = defineModel<TemplatedAgendaRow[]>({ required: true });

// Only what identifies the person is asked here; the reasoning is filled in on the item after the sitting.
const identity = computed(() => templateFieldGroups(props.schema).identity);
const textFields = computed(() => identity.value.filter(field => field.kind !== 'select'));
const selectFields = computed(() => identity.value.filter(field => field.kind === 'select'));

let nextKey = 0;
const newKey = () => `row-${Date.now()}-${nextKey++}`;

const isBlank = (row: TemplatedAgendaRow) => (row.kind === 'other'
  ? row.title.trim() === ''
  : Object.values(row.data).every(value => !value?.trim()));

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

const add = (kind: TemplatedAgendaRow['kind']) => {
  const data: AgendaTemplateData = templateDataFor(props.schema, null);
  rows.value = [...rows.value, kind === 'template' ? { key: newKey(), kind, data } : { key: newKey(), kind, title: '' }];
};

const remove = (index: number) => {
  const next = rows.value.filter((_, i) => i !== index);
  rows.value = next.length > 0 ? next : [{ key: newKey(), kind: 'template', data: templateDataFor(props.schema, null) }];
};

// Blank rows are dropped before posting, so the server numbers rows by their place among the filled ones.
const payloadIndex = computed(() => {
  const filled = filledTemplatedRows(rows.value);
  return rows.value.map(row => filled.indexOf(row));
});

const errorFor = (index: number, key: string) => {
  const position = payloadIndex.value[index] ?? -1;
  return position === -1 ? undefined : props.errors[`${props.errorPrefix}.${position}.${key}`];
};

const rowErrors = (index: number) => identity.value
  .map(field => errorFor(index, field.key))
  .filter((message): message is string => Boolean(message));
</script>
