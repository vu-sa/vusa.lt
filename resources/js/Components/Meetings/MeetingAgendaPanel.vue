<template>
  <div class="space-y-6">
    <MeetingAgendaList
      :agenda-items="meeting.agenda_items ?? []"
      :meeting-id="meeting.id"
      :can-add
      :can-reorder
      :requires-student-perspective
      :missing-actions
      :loading-item-id="editorLoadingId"
      :changed-ids
      :held="meetingMoment(meeting).timing === 'past'"
      :template-schemas="meeting.agenda_template_schemas"
      :except="DEFERRED"
      @add="emit('add', $event)"
      @edit="openEditor"
    />
    <AgendaItemEditSheet
      v-if="editorItem"
      :key="editorKey"
      v-model:open="editorOpen"
      :item="editorItem"
      :default-start-time="previousItemEnd(editorItem.order)"
      :meeting-start-time="isEmailMeeting(meeting) ? null : formatTime(meeting.start_time)"
      :requires-student-perspective
      :is-public
      :can-delete="itemBeingEdited?.can?.delete ?? false"
      :except="DEFERRED"
      @delete="deleteFromEditor"
    />
    <ConfirmDialog
      v-model:open="deleteDialogOpen"
      v-bind="
        deleteDialog(pendingDelete?.title, {
          entity: 'agendaItem',
          irreversible: true,
          note: $t('meetings.item.delete_description'),
        })
      "
      @confirm="confirmDelete"
    />
  </div>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import AgendaItemEditSheet from '@/Components/AgendaItems/AgendaItemEditSheet.vue';
import { meetingMoment } from '@/Components/AgendaItems/agendaItemTypes';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import MeetingAgendaList from '@/Components/Meetings/MeetingAgendaList.vue';
import type { MeetingMissingAction } from '@/Components/Meetings/meetingCompletion';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import type { EditableAgendaItemSource } from '@/Composables/useAgendaItemAutosave';
import { useApi } from '@/Composables/useApi';
import type { AgendaListItem, FullAgendaItem, MeetingRecord } from '@/Types/MeetingPage';
import { formatTime } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { isEmailMeeting } from '@/Utils/MeetingDisplay';

import type { AddAgendaMode } from './AddAgendaItemsSheet.vue';

type EditableItem = EditableAgendaItemSource & {
  id: string;
  order: number;
  template_schema?: AgendaTemplateSchema | null;
};

/** A meeting's agenda tab: the list, its edit sheet (each translation loaded on open) and delete confirmation. */
const props = defineProps<{
  meeting: MeetingRecord;
  canAdd: boolean;
  canReorder: boolean;
  requiresStudentPerspective: boolean;
  isPublic: boolean;
  /** The agenda sits under the record's tabs, whose rule an empty one hangs from. */
  missingActions?: MeetingMissingAction[];
  /** Rows a colleague just changed. */
  changedIds?: ReadonlySet<string>;
}>();

const emit = defineEmits<{ add: [mode: AddAgendaMode] }>();

const DEFERRED = ['documents', 'tasks', 'pendingDocuments'];

const editorOpen = ref(false);
const itemBeingEdited = ref<AgendaListItem | null>(null);
const editorItem = ref<EditableItem | null>(null);
const editorKey = ref(0);
const editorLoadingId = ref<string | null>(null);
const editorUrl = ref('');
const editorApi = useApi<EditableItem>(editorUrl, { immediate: false, refetch: false });

async function openEditor({ id }: Pick<AgendaListItem, 'id'>): Promise<void> {
  const item = props.meeting.agenda_items.find((candidate) => candidate.id === id);
  if (!item) return;

  editorLoadingId.value = item.id;
  editorUrl.value = route('api.v1.admin.agendaItems.editable', item.id);
  await editorApi.execute();

  // Another item was opened while this one loaded.
  if (editorLoadingId.value !== item.id) return;
  editorLoadingId.value = null;

  if (editorApi.isSuccess.value && editorApi.data.value) {
    itemBeingEdited.value = item;
    editorItem.value = editorApi.data.value;
    editorKey.value++;
    editorOpen.value = true;
  }
}

function previousItemEnd(order: number): string | null {
  const previous = (props.meeting.agenda_items ?? [])
    .filter(
      (item): item is FullAgendaItem => !item.is_redacted && item.order < order && !!item.end_time,
    )
    .sort((a, b) => b.order - a.order)[0];

  return previous?.end_time ? String(previous.end_time).slice(0, 5) : null;
}

const deleteDialogOpen = ref(false);
const pendingDelete = ref<AgendaListItem | null>(null);
const deletingItem = ref(false);

function requestDelete(item: AgendaListItem): void {
  pendingDelete.value = item;
  deleteDialogOpen.value = true;
}

function deleteFromEditor(): void {
  editorOpen.value = false;
  if (itemBeingEdited.value) {
    requestDelete(itemBeingEdited.value);
  }
}

function confirmDelete(): void {
  const target = pendingDelete.value;
  if (!target || deletingItem.value) return;
  deletingItem.value = true;
  router.delete(route('agendaItems.destroy', target.id), {
    preserveScroll: true,
    except: ['documents', 'pendingDocuments'],
    onFinish: () => {
      deletingItem.value = false;
      // A second confirmation may have opened meanwhile; leave its target alone.
      if (pendingDelete.value === target) {
        pendingDelete.value = null;
      }
    },
  });
}
</script>
