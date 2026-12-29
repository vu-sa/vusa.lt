<template>
  <div data-slot="cadence-list" class="space-y-3">
    <EmptyState v-if="cadences.length === 0 && !adding" compact :title="emptyMessage" />

    <ul v-else-if="cadences.length" :class="ROW_LIST_BOX_CLASS">
      <li v-for="cadence in cadences" :key="cadence.id" :class="ROW_ITEM_CLASS">
        <div v-if="editingId === cadence.id" :class="['min-w-0 flex-1', ROW_PADDING_CLASS]">
          <CadenceRowForm
            :model-value="cadence"
            :processing
            :errors
            @save="(value) => emit('update', cadence, value)"
            @cancel="emit('cancel-edit')"
          />
        </div>

        <CollectionRow
          v-else
          :actions="readonly ? [] : rowActions()"
          :class="['min-w-0 flex-1', ROW_PADDING_CLASS]"
          data-slot="cadence-row"
          @select="(key) => selectAction(key, cadence)"
        >
          <template #lead>
            <DateBadge :date="cadence.start_date" />
          </template>
          <!-- Derived from the dates rather than typed: the two can never disagree. -->
          <p class="truncate font-semibold text-foreground">
            {{ cadence.label }}
          </p>
          <p class="mt-0.5 truncate text-xs text-muted-foreground tabular-nums">
            {{ cadence.start_date }} — {{ cadence.end_date }}
          </p>
        </CollectionRow>
      </li>
    </ul>

    <ConfirmDialog
      :open="toDelete !== null"
      v-bind="
        deleteDialog(toDelete?.label, {
          entity: 'cadence',
          irreversible: true,
          note: $t('cadences.delete_note'),
        })
      "
      @update:open="
        (open) => {
          if (!open) toDelete = null;
        }
      "
      @confirm="confirmDelete"
    />

    <div v-if="adding" class="border border-dashed border-border p-3">
      <CadenceRowForm
        :model-value="prefill"
        :processing
        :errors
        @save="(value) => emit('create', value)"
        @cancel="emit('cancel-add')"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { Pencil, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import CollectionRow from '@/Components/Collection/CollectionRow.vue';
import {
  ROW_ITEM_CLASS,
  ROW_LIST_BOX_CLASS,
  ROW_PADDING_CLASS,
} from '@/Components/Collection/rowList';
import { ConfirmDialog, DateBadge } from '@/Components/Patterns';
import EmptyState from '@/Components/Patterns/EmptyState.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { deleteDialog } from '@/Utils/deleteDialog';

import CadenceRowForm, { type CadenceDraft } from './CadenceRowForm.vue';

export interface CadenceRow {
  id: string;
  start_date: string;
  end_date: string;
  label: string;
}

withDefaults(
  defineProps<{
    cadences: CadenceRow[];
    emptyMessage: string;
    editingId?: string | null;
    adding?: boolean;
    processing?: boolean;
    errors?: Record<string, string>;
    readonly?: boolean;
    prefill?: CadenceDraft | null;
  }>(),
  {
    editingId: null,
    adding: false,
    processing: false,
    errors: () => ({}),
    readonly: false,
    prefill: null,
  },
);

const emit = defineEmits<{
  edit: [id: string];
  'cancel-edit': [];
  'cancel-add': [];
  create: [value: CadenceDraft];
  update: [cadence: CadenceRow, value: CadenceDraft];
  delete: [cadence: CadenceRow];
}>();

const toDelete = ref<CadenceRow | null>(null);

const rowActions = (): AdminRecordAction[] => [
  { key: 'edit', label: $t('common.edit'), icon: Pencil, role: 'edit' },
  { key: 'delete', label: $t('common.delete'), icon: Trash2, destructive: true },
];

function selectAction(key: string, cadence: CadenceRow): void {
  if (key === 'edit') {
    emit('edit', cadence.id);
  } else if (key === 'delete') {
    toDelete.value = cadence;
  }
}

function confirmDelete(): void {
  if (toDelete.value) {
    emit('delete', toDelete.value);
  }
  toDelete.value = null;
}
</script>
