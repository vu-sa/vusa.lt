<template>
  <ActionWindowScreen
    :title="$t('action_window.meeting.agenda.title')"
    :subtitle="$t('action_window.meeting.agenda.subtitle')"
  >
    <ActionChoiceList v-if="!editing">
      <ActionChoiceButton
        :title="$t('action_window.meeting.agenda.add')"
        :description="$t('action_window.meeting.agenda.add_description')"
        :icon="ListPlus"
        @click="startEditing"
      />
      <ActionChoiceButton
        :title="$t('action_window.meeting.agenda.bulk')"
        :description="$t('action_window.meeting.agenda.bulk_description')"
        :icon="ClipboardPaste"
        @click="chooseBulk"
      />
      <ActionChoiceButton
        :title="$t('action_window.meeting.agenda.skip')"
        :description="$t('action_window.meeting.agenda.skip_description')"
        :icon="SkipForward"
        @click="skip"
      />
    </ActionChoiceList>

    <template v-else-if="templateSchemas.length">
      <TemplatedAgendaRowsEditor v-model="templatedRows" :schemas="templateSchemas" />
      <p v-if="showIncomplete" class="mt-3 text-sm text-destructive" role="alert">
        {{ $t('agenda_templates.ui.details_missing') }}
      </p>
    </template>
    <AgendaItemsEditor v-else v-model="titles" v-model:private-flags="privateFlags" />

    <template v-if="editing" #footer>
      <div class="flex items-center gap-2">
        <Button variant="ghost" size="lg" class="pointer-coarse:h-11" @click="editing = false">
          <ChevronLeft class="size-4" />
          {{ $t('action_window.common.back') }}
        </Button>
        <ActionWindowPrimaryButton class="flex-1" @click="submit">
          {{ $t('action_window.common.continue') }}
        </ActionWindowPrimaryButton>
      </div>
    </template>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { computed, onMounted, watch } from 'vue';
import { ChevronLeft, ClipboardPaste, ListPlus, SkipForward } from '@lucide/vue';

import { isTemplateFilled, templateDataFor } from '@/Components/AgendaItems/agendaTemplates';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import { filledTemplatedRows, trimmed, type TemplatedAgendaRow } from '@/Components/AgendaItems/templatedAgendaRows';
import { useActionWindow, useScreenState } from '@/Composables/useActionWindow';
import { useActionWindowData } from '@/Composables/useActionWindowData';
import { Button } from '@/Components/ui/button';
import type { AgendaItemFormData } from '@/Composables/useMeetingCreation';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowPrimaryButton from '../ActionWindowPrimaryButton.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import AgendaItemsEditor from '../AgendaItemsEditor.vue';

const { draft, advance, setAgendaItems, updateMeeting } = useActionWindow();
const { institutions, load } = useActionWindowData();

onMounted(load);

const templateSchemas = computed(() => institutions.value.find(institution => institution.id === draft.institution?.id)?.agenda_template_schemas ?? []);
const templatedRows = useScreenState<TemplatedAgendaRow[]>('templatedRows', () => []);
const showIncomplete = useScreenState('showIncomplete', () => false);

const schemaFor = (template?: string | null) => templateSchemas.value.find(schema => schema.key === template);

// The schemas arrive with the window's data, so the rows are rebuilt from the draft once they do.
watch(templateSchemas, (schemas) => {
  if (schemas.length === 0 || templatedRows.value.length > 0) return;

  templatedRows.value = draft.agendaItems.map((item, index) => {
    const schema = schemaFor(item.template);
    return schema
      ? { key: `draft-${index}`, kind: 'template' as const, template: schema.key, data: templateDataFor(schema, item.template_data) }
      : { key: `draft-${index}`, kind: 'other' as const, title: item.title, is_private: Boolean(item.is_private) };
  });
}, { immediate: true });

const titles = useScreenState<string[]>('titles', () => draft.agendaItems.length > 0
  ? draft.agendaItems.map(item => item.title)
  : ['']);

const editing = useScreenState('editing', () => draft.agendaItems.length > 0);
const privateFlags = useScreenState('privateFlags', () => draft.agendaItems.map(item => Boolean(item.is_private)));

const startEditing = () => {
  updateMeeting({ open_bulk_agenda: false });
  editing.value = true;
};

/**
 * Pasting a whole timetable belongs in the meeting page's add sheet, which recognises
 * per-item times. The window only records the intent; the server opens that sheet
 * once the meeting exists.
 */
const chooseBulk = () => {
  setAgendaItems([]);
  updateMeeting({ open_bulk_agenda: true });
  advance('meeting.review');
};

const skip = () => {
  setAgendaItems([]);
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};

const submitTemplated = () => {
  const rows = filledTemplatedRows(templatedRows.value);
  showIncomplete.value = rows.some((row) => {
    const schema = row.kind === 'template' ? schemaFor(row.template) : undefined;
    return row.kind === 'template' && schema !== undefined && !isTemplateFilled(schema, row.data);
  });
  if (showIncomplete.value) return;

  setAgendaItems(rows.map((row, index) => (row.kind === 'template'
    ? { title: '', template: row.template, template_data: trimmed(row.data), is_private: schemaFor(row.template)?.always_private ?? true, order: index + 1 }
    : { title: row.title.trim(), is_private: Boolean(row.is_private), description: '', order: index + 1 })));
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};

const submit = () => {
  if (templateSchemas.value.length > 0) {
    submitTemplated();
    return;
  }

  // Blank lines are how the editor grows, not something the user meant to add.
  const items: AgendaItemFormData[] = titles.value
    .map((title, index) => ({ title: title.trim(), is_private: Boolean(privateFlags.value[index]) }))
    .filter(item => item.title !== '')
    .map((item, index) => ({ ...item, description: '', order: index + 1 }));

  setAgendaItems(items);
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};
</script>
