<template>
  <RecordAlert tone="neutral" :icon="Archive" data-slot="archived-record-alert">
    {{ $t('archive.read_only') }}
    <template #actions>
      <Button
        type="button"
        variant="outline"
        voice="sentence"
        size="sm"
        :disabled="pending"
        @click="unarchive"
      >
        <ArchiveRestore aria-hidden="true" />
        {{ $t('archive.unarchive') }}
      </Button>
      <UnarchiveConfirmDialog v-model:confirmation="confirmation" @confirm="confirm" />
    </template>
  </RecordAlert>
</template>

<script setup lang="ts">
import { Archive, ArchiveRestore } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';

import type { ArchivableEntity } from './types';
import UnarchiveConfirmDialog from './UnarchiveConfirmDialog.vue';
import { useUnarchive } from './useUnarchive';

/** Shown on an archived record to whoever may bring it back; the status card already names the state. */
const props = defineProps<{
  entity: ArchivableEntity;
  recordId: string | number;
}>();

const { pending, confirmation, execute, confirm } = useUnarchive(() => props.entity);
const unarchive = () => execute(props.recordId);
</script>
