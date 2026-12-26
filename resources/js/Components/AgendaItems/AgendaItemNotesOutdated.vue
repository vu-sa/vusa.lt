<template>
  <div class="space-y-3" data-slot="agenda-item-notes-outdated">
    <div role="alert" class="flex flex-wrap items-center justify-between gap-2">
      <p class="text-sm text-foreground">
        {{ $t('meetings.note_outdated') }}
      </p>
      <Button variant="outline" size="sm" voice="sentence" class="pointer-coarse:h-11" @click="reload">
        {{ $t('common.reload_page') }}
      </Button>
    </div>
    <!-- v-html: server copy sanitized on write (AgendaItemNote::notesHtml); live copy is editor schema output -->
    <div v-if="html" class="rc-prose max-h-64 overflow-y-auto text-sm" v-html="html" />
  </div>
</template>

<script setup lang="ts">
import { Button } from '@/Components/ui/button';

defineProps<{
  /** The last copy this tab could read in full. */
  html: string;
}>();

const reload = () => window.location.reload();
</script>
