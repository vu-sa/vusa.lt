<template>
  <div class="space-y-3" data-slot="agenda-item-notes-outdated">
    <RecordAlert role="alert">
      {{ $t('meetings.note_outdated') }}
      <template #actions>
        <Button variant="outline" size="sm" @click="reload">
          {{ $t('common.reload_page') }}
        </Button>
      </template>
    </RecordAlert>
    <!-- v-html: server copy sanitized on write (AgendaItemNote::notesHtml); live copy is editor schema output -->
    <div v-if="html" class="rc-prose max-h-64 overflow-y-auto text-sm" v-html="html" />
  </div>
</template>

<script setup lang="ts">
import { RecordAlert } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';

defineProps<{
  /** The last copy this tab could read in full. */
  html: string;
}>();

const reload = () => window.location.reload();
</script>
