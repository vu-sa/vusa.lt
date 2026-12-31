<template>
  <SheetForm
    :open
    :title="$t('meetings.agenda.sheet_title')"
    :description="$t('meetings.agenda.sheet_description')"
    :save-label="submitLabel"
    :processing
    :disabled="itemCount === 0"
    :dirty="itemCount > 0"
    @update:open="emit('update:open', $event)"
    @cancel="reset"
    @submit="submit"
  >
    <FormSegmentedControl
      v-model="mode"
      :options="modeOptions"
      :label="$t('meetings.agenda.mode_label')"
      test-id-prefix="agenda-add-mode"
    />

    <TemplatedAgendaRowsEditor
      v-if="templatedMode"
      v-model="templatedRows"
      :schemas="agendaTemplateSchemas ?? []"
      :pending
      :errors
    />
    <AgendaItemsEditor
      v-else-if="mode === 'lines'"
      v-model="lines"
      v-model:private-flags="privateFlags"
    />

    <FormFieldWrapper
      v-if="mode === 'paste' && agendaTemplateSchemas?.length"
      id="agenda-paste-template"
      :label="$t('agenda_templates.ui.paste_as')"
    >
      <NativeSelect
        id="agenda-paste-template"
        v-model="pasteAs"
        :options="pasteOptions"
        data-testid="agenda-paste-template"
      />
    </FormFieldWrapper>
    <FormFieldWrapper
      v-if="mode === 'paste'"
      id="agenda-paste"
      :label="$t('meetings.agenda.paste_label')"
      :hint="$t('meetings.agenda.paste_hint')"
    >
      <Textarea
        id="agenda-paste"
        v-model="pasted"
        rows="10"
        class="min-h-48 font-normal"
        :placeholder="`1. 10.00–10.30 ${pasteSchema?.title_example ?? '…'}`"
      />
    </FormFieldWrapper>

    <label
      v-if="mode === 'paste' && !pasteSchema?.always_private"
      for="agenda-paste-private"
      class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-foreground pointer-coarse:min-h-11"
    >
      <Checkbox
        id="agenda-paste-private"
        :model-value="pastePrivate"
        data-testid="agenda-paste-private"
        @update:model-value="pastePrivate = $event === true"
      />
      <Lock class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      <span>{{ $t('meetings.agenda.paste_private') }}</span>
    </label>

    <div v-if="mode === 'previous'" class="space-y-3">
      <p class="text-sm text-muted-foreground">
        {{ $t('meetings.agenda.previous_hint') }}
      </p>
      <div v-if="loadingRecent" class="space-y-2" aria-busy="true">
        <Skeleton v-for="index in 3" :key="index" class="h-14 w-full" />
      </div>
      <p
        v-else-if="!recentAgendas?.length"
        class="border-y border-border py-4 text-sm text-muted-foreground"
      >
        {{ $t('meetings.agenda.previous_empty') }}
      </p>
      <CollectionRowList
        v-else
        :items="recentAgendas"
        frame="panel"
        :item-key="(recent) => recent.id"
      >
        <template #default="{ item: recent }">
          <button
            type="button"
            :class="[ROW_LINK_CLASS, 'items-center justify-between']"
            @click="applyRecent(recent)"
          >
            <span class="min-w-0">
              <span class="block text-sm font-medium text-foreground">{{
                formatRecentDate(recent.start_time)
              }}</span>
              <span class="block truncate text-xs text-muted-foreground">{{
                recent.institution_name
              }}</span>
            </span>
            <span class="shrink-0 text-xs text-muted-foreground">
              {{
                $t('meetings.agenda.previous_items', { count: String(recent.agenda_items.length) })
              }}
            </span>
          </button>
        </template>
      </CollectionRowList>
    </div>

    <StudentNumberWarning
      v-if="mode === 'paste' && !pastePrivate && !pasteSchema"
      :texts="items.map((item) => item.title)"
    />
    <p v-if="mode === 'paste' && items.length" class="text-sm font-medium text-foreground">
      {{ $t('meetings.agenda.paste_preview', { count: String(items.length) }) }}
    </p>
    <ol
      v-if="mode === 'paste' && items.length"
      class="divide-y divide-border border-y border-border text-sm"
    >
      <li v-for="(item, index) in items" :key="index" class="flex gap-3 py-2">
        <span class="w-5 shrink-0 text-right text-muted-foreground tabular-nums"
          >{{ index + 1 }}.</span
        >
        <span v-if="recognised" class="min-w-0 flex-1" data-testid="agenda-paste-recognised">
          <template v-for="(part, partIndex) in recognised[index]" :key="part.label">
            <span v-if="partIndex > 0" class="text-muted-foreground" aria-hidden="true"> · </span>
            <span :class="part.value ? 'text-foreground' : 'text-status-attention'">{{
              part.value ?? `${part.label}?`
            }}</span>
          </template>
        </span>
        <span v-else class="min-w-0 flex-1">{{ item.title }}</span>
        <span v-if="item.startTime" class="shrink-0 text-muted-foreground tabular-nums">
          {{ item.endTime ? `${item.startTime}–${item.endTime}` : item.startTime }}
        </span>
      </li>
    </ol>
  </SheetForm>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ClipboardPaste, History, ListPlus, Lock } from '@lucide/vue';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import AgendaItemsEditor from '@/Components/ActionWindow/AgendaItemsEditor.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import StudentNumberWarning from '@/Components/AgendaItems/StudentNumberWarning.vue';
import {
  agendaRowFromLine,
  agendaRowFromPending,
  filledTemplatedRows,
  recognisedFields,
  templatedRowsPayload,
  type TemplatedAgendaRow,
} from '@/Components/AgendaItems/templatedAgendaRows';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import { ROW_LINK_CLASS } from '@/Components/Collection/rowList';
import { FormSegmentedControl, SheetForm, type FormSegmentOption } from '@/Components/Patterns';
import { Checkbox } from '@/Components/ui/checkbox';
import { NativeSelect } from '@/Components/ui/native-select';
import { Skeleton } from '@/Components/ui/skeleton';
import { Textarea } from '@/Components/ui/textarea';
import type { PendingAgendaItems } from '@/Types/PendingAgendaItem';
import { formatDate } from '@/Utils/dateTime';
import { parseAgendaText, type ParsedAgendaLine } from '@/Utils/parseAgendaText';

export type AddAgendaMode = 'lines' | 'paste' | 'previous';

export interface RecentAgenda {
  id: string;
  start_time: string | null;
  institution_name: string;
  agenda_items: Array<string | { title: string; is_private: boolean }>;
}

const props = defineProps<{
  open: boolean;
  meetingId: string;
  initialMode?: AddAgendaMode;
  /** `Inertia::optional` on the meeting page — fetched the first time the third mode is opened. */
  recentAgendas?: RecentAgenda[] | null;
  /** The templates the meeting's body offers: each new line first says which one it uses, if any. */
  agendaTemplateSchemas?: AgendaTemplateSchema[];
  /** Items other bodies passed on to this meeting's. */
  pending?: PendingAgendaItems | null;
  /** A waiting item to start with, when the reader came to add exactly that one. */
  initialPendingId?: string | null;
}>();

const emit = defineEmits<{
  'update:open': [value: boolean];
}>();

const mode = ref<AddAgendaMode>(props.initialMode ?? 'lines');
const lines = ref<string[]>(['']);
const privateFlags = ref<boolean[]>([]);
const pasted = ref('');
const pastePrivate = ref(false);
const templatedRows = ref<TemplatedAgendaRow[]>([]);
const PLAIN = 'plain';
const pasteAs = ref<string>();
const errors = ref<Record<string, string>>({});
const processing = ref(false);
const loadingRecent = ref(false);

// A templated body's earlier agendas list other people, so they are no starting point for the next one.
const modeOptions = computed<FormSegmentOption<AddAgendaMode>[]>(() => [
  { value: 'lines', label: $t('meetings.agenda.mode_lines'), icon: ListPlus },
  { value: 'paste', label: $t('meetings.agenda.mode_paste'), icon: ClipboardPaste },
  ...(props.agendaTemplateSchemas?.length
    ? []
    : [{ value: 'previous' as const, label: $t('meetings.agenda.mode_previous'), icon: History }]),
]);

watch(
  templatedRows,
  () => {
    errors.value = {};
  },
  { deep: true },
);

const pasteOptions = computed(() => [
  ...(props.agendaTemplateSchemas ?? []).map((schema) => ({
    value: schema.key,
    label: schema.label,
  })),
  { value: PLAIN, label: $t('agenda_templates.ui.plain') },
]);

// Starts on a template: a pasted list of names must not become public titles because nobody touched the choice.
watch(
  () => props.agendaTemplateSchemas,
  (schemas) => {
    if (!pasteOptions.value.some((option) => option.value === pasteAs.value)) {
      pasteAs.value = schemas?.[0]?.key ?? PLAIN;
    }
  },
  { immediate: true },
);

const pasteSchema = computed(() =>
  mode.value === 'paste'
    ? props.agendaTemplateSchemas?.find((schema) => schema.key === pasteAs.value)
    : undefined,
);

const templatedMode = computed(
  () =>
    mode.value === 'lines' &&
    Boolean(props.agendaTemplateSchemas?.length || props.pending?.items.length),
);

watch(
  () => [props.open, props.initialMode] as const,
  ([open, initialMode]) => {
    if (open && initialMode) {
      mode.value = initialMode;
    }
  },
);

// Waiting items load after the page; a plain line already typed moves into the editor that shows them.
watch(templatedMode, (templated) => {
  const typed = lines.value
    .map((title, index) => ({
      title: title.trim(),
      is_private: Boolean(privateFlags.value[index]),
    }))
    .filter((line) => line.title);
  if (templated && typed.length) {
    templatedRows.value = [
      ...templatedRows.value,
      ...typed.map((line, index) => ({ key: `typed-${index}`, kind: 'other' as const, ...line })),
    ];
    lines.value = [''];
    privateFlags.value = [];
  }
});

watch(
  () => [props.open, props.initialPendingId, props.pending] as const,
  ([open, id, pending]) => {
    const item = open && id ? pending?.items.find((candidate) => candidate.id === id) : undefined;
    const schema = pending?.schemas.find((candidate) => candidate.key === item?.template);
    if (
      item &&
      schema &&
      !templatedRows.value.some((row) => row.kind === 'template' && row.originItemId === item.id)
    ) {
      templatedRows.value = [...templatedRows.value, agendaRowFromPending(schema, item)];
    }
  },
  { immediate: true },
);

watch(
  [mode, () => props.open],
  ([current, open]) => {
    if (open && current === 'previous' && props.recentAgendas == null && !loadingRecent.value) {
      loadingRecent.value = true;
      router.reload({
        only: ['recentAgendas'],
        onFinish: () => {
          loadingRecent.value = false;
        },
      });
    }
  },
  { immediate: true },
);

const items = computed<Array<ParsedAgendaLine & { is_private: boolean }>>(() =>
  mode.value === 'paste'
    ? parseAgendaText(pasted.value).map((item) => ({ ...item, is_private: pastePrivate.value }))
    : lines.value
        .map((title, index) => ({
          title: title.trim(),
          is_private: Boolean(privateFlags.value[index]),
          startTime: null,
          endTime: null,
        }))
        .filter((item) => item.title !== ''),
);

/** What each pasted line fills in; a required field it does not name shows as a question. */
const recognised = computed(() => {
  const schema = pasteSchema.value;

  return schema && items.value.map((item) => recognisedFields(schema, item));
});

const itemCount = computed(() =>
  templatedMode.value ? filledTemplatedRows(templatedRows.value).length : items.value.length,
);

const submitLabel = computed(() => {
  const label = $t(pasteSchema.value ? 'action_window.common.continue' : 'meetings.agenda.submit');

  return itemCount.value ? `${label} (${itemCount.value})` : label;
});

const formatRecentDate = (value: string | null) =>
  formatDate(value, { format: 'full', locale: getActiveLanguage() }) || '—';

/** A template is a starting point: it lands in the editable list, not straight on the agenda. */
const applyRecent = (recent: RecentAgenda) => {
  const recentItems = recent.agenda_items.map((item) =>
    typeof item === 'string'
      ? { title: item, is_private: false }
      : { title: item.title, is_private: Boolean(item.is_private) },
  );

  if (props.agendaTemplateSchemas?.length || props.pending?.items.length) {
    templatedRows.value = recentItems.map((item, index) => ({
      key: `recent-${recent.id}-${index}`,
      kind: 'other',
      title: item.title,
      is_private: item.is_private,
    }));
    lines.value = [''];
    privateFlags.value = [];
  } else {
    lines.value = recentItems.length ? recentItems.map((item) => item.title) : [''];
    privateFlags.value = recentItems.map((item) => item.is_private);
  }
  mode.value = 'lines';
};

const reset = () => {
  lines.value = [''];
  privateFlags.value = [];
  pasted.value = '';
  pastePrivate.value = false;
  templatedRows.value = [];
  errors.value = {};
};

const payload = () =>
  templatedMode.value
    ? { meeting_id: props.meetingId, ...templatedRowsPayload(templatedRows.value) }
    : {
        meeting_id: props.meetingId,
        agendaItemTitles: items.value.map((item) => item.title),
        privateFlags: items.value.map((item) => item.is_private),
        startTimes: items.value.map((item) => item.startTime),
        endTimes: items.value.map((item) => item.endTime),
      };

const submit = () => {
  if (itemCount.value === 0) {
    return;
  }

  // A template's required fields are rarely all in the pasted line, so the rows are checked before they are added.
  const schema = pasteSchema.value;
  if (schema) {
    templatedRows.value = [
      ...filledTemplatedRows(templatedRows.value),
      ...items.value.map((item) => agendaRowFromLine(schema, item, item.is_private)),
    ];
    pasted.value = '';
    pastePrivate.value = false;
    mode.value = 'lines';
    return;
  }

  processing.value = true;
  errors.value = {};

  router.post(route('agendaItems.store'), payload(), {
    preserveScroll: true,
    onError: (received) => {
      errors.value = received;
    },
    onSuccess: () => {
      reset();
      emit('update:open', false);
    },
    onFinish: () => {
      processing.value = false;
    },
  });
};
</script>
