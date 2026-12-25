<template>
  <div
    id="agenda-item-confirmation"
    :class="[PANEL_CLASS, 'flex flex-wrap items-center justify-between gap-x-4 gap-y-3 px-4 py-3']"
    data-slot="agenda-item-confirmation"
  >
    <div class="min-w-0 flex-1 basis-56 text-sm">
      <p :class="['flex items-center gap-1.5 font-semibold', confirmation.confirmed_at ? 'text-status-success' : 'text-status-attention']">
        <component :is="confirmation.confirmed_at ? BadgeCheck : CircleDashed" class="size-4 shrink-0" aria-hidden="true" />
        {{ $t(confirmation.confirmed_at ? 'agenda_confirmation.confirmed' : 'agenda_confirmation.unconfirmed') }}
      </p>
      <p v-if="detail" class="mt-0.5 text-muted-foreground wrap-anywhere">
        {{ detail }}
      </p>
    </div>
    <template v-if="editable">
      <Button v-if="confirmation.confirmed_at" variant="ghost" size="sm" voice="sentence" class="pointer-coarse:h-11" :disabled="processing" @click="emit('undo')">
        <Undo2 class="size-4" aria-hidden="true" />
        {{ $t('agenda_confirmation.undo') }}
      </Button>
      <Button v-else variant="outline" voice="sentence" class="max-sm:w-full" :disabled="processing" @click="emit('confirm')">
        <Loader2 v-if="processing" class="size-4 animate-spin" aria-hidden="true" />
        <BadgeCheck v-else class="size-4" aria-hidden="true" />
        {{ $t(confirmation.passes_to.length ? 'agenda_confirmation.confirm_and_pass' : 'agenda_confirmation.confirm') }}
      </Button>
    </template>
  </div>
</template>

<script setup lang="ts">
import { BadgeCheck, CircleDashed, Loader2, Undo2 } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed } from 'vue';

import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { AgendaItemConfirmation } from '@/Types/PendingAgendaItem';

/** The recording is finished: only a confirmed item counts as complete and goes on to the next body. */
const props = defineProps<{
  confirmation: AgendaItemConfirmation;
  editable?: boolean;
  processing?: boolean;
}>();

const emit = defineEmits<{ confirm: []; undo: [] }>();

const { formatNearDate } = useDateFormatter();

const detail = computed(() => {
  const { confirmed_at: confirmedAt, confirmed_by: confirmedBy, passes_to: passesTo } = props.confirmation;
  if (confirmedAt) {
    return [confirmedBy, formatNearDate(confirmedAt)].filter(Boolean).join(' · ');
  }

  return passesTo.length ? $t('agenda_confirmation.passes_to', { institutions: passesTo.join(', ') }) : null;
});
</script>
