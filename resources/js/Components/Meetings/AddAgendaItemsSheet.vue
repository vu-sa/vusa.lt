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
    <AgendaItemsEditor v-else-if="mode === 'lines'" v-model="lines" v-model:private-flags="privateFlags" />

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
        placeholder="1. 10.00–10.30 …"
      />
    </FormFieldWrapper>

    <div v-if="mode === 'previous'" class="space-y-3">
      <p class="text-sm text-muted-foreground">
        {{ $t('meetings.agenda.previous_hint') }}
      </p>
      <div v-if="loadingRecent" class="space-y-2" aria-busy="true">
        <Skeleton v-for="index in 3" :key="index" class="h-14 w-full" />
      </div>
      <p v-else-if="!recentAgendas?.length" class="border-y border-border py-4 text-sm text-muted-foreground">
        {{ $t('meetings.agenda.previous_empty') }}
      </p>
      <ul v-else class="divide-y divide-border border-y border-border">
        <li v-for="recent in recentAgendas" :key="recent.id">
          <button
            type="button"
            class="flex w-full items-center justify-between gap-3 py-3 text-left transition-colors hover:bg-accent/60 pointer-coarse:min-h-11"
            @click="applyRecent(recent)"
          >
            <span class="min-w-0">
              <span class="block text-sm font-medium text-foreground">{{ formatRecentDate(recent.start_time) }}</span>
              <span class="block truncate text-xs text-muted-foreground">{{ recent.institution_name }}</span>
            </span>
            <span class="shrink-0 text-xs text-muted-foreground">
              {{ $t('meetings.agenda.previous_items', { count: String(recent.agenda_items.length) }) }}
            </span>
          </button>
        </li>
      </ul>
    </div>

    <p v-if="mode === 'paste' && items.length" class="text-sm font-medium text-foreground">
      {{ $t('meetings.agenda.paste_preview', { count: String(items.length) }) }}
    </p>
    <ol v-if="mode === 'paste' && items.length" class="divide-y divide-border border-y border-border text-sm">
      <li v-for="(item, index) in items" :key="index" class="flex gap-3 py-2">
        <span class="w-5 shrink-0 text-right tabular-nums text-muted-foreground">{{ index + 1 }}.</span>
        <span class="min-w-0 flex-1">{{ item.title }}</span>
        <span v-if="item.startTime" class="shrink-0 tabular-nums text-muted-foreground">
          {{ item.endTime ? `${item.startTime}–${item.endTime}` : item.startTime }}
        </span>
      </li>
    </ol>
    <p v-if="mode !== 'lines' && !pasteSchema" class="text-xs text-muted-foreground">
      {{ $t('meetings.privacy.creation_hint') }}
    </p>
  </SheetForm>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { ClipboardPaste, History, ListPlus } from '@lucide/vue';

import AgendaItemsEditor from '@/Components/ActionWindow/AgendaItemsEditor.vue';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import { agendaRowFromLine, agendaRowFromPending, filledTemplatedRows, templatedRowsPayload, type TemplatedAgendaRow } from '@/Components/AgendaItems/templatedAgendaRows';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import { FormSegmentedControl, SheetForm, type FormSegmentOption } from '@/Components/Patterns';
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
  ...(props.agendaTemplateSchemas?.length ? [] : [{ value: 'previous' as const, label: $t('meetings.agenda.mode_previous'), icon: History }]),
]);

watch(templatedRows, () => {
  errors.value = {};
}, { deep: true });

const pasteOptions = computed(() => [
  ...(props.agendaTemplateSchemas ?? []).map(schema => ({ value: schema.key, label: schema.label })),
  { value: PLAIN, label: $t('agenda_templates.ui.plain') },
]);

// Starts on a template: a pasted list of names must not become public titles because nobody touched the choice.
watch(() => props.agendaTemplateSchemas, (schemas) => {
  if (!pasteOptions.value.some(option => option.value === pasteAs.value)) {
    pasteAs.value = schemas?.[0]?.key ?? PLAIN;
  }
}, { immediate: true });

const pasteSchema = computed(() => (mode.value === 'paste'
  ? props.agendaTemplateSchemas?.find(schema => schema.key === pasteAs.value)
  : undefined));

const templatedMode = computed(() => mode.value === 'lines' && Boolean(props.agendaTemplateSchemas?.length || props.pending?.items.length));

watch(() => [props.open, props.initialMode] as const, ([open, initialMode]) => {
  if (open && initialMode) {
    mode.value = initialMode;
  }
});

// Waiting items load after the page; a plain line already typed moves into the editor that shows them.
watch(templatedMode, (templated) => {
  const typed = lines.value.map((title, index) => ({ title: title.trim(), is_private: Boolean(privateFlags.value[index]) })).filter(line => line.title);
  if (templated && typed.length) {
    templatedRows.value = [...templatedRows.value, ...typed.map((line, index) => ({ key: `typed-${index}`, kind: 'other' as const, ...line }))];
    lines.value = [''];
    privateFlags.value = [];
  }
});

watch(() => [props.open, props.initialPendingId, props.pending] as const, ([open, id, pending]) => {
  const item = open && id ? pending?.items.find(candidate => candidate.id === id) : undefined;
  const schema = pending?.schemas.find(candidate => candidate.key === item?.template);
  if (item && schema && !templatedRows.value.some(row => row.kind === 'template' && row.originItemId === item.id)) {
    templatedRows.value = [...templatedRows.value, agendaRowFromPending(schema, item)];
  }
}, { immediate: true });

watch([mode, () => props.open], ([current, open]) => {
  if (open && current === 'previous' && props.recentAgendas == null && !loadingRecent.value) {
    loadingRecent.value = true;
    router.reload({
      only: ['recentAgendas'],
      onFinish: () => {
        loadingRecent.value = false;
      },
    });
  }
}, { immediate: true });

const items = computed<Array<ParsedAgendaLine & { is_private: boolean }>>(() => (mode.value === 'paste'
  ? parseAgendaText(pasted.value).map(item => ({ ...item, is_private: false }))
  : lines.value
      .map((title, index) => ({ title: title.trim(), is_private: Boolean(privateFlags.value[index]), startTime: null, endTime: null }))
      .filter(item => item.title !== '')));

const itemCount = computed(() => (templatedMode.value ? filledTemplatedRows(templatedRows.value).length : items.value.length));

const submitLabel = computed(() => {
  const label = $t(pasteSchema.value ? 'action_window.common.continue' : 'meetings.agenda.submit');

  return itemCount.value ? `${label} (${itemCount.value})` : label;
});

const formatRecentDate = (value: string | null) => formatDate(value, { format: 'full', locale: getActiveLanguage() }) || '—';

/** A template is a starting point: it lands in the editable list, not straight on the agenda. */
const applyRecent = (recent: RecentAgenda) => {
  lines.value = recent.agenda_items.length ? recent.agenda_items.map(item => typeof item === 'string' ? item : item.title) : [''];
  privateFlags.value = recent.agenda_items.map(item => typeof item === 'string' ? false : item.is_private);
  mode.value = 'lines';
};

const reset = () => {
  lines.value = [''];
  privateFlags.value = [];
  pasted.value = '';
  templatedRows.value = [];
  errors.value = {};
};

const payload = () => (templatedMode.value
  ? { meeting_id: props.meetingId, ...templatedRowsPayload(templatedRows.value) }
  : {
      meeting_id: props.meetingId,
      agendaItemTitles: items.value.map(item => item.title),
      privateFlags: items.value.map(item => item.is_private),
      startTimes: items.value.map(item => item.startTime),
      endTimes: items.value.map(item => item.endTime),
    });

const submit = () => {
  if (itemCount.value === 0) {
    return;
  }

  // A template's required fields are rarely all in the pasted line, so the rows are checked before they are added.
  const schema = pasteSchema.value;
  if (schema) {
    templatedRows.value = [...filledTemplatedRows(templatedRows.value), ...items.value.map(item => agendaRowFromLine(schema, item))];
    pasted.value = '';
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
