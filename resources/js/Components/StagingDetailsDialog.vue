<template>
  <Dialog v-model:open="open">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle>{{ $t('staging.details_title') }}</DialogTitle>
        <DialogDescription>{{ $t('staging.details_description') }}</DialogDescription>
      </DialogHeader>
      <ul class="divide-y divide-border border-y border-border" data-slot="staging-details">
        <li v-for="note in notes" :key="note.topic" class="flex items-start gap-3 py-3 text-sm">
          <component
            :is="topicIcons[note.topic]"
            class="mt-0.5 size-4 shrink-0 text-status-attention"
            aria-hidden="true"
          />
          {{ $t(note.key) }}
        </li>
      </ul>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { FileWarning, CloudOff, RotateCcw, Mail } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';

import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { useStaging, type StagingTopic } from '@/Composables/useStaging';

const open = defineModel<boolean>('open', { default: false });

const { notes } = useStaging();

const topicIcons: Record<StagingTopic, typeof Mail> = {
  reset: RotateCcw,
  files: FileWarning,
  sharepoint: CloudOff,
  mail: Mail,
};
</script>
