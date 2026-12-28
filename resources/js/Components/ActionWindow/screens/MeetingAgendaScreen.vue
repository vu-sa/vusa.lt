<template>
  <ActionWindowScreen
    :title="$t('action_window.meeting.agenda.title')"
    :subtitle="$t('action_window.meeting.agenda.subtitle')"
  >
    <ActionChoiceList v-if="!editing">
      <ActionChoiceButton
        v-if="pending?.items.length"
        :title="`${$t('pending_agenda.choice')} · ${pending.items.length}`"
        :description="pendingOrigins"
        :icon="Inbox"
        data-testid="meeting-agenda-pending"
        @click="startEditing"
      />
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
        :title="$t('common.skip')"
        :description="$t('action_window.meeting.agenda.skip_description')"
        :icon="SkipForward"
        @click="skip"
      />
    </ActionChoiceList>

    <div v-else-if="schemasFailed" class="space-y-3" role="alert">
      <p class="text-sm text-destructive">
        {{ $t('action_window.common.error') }}
      </p>
      <Button type="button" variant="outline" size="sm" @click="loadSchemas">
        {{ $t('common.try_again') }}
      </Button>
    </div>
    <!-- Never the plain editor while unsure: its rows are public, and a templated body's hold names. -->
    <div v-else-if="!schemasReady" class="space-y-2" aria-busy="true">
      <Skeleton v-for="index in 3" :key="index" class="h-11 w-full" />
    </div>
    <template v-else-if="templated">
      <TemplatedAgendaRowsEditor v-model="templatedRows" :schemas="templateSchemas" :pending />
      <p v-if="showIncomplete" class="mt-3 text-sm text-destructive" role="alert">
        {{ $t('agenda_templates.ui.details_missing') }}
      </p>
    </template>
    <AgendaItemsEditor v-else v-model="titles" v-model:private-flags="privateFlags" />

    <template v-if="editing" #footer>
      <div class="flex items-center gap-2">
        <Button variant="ghost" size="lg" @click="editing = false">
          <ChevronLeft class="size-4" />
          {{ $t('common.back') }}
        </Button>
        <ActionWindowPrimaryButton class="flex-1" :disabled="!schemasReady" @click="submit">
          {{ $t('action_window.common.continue') }}
        </ActionWindowPrimaryButton>
      </div>
    </template>
  </ActionWindowScreen>
</template>

<script setup lang="ts">
import { ChevronLeft, ClipboardPaste, Inbox, ListPlus, SkipForward } from '@lucide/vue';
import { computed, onMounted, watch } from 'vue';

import {
  isTemplateFilled,
  templateDataFor,
  type AgendaTemplateSchema,
} from '@/Components/AgendaItems/agendaTemplates';
import {
  agendaRowFromPending,
  filledTemplatedRows,
  trimmed,
  type TemplatedAgendaRow,
} from '@/Components/AgendaItems/templatedAgendaRows';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { useActionWindow, useScreenState } from '@/Composables/useActionWindow';
import { useActionWindowData } from '@/Composables/useActionWindowData';
import { apiRequest } from '@/Composables/useApi';
import type { AgendaItemFormData } from '@/Composables/useMeetingCreation';
import type { PendingAgendaItems } from '@/Types/PendingAgendaItem';

import ActionChoiceButton from '../ActionChoiceButton.vue';
import ActionChoiceList from '../ActionChoiceList.vue';
import ActionWindowPrimaryButton from '../ActionWindowPrimaryButton.vue';
import ActionWindowScreen from '../ActionWindowScreen.vue';
import AgendaItemsEditor from '../AgendaItemsEditor.vue';

const { draft, advance, setAgendaItems, updateMeeting } = useActionWindow();
const { institutions, load } = useActionWindowData();

const ownInstitution = computed(() =>
  institutions.value.find((institution) => institution.id === draft.institution?.id),
);
const fetchedSchemas = useScreenState<AgendaTemplateSchema[] | null>('fetchedSchemas', () => null);
const schemasFailed = useScreenState('schemasFailed', () => false);

// The window's data covers only the caller's own bodies; a coordinator may pick any other.
const loadSchemas = async () => {
  schemasFailed.value = false;
  await load();
  if (ownInstitution.value || fetchedSchemas.value || !draft.institution) return;

  const response = await apiRequest<AgendaTemplateSchema[]>(
    route('api.v1.admin.institutions.agendaTemplates', draft.institution.id),
  );
  if (response.ok && response.data) {
    fetchedSchemas.value = response.data;
  } else {
    schemasFailed.value = true;
  }
};

const pending = useScreenState<PendingAgendaItems | null>('pending', () => null);
const pendingSettled = useScreenState('pendingSettled', () => false);

// Only a suggestion: when it cannot load, the agenda is filled in as usual.
const loadPending = async () => {
  if (pendingSettled.value) return;
  if (draft.institution) {
    const response = await apiRequest<PendingAgendaItems>(
      route('api.v1.admin.institutions.pendingAgendaItems', draft.institution.id),
    );
    pending.value = response.ok ? (response.data ?? null) : null;
  }
  pendingSettled.value = true;
};

const pendingOrigins = computed(() =>
  [...new Set(pending.value?.items.map((item) => item.origin.name) ?? [])].join(', '),
);

onMounted(() => {
  void loadSchemas();
  void loadPending();
});

const schemasReady = computed(
  () => Boolean(ownInstitution.value || fetchedSchemas.value) && pendingSettled.value,
);
const templateSchemas = computed(
  () => ownInstitution.value?.agenda_template_schemas ?? fetchedSchemas.value ?? [],
);
const templatedRows = useScreenState<TemplatedAgendaRow[]>('templatedRows', () => []);
const editing = useScreenState('editing', () => draft.agendaItems.length > 0);
const showIncomplete = useScreenState('showIncomplete', () => false);

const templated = computed(
  () => templateSchemas.value.length > 0 || Boolean(pending.value?.items.length),
);

const schemaFor = (template?: string | null) =>
  [...templateSchemas.value, ...(pending.value?.schemas ?? [])].find(
    (schema) => schema.key === template,
  );

// The schemas arrive with the window's data, so the rows are rebuilt from the draft once they do.
watch(
  schemasReady,
  (ready) => {
    if (!ready || !templated.value || templatedRows.value.length > 0) return;

    const requested = pending.value?.items.find((item) => item.id === draft.pendingItemId);
    const requestedSchema = schemaFor(requested?.template);
    if (requested && requestedSchema && draft.agendaItems.length === 0) {
      templatedRows.value = [agendaRowFromPending(requestedSchema, requested)];
      draft.pendingItemId = undefined;
      editing.value = true;
      return;
    }

    templatedRows.value = draft.agendaItems.map((item, index) => {
      const schema = schemaFor(item.template);
      return schema
        ? {
            key: `draft-${index}`,
            kind: 'template' as const,
            template: schema.key,
            data: item.origin_item_id
              ? { ...item.template_data }
              : templateDataFor(schema, item.template_data),
            originItemId: item.origin_item_id,
            originName: pending.value?.items.find(({ id }) => id === item.origin_item_id)?.origin
              .name,
            is_private: schema.always_private || Boolean(item.is_private),
          }
        : {
            key: `draft-${index}`,
            kind: 'other' as const,
            title: item.title,
            is_private: Boolean(item.is_private),
          };
    });
  },
  { immediate: true },
);

const titles = useScreenState<string[]>('titles', () =>
  draft.agendaItems.length > 0 ? draft.agendaItems.map((item) => item.title) : [''],
);

const privateFlags = useScreenState('privateFlags', () =>
  draft.agendaItems.map((item) => Boolean(item.is_private)),
);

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

  setAgendaItems(
    rows.map((row, index) =>
      row.kind === 'template'
        ? {
            title: '',
            template: row.template,
            template_data: trimmed(row.data),
            origin_item_id: row.originItemId,
            is_private: schemaFor(row.template)?.always_private ? true : Boolean(row.is_private),
            order: index + 1,
          }
        : {
            title: row.title.trim(),
            is_private: Boolean(row.is_private),
            description: '',
            order: index + 1,
          },
    ),
  );
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};

const submit = () => {
  if (templated.value) {
    submitTemplated();
    return;
  }

  // Blank lines are how the editor grows, not something the user meant to add.
  const items: AgendaItemFormData[] = titles.value
    .map((title, index) => ({
      title: title.trim(),
      is_private: Boolean(privateFlags.value[index]),
    }))
    .filter((item) => item.title !== '')
    .map((item, index) => ({ ...item, description: '', order: index + 1 }));

  setAgendaItems(items);
  updateMeeting({ open_bulk_agenda: false });
  advance('meeting.review');
};
</script>
