<template>
  <div data-slot="agenda-item-handoff-thread">
    <template v-if="opened">
      <DiscussionPanel
        commentable-type="agendaItemHandoff"
        :commentable-id="String(thread.id)"
        :title="$t('pending_agenda.thread')"
        :show-title
        :initial-count="thread.comments_count"
        @cancel-empty="opened = alwaysOpen"
      />
      <p class="mt-4 flex items-start gap-1.5 text-xs text-muted-foreground">
        <Eye class="mt-px size-3.5 shrink-0" aria-hidden="true" />
        {{ $t('pending_agenda.thread_readers', { institution }) }}
      </p>
    </template>
    <FillActionButton v-else :label="$t('pending_agenda.ask', { institution })" :icon="MessageSquare" class="h-auto max-w-full py-2 whitespace-normal" @click="opened = true" />
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';
import { Eye, MessageSquare } from '@lucide/vue';

import DiscussionPanel from '@/Components/Discussions/DiscussionPanel.vue';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import type { HandoffThread } from '@/Types/PendingAgendaItem';

/** The conversation two bodies share about a passed-on item, apart from either item's own comments. */
const props = withDefaults(defineProps<{
  thread: HandoffThread;
  /** The other body, named because it reads along. */
  institution: string;
  alwaysOpen?: boolean;
  showTitle?: boolean;
}>(), { showTitle: true });

const opened = ref(props.alwaysOpen || props.thread.comments_count > 0);
</script>
