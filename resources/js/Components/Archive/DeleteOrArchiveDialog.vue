<template>
  <ArchiveRecordDialog
    v-if="answer?.history && answer.can_archive"
    v-model:open="open"
    :entity
    :record-id
    :name
    :history="answer.history"
    @archived="emit('archived')"
  />
  <ConfirmDialog
    v-else
    v-model:open="open"
    v-bind="deleteDialog(name, { note: notes })"
    :confirm-disabled="loading || Boolean(answer?.history)"
    @confirm="emit('delete')"
  >
    <Skeleton v-if="loading" class="h-10" />
    <p v-else-if="answer?.history" role="alert" class="text-sm">
      {{ $t('archive.has_history', { history: answer.history }) }}
    </p>
  </ConfirmDialog>
</template>

<script setup lang="ts">
import { trans as $t, transChoice } from 'laravel-vue-i18n';
import { computed, ref, watch } from 'vue';

import { ConfirmDialog } from '@/Components/Patterns';
import { Skeleton } from '@/Components/ui/skeleton';
import { useApi } from '@/Composables/useApi';
import { deleteDialog } from '@/Utils/deleteDialog';

import ArchiveRecordDialog from './ArchiveRecordDialog.vue';
import type { HistoryKeepingEntity } from './types';

/** Asks before deleting; a record with history turns the question into archiving it. */
const props = defineProps<{
  entity: HistoryKeepingEntity;
  recordId: string | number;
  name: string;
  /** What else the deletion does, for a record without history. */
  note?: string;
}>();
const emit = defineEmits<{ delete: []; archived: [] }>();
const open = defineModel<boolean>('open', { required: true });

const answer = ref<{ history: string | null; can_archive: boolean; duties_count: number } | null>(
  null,
);
const loading = ref(false);

const notes = computed(() => {
  const duties = answer.value?.duties_count ?? 0;
  const along =
    duties > 0
      ? $t('trash.duties_go_along', {
          duties: `${duties} ${transChoice('entities.duty.model', duties)}`,
        })
      : null;

  return [props.note, along].filter(Boolean).join(' ') || undefined;
});

// A refused archiving reopens its dialog, which must keep its reason, so the answer stays until the next record.
watch(
  [open, () => props.recordId],
  async ([isOpen, id], [, previousId]) => {
    if (id !== previousId) answer.value = null;
    if (!isOpen || answer.value?.history) return;

    loading.value = true;
    try {
      const api = useApi<{ history: string | null; can_archive: boolean; duties_count: number }>(
        route('api.v1.admin.trash.history', { collection: props.entity, id: String(id) }),
        { immediate: false },
      );
      await api.execute();
      if (id === props.recordId) answer.value = api.data.value ?? null;
    } finally {
      loading.value = false;
    }
  },
  { immediate: true },
);
</script>
