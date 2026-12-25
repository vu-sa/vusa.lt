<template>
  <SegmentedToggle
    voice="sentence"
    :model-value="showDeleted ? 'deleted' : 'active'"
    :options
    :label="$t('Rodinys')"
    data-slot="trash-view-toggle"
    @update:model-value="handleChange"
  />
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { Trash2Icon } from '@lucide/vue';

import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';

const props = defineProps<{
  showDeleted?: boolean;
  deletedCount?: number;
}>();

const emit = defineEmits<(e: 'update:showDeleted', showDeleted: boolean) => void>();

/** An empty trash needs no count — the zero adds noise without informing. */
const hasDeletedRecords = computed(() => (props.deletedCount ?? 0) > 0);

const options = computed(() => [
  { value: 'active' as const, label: $t('trash.active_records'), testId: 'show-active-toggle' },
  {
    value: 'deleted' as const,
    label: hasDeletedRecords.value
      ? `${$t('trash.deleted_records')} · ${props.deletedCount}`
      : $t('trash.deleted_records'),
    icon: Trash2Icon,
    testId: 'show-deleted-toggle',
  },
]);

const handleChange = (value: 'active' | 'deleted') => {
  emit('update:showDeleted', value === 'deleted');
};
</script>
