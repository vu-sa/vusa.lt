<template>
  <DeleteOrArchiveDialog
    v-if="kept"
    v-model:open="keptOpen"
    :entity="kept.entity"
    :record-id="kept.id"
    :name="kept.name"
    :note="kept.note"
    @delete="emit('confirm')"
    @archived="kept.onArchived()"
  />
  <ConfirmDialog
    :open="dialog !== null && !dialog.keepsHistory"
    :title="dialog?.title ?? ''"
    :description="dialog?.description"
    :confirm-label="dialog?.confirmLabel ?? ''"
    :destructive="dialog?.destructive"
    @update:open="(open) => !open && emit('cancel')"
    @confirm="emit('confirm')"
  />
</template>

<script setup lang="ts">
import { ref, shallowRef, watch } from 'vue';

import DeleteOrArchiveDialog from '@/Components/Archive/DeleteOrArchiveDialog.vue';
import { ConfirmDialog } from '@/Components/Patterns';

import type { CollectionDialog, KeptRecord } from './types';

const props = defineProps<{ dialog: CollectionDialog | null }>();

const emit = defineEmits<{
  confirm: [];
  cancel: [];
}>();

// Outlives the page's pending action: a refused archiving opens the same dialog again with the reason.
const kept = shallowRef<KeptRecord | null>(null);
const keptOpen = ref(false);

watch(
  () => props.dialog?.keepsHistory,
  (record) => {
    if (!record) return;
    kept.value = record;
    keptOpen.value = true;
  },
  { immediate: true },
);
watch(keptOpen, (isOpen) => !isOpen && emit('cancel'));
</script>
