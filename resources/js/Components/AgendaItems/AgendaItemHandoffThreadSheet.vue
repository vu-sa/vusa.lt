<template>
  <Sheet v-model:open="open">
    <SheetContent :side :class="['flex flex-col gap-0 p-0', sizeClasses]" data-testid="handoff-thread-sheet">
      <SheetHeader class="border-b border-border px-6 py-4">
        <SheetTitle class="text-xl font-semibold tracking-tight text-foreground">
          {{ $t('pending_agenda.thread') }}
        </SheetTitle>
        <SheetDescription :class="!item && 'sr-only'">
          {{ item?.title ?? $t('pending_agenda.title') }}
        </SheetDescription>
      </SheetHeader>
      <div class="min-h-0 flex-1 overflow-y-auto px-6 pt-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
        <AgendaItemHandoffThread
          v-if="threadId !== null"
          :key="threadId"
          :thread="item?.thread ?? { id: threadId, comments_count: 0 }"
          :institution="item?.origin.name ?? $t('pending_agenda.passes_other')"
          :show-title="false"
          always-open
        />
      </div>
    </SheetContent>
  </Sheet>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { trans as $t } from 'laravel-vue-i18n';

import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import { useSheetSide } from '@/Composables/useSheetSide';
import type { PendingAgendaItem } from '@/Types/PendingAgendaItem';

import AgendaItemHandoffThread from './AgendaItemHandoffThread.vue';

const props = defineProps<{
  /** Rows the page knows, for naming the thread; a notification may open one that no longer waits. */
  items: PendingAgendaItem[];
}>();

const threadId = defineModel<number | null>({ required: true });

const { side, sizeClasses } = useSheetSide();
const item = computed(() => props.items.find(candidate => candidate.thread?.id === threadId.value));
const open = computed({
  get: () => threadId.value !== null,
  set: (value) => { if (!value) threadId.value = null; },
});
</script>
