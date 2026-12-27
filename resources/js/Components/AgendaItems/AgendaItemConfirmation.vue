<template>
  <div
    id="agenda-item-confirmation"
    :class="[PANEL_CLASS, 'space-y-4 px-4 py-4']"
    data-slot="agenda-item-confirmation"
  >
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
      <div class="min-w-0 flex-1 basis-56 text-sm">
        <p :class="['flex items-center gap-1.5 font-semibold', confirmation.confirmed_at ? 'text-status-success' : 'text-status-attention']">
          <component :is="confirmation.confirmed_at ? BadgeCheck : CircleDashed" class="size-4 shrink-0" aria-hidden="true" />
          {{ $t(confirmation.confirmed_at ? 'agenda_confirmation.confirmed' : 'agenda_confirmation.unconfirmed') }}
        </p>
        <p v-if="confirmedDetail" class="mt-0.5 text-muted-foreground wrap-anywhere">
          {{ confirmedDetail }}
        </p>
      </div>
      <Button v-if="editable && confirmation.confirmed_at" variant="ghost" size="sm" voice="sentence" :disabled="processing" @click="emit('undo')">
        <Undo2 class="size-4" aria-hidden="true" />
        {{ $t('agenda_confirmation.undo') }}
      </Button>
    </div>

    <template v-if="editable && !confirmation.confirmed_at">
      <div class="space-y-2 text-sm">
        <p class="text-foreground">
          {{ $t(confirmation.ready ? 'agenda_confirmation.review' : 'agenda_confirmation.fill_first') }}
        </p>
        <ul class="divide-y divide-border border-y border-border">
          <li v-for="check in checks" :key="check.key" class="flex min-h-11 items-center gap-2" :data-check="check.key" :data-done="check.done">
            <component
              :is="check.done ? Check : CircleDashed"
              :class="['size-4 shrink-0', check.done ? 'text-status-success' : check.optional ? 'text-muted-foreground' : 'text-status-attention']"
              aria-hidden="true"
            />
            <span class="min-w-0 flex-1">
              {{ check.label }}
              <span v-if="!check.done" class="text-muted-foreground">· {{ $t(check.optional ? 'agenda_confirmation.check_empty' : 'agenda_confirmation.check_missing') }}</span>
            </span>
            <Button v-if="!check.done" variant="ghost" size="sm" voice="sentence" @click="check.run()">
              {{ check.action }}
            </Button>
          </li>
        </ul>
      </div>

      <ul v-if="confirmation.ready && outcomes.length" class="divide-y divide-border border-y border-border text-sm" data-testid="agenda-item-recipients">
        <li v-for="outcome in outcomes" :key="outcome.key" class="flex min-h-11 flex-wrap items-center gap-x-4 gap-y-1 py-2" :data-outcome="outcome.key">
          <span class="flex min-w-0 flex-1 basis-56 items-start gap-2">
            <component :is="outcome.icon" class="mt-0.5 size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
            <span class="min-w-0 wrap-anywhere">{{ outcome.label }}</span>
          </span>
          <span v-if="outcome.notified" class="text-muted-foreground">{{ $t('agenda_confirmation.notified_already') }}</span>
          <span v-else-if="!outcome.people.length && !outcome.followers" class="flex items-center gap-1.5 text-status-attention">
            <BellOff class="size-4 shrink-0" aria-hidden="true" />{{ $t('agenda_confirmation.notified_none') }}
          </span>
          <span v-else class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
            <LabelledUsersFact v-if="outcome.people.length" :label="$t('agenda_confirmation.notified')" :popover-title="$t('agenda_confirmation.notified')" :users="outcome.people" />
            <span v-if="outcome.followers" class="text-muted-foreground">{{ $tChoice('agenda_confirmation.followers', outcome.followers, { count: String(outcome.followers) }) }}</span>
          </span>
        </li>
      </ul>

      <div v-if="confirmation.ready" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <p class="min-w-0 max-w-prose flex-1 basis-64 text-sm text-muted-foreground wrap-anywhere">
          {{ $t('agenda_confirmation.completes') }}
          {{ $t('agenda_confirmation.change_later') }}
        </p>
        <Button :variant="quiet ? 'outline' : 'brand'" :voice="quiet ? 'sentence' : undefined" class="max-sm:w-full" :disabled="processing" data-testid="agenda-item-confirm" @click="emit('confirm')">
          <Loader2 v-if="processing" class="size-4 animate-spin" aria-hidden="true" />
          <BadgeCheck v-else class="size-4" aria-hidden="true" />
          {{ $t(confirmation.passes_to.length ? 'agenda_confirmation.confirm_and_pass' : 'common.confirm') }}
        </Button>
      </div>
    </template>
  </div>
</template>

<script lang="ts">
export interface ConfirmationCheck {
  key: string;
  label: string;
  done: boolean;
  /** Worth adding, but the item can be confirmed without it. */
  optional?: boolean;
  /** Says what the button lets you fill in. */
  action: string;
  run: () => void;
}
</script>

<script setup lang="ts">
import { BadgeCheck, BellOff, Check, CircleDashed, CornerUpRight, ListChecks, Loader2, Undo2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import LabelledUsersFact from '@/Components/Avatars/LabelledUsersFact.vue';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import type { AgendaItemConfirmation } from '@/Types/PendingAgendaItem';

/** The recording is finished: only a confirmed item counts as complete and goes on to the next body. */
const props = defineProps<{
  confirmation: AgendaItemConfirmation;
  /** What to look over before confirming, in the order it stands on the page. */
  checks: ConfirmationCheck[];
  editable?: boolean;
  /** The top alert already carries the brand confirm button, so this one stays outlined. */
  quiet?: boolean;
  processing?: boolean;
}>();

const emit = defineEmits<{ confirm: []; undo: [] }>();

const { formatNearDate } = useDateFormatter();

/** What confirming sets off, each with the people who will be told. */
const outcomes = computed(() => [
  ...props.confirmation.passes_to.map(({ institution, recipients, already_notified: notified }) => ({
    key: institution,
    icon: CornerUpRight,
    label: institution,
    people: recipients,
    followers: 0,
    notified,
  })),
  ...(props.confirmation.completes_agenda
    ? [{
        key: 'agenda',
        icon: ListChecks,
        label: $t('agenda_confirmation.agenda_completed'),
        people: props.confirmation.completes_agenda.recipients,
        followers: props.confirmation.completes_agenda.followers,
        notified: false,
      }]
    : []),
]);

const confirmedDetail = computed(() => {
  const { confirmed_at: confirmedAt, confirmed_by: confirmedBy } = props.confirmation;

  return confirmedAt ? [confirmedBy, formatNearDate(confirmedAt)].filter(Boolean).join(' · ') : null;
});
</script>
