<template>
  <ArchiveRecordButton :entity :record-id :name />
  <Button
    v-if="canDelete"
    type="button"
    variant="destructive-outline"
    data-slot="form-danger-zone"
    @click="open = true"
  >
    <Trash2 aria-hidden="true" />
    {{ entityText('delete', noun) }}
  </Button>
  <DeleteOrArchiveDialog
    v-model:open="open"
    :entity
    :record-id
    :name
    :note
    @delete="emit('delete')"
  />
</template>

<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';

import { Button } from '@/Components/ui/button';
import { entityText } from '@/Utils/entityText';

import ArchiveRecordButton from './ArchiveRecordButton.vue';
import DeleteOrArchiveDialog from './DeleteOrArchiveDialog.vue';
import type { HistoryKeepingEntity } from './types';

/** An edit form's `#danger-zone` for a record that is archived once it has history. */
withDefaults(
  defineProps<{
    entity: HistoryKeepingEntity;
    /** A key in lang/admin/{locale}/entities.php. */
    noun: string;
    recordId: string | number;
    name: string;
    note?: string;
    canDelete?: boolean;
  }>(),
  { note: undefined, canDelete: true },
);
const emit = defineEmits<{ delete: [] }>();

const open = ref(false);
</script>
