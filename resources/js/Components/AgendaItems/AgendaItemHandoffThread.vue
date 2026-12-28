<template>
  <Collapsible v-model:open="open" data-slot="agenda-item-handoff-thread">
    <CollapsibleTrigger :class="TOGGLE_CLASS" data-testid="handoff-thread-toggle">
      <MessageSquare class="size-4" aria-hidden="true" />
      {{ count ? `${$t('pending_agenda.thread')} · ${count}` : $t('pending_agenda.thread_start') }}
      <ChevronDown
        class="size-4 transition-transform group-data-[state=open]/toggle:rotate-180"
        aria-hidden="true"
      />
    </CollapsibleTrigger>
    <CollapsibleContent class="space-y-3 pt-3">
      <p class="flex items-start gap-1.5 text-sm text-muted-foreground">
        <Eye class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        {{ $t('pending_agenda.thread_readers') }}
      </p>
      <DiscussionPanel
        commentable-type="agendaItemHandoff"
        :commentable-id="String(thread.id)"
        :show-title="false"
        :initial-count="thread.comments_count"
        @count="count = $event"
        @cancel-empty="open = false"
      />
    </CollapsibleContent>
  </Collapsible>
</template>

<script setup lang="ts">
import { ChevronDown, Eye, MessageSquare } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { ref } from 'vue';

import DiscussionPanel from '@/Components/Discussions/DiscussionPanel.vue';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import type { HandoffThread } from '@/Types/PendingAgendaItem';

import { TOGGLE_CLASS } from './journey';

/** The conversation two institutions share about a passed-on item, apart from either item's own comments. */
const props = defineProps<{ thread: HandoffThread; defaultOpen?: boolean }>();

const open = ref(props.defaultOpen);
const count = ref(props.thread.comments_count);
</script>
