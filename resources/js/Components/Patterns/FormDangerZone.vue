<template>
  <div data-slot="form-danger-zone" class="contents">
    <Button type="button" variant="destructive-outline" :disabled @click="open = true">
      <Trash2 aria-hidden="true" />
      {{ label ?? entityText('delete', entity) }}
    </Button>
    <ConfirmDialog
      v-model:open="open"
      v-bind="{
        ...deleteDialog(name, { entity, irreversible, note }),
        ...(title ? { title } : {}),
      }"
      @confirm="emit('confirm')"
    />
  </div>
</template>

<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { ref } from 'vue';

import { Button } from '@/Components/ui/button';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';

import ConfirmDialog from './ConfirmDialog.vue';

/** A form's `#danger-zone` action: an outlined destructive button behind a confirmation. */
defineProps<{
  /** What is deleted: a key in lang/admin/{locale}/entities.php. */
  entity: string;
  /** The record's own name, for the question. */
  name?: string | null;
  /** The button's text, where "Ištrinti pareigybę" would not do. */
  label?: string;
  /** The question, where the record's name would not do. */
  title?: string;
  irreversible?: boolean;
  /** A consequence the reader cannot guess. */
  note?: string;
  disabled?: boolean;
}>();

const emit = defineEmits<{ confirm: [] }>();

const open = ref(false);
</script>
