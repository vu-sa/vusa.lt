<template>
  <div class="flex flex-wrap items-center gap-2">
    <p v-if="overLimit" class="text-xs text-muted-foreground" role="status">
      {{
        $t('Vienu metu galima pasirinkti iki :count įrašų.', { count: String(TRASH_BATCH_LIMIT) })
      }}
    </p>
    <Button
      v-if="restoreCount > 0"
      variant="outline"
      size="sm"
      voice="sentence"
      :disabled="pending || overLimit"
      data-slot="collection-trash-restore"
      @click="emit('restore')"
    >
      <RotateCcw aria-hidden="true" />
      {{ label($t('common.restore'), restoreCount) }}
    </Button>
    <Button
      v-if="archiveCount > 0"
      variant="outline"
      size="sm"
      voice="sentence"
      :disabled="pending || overLimit"
      data-slot="collection-trash-archive"
      @click="emit('archive')"
    >
      <Archive aria-hidden="true" />
      {{ label($t('archive.move_to_archive'), archiveCount) }}
    </Button>
    <Button
      v-if="deleteCount > 0"
      variant="destructive"
      size="sm"
      voice="sentence"
      :disabled="pending || overLimit"
      data-slot="collection-trash-delete"
      @click="emit('delete')"
    >
      <Trash2 aria-hidden="true" />
      {{ label($t('trash.delete_forever'), deleteCount) }}
    </Button>
  </div>
</template>

<script setup lang="ts">
import { Archive, RotateCcw, Trash2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { TRASH_BATCH_LIMIT } from '@/Components/Collection/useTrashBulkActions';
import { Button } from '@/Components/ui/button';

const props = withDefaults(
  defineProps<{
    selectedCount: number;
    restoreCount: number;
    archiveCount?: number;
    deleteCount: number;
    pending?: boolean;
  }>(),
  { archiveCount: 0 },
);

const emit = defineEmits<{
  restore: [];
  archive: [];
  delete: [];
}>();

const overLimit = computed(() => props.selectedCount > TRASH_BATCH_LIMIT);

/** The count appears only when the action reaches fewer records than are selected. */
const label = (text: string, count: number) =>
  count === props.selectedCount ? text : `${text} (${count})`;
</script>
