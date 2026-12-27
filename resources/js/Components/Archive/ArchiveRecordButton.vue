<template>
  <div data-slot="archive-record" class="contents">
    <Button type="button" variant="outline" voice="sentence" @click="open = true">
      <Archive aria-hidden="true" />
      {{ $t('archive.archive') }}
    </Button>
    <ArchiveRecordDialog v-model:open="open" :entity :record-id :name />
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { Archive } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Button } from '@/Components/ui/button';

import ArchiveRecordDialog from './ArchiveRecordDialog.vue';
import type { ArchivableEntity } from './types';

/** An edit form's way to archive the record, beside its delete action. */
defineProps<{
  entity: ArchivableEntity;
  recordId: string | number;
  name: string;
}>();

const open = ref(false);
</script>
