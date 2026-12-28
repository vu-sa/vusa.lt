<template>
  <OverviewSection
    id="agenda-item-journey"
    variant="home"
    content-ruled
    :title="$t('pending_agenda.journey')"
    :icon="Waypoints"
    data-testid="agenda-item-journey"
  >
    <div :class="PANEL_CLASS">
      <ol class="p-4 sm:px-5">
        <AgendaItemJourneyStep
          v-if="from"
          step="from"
          :institution="from.institution"
          :members="from.members"
          :href="from.url"
          :icon="from.decision ? CircleCheck : CircleDashed"
          :icon-class="from.decision ? 'text-status-success' : 'text-status-attention'"
        >
          <template #state>
            <StatusText v-if="outcome(from.decision)" :status="outcome(from.decision)!" />
            <StatusText v-else :status="agendaHandoffStatuses.revising" />
            <span aria-hidden="true">·</span>
            <span>{{ journeyDate(from.meeting_date) }}</span>
          </template>
          <p v-if="studentVote(from.student_vote)" class="flex items-center gap-1.5 text-sm">
            <span class="text-muted-foreground">{{ $t('pending_agenda.student_vote') }}</span>
            <StatusText :status="studentVote(from.student_vote)!" />
          </p>
          <Collapsible v-if="from.student_position.length">
            <CollapsibleTrigger :class="TOGGLE_CLASS" data-testid="journey-position">
              <MessageSquareQuote class="size-4" aria-hidden="true" />
              {{ $t('meetings.item.student_position') }}
              <ChevronDown
                class="size-4 transition-transform group-data-[state=open]/toggle:rotate-180"
                aria-hidden="true"
              />
            </CollapsibleTrigger>
            <CollapsibleContent class="pt-3">
              <AgendaItemSharedPosition :position="from.student_position" />
            </CollapsibleContent>
          </Collapsible>
          <AgendaItemHandoffThread
            v-if="from.thread"
            :thread="from.thread"
            :default-open="openThread === from.thread.id"
          />
        </AgendaItemJourneyStep>

        <AgendaItemJourneyStep
          step="here"
          :institution="here.institution"
          :members="here.members"
          :icon="here.status?.icon ?? CircleDot"
          :icon-class="here.status ? statusRoleParts[here.status.role].text : 'text-foreground'"
          aria-current="step"
        >
          <template #state>
            <StatusText v-if="here.status" :status="here.status" />
            <span v-if="here.status && here.detail" aria-hidden="true">·</span>
            <span v-if="here.detail" class="wrap-anywhere">{{ here.detail }}</span>
          </template>
          <p
            v-if="missing.length"
            class="flex flex-wrap items-center gap-x-1.5 gap-y-2 text-sm"
            data-testid="journey-missing"
          >
            <span v-if="missing.some((check) => !check.optional)" class="text-status-attention">{{
              $t('agenda_confirmation.missing')
            }}</span>
            <template v-for="(check, index) in missing" :key="check.key">
              <span v-if="index > 0" class="text-muted-foreground" aria-hidden="true">·</span>
              <button
                type="button"
                class="relative text-left underline decoration-foreground/40 underline-offset-4 before:absolute before:-inset-x-1 before:-inset-y-3 hover:decoration-foreground focus-visible:outline-2 focus-visible:outline-ring"
                :class="check.optional ? 'text-muted-foreground' : 'text-foreground'"
                :data-check="check.key"
                :data-optional="check.optional || undefined"
                @click="check.run()"
              >
                {{ check.label }}
              </button>
            </template>
          </p>
        </AgendaItemJourneyStep>

        <AgendaItemJourneyStep
          v-for="stop in to"
          :key="stop.institution"
          step="to"
          :institution="stop.institution"
          :members="stop.members"
          :href="stop.url"
          :icon="stopStatus(stop).icon"
          :icon-class="statusRoleParts[stopStatus(stop).role].text"
        >
          <template #state>
            <StatusText :status="stopStatus(stop)" />
            <template v-if="stopDetail(stop)">
              <span aria-hidden="true">·</span>
              <span>{{ stopDetail(stop) }}</span>
            </template>
          </template>
          <AgendaItemHandoffThread
            v-if="stop.thread"
            :thread="stop.thread"
            :default-open="openThread === stop.thread.id"
          />
        </AgendaItemJourneyStep>

        <AgendaItemJourneyStep
          v-for="stop in next"
          :key="stop.institution"
          step="next"
          upcoming
          :institution="stop.institution"
          :members="stop.members"
          :icon="CircleDashed"
          icon-class="text-muted-foreground"
        >
          <template #state>
            <span v-if="!stop.recipients">{{ $t('pending_agenda.if_adopted') }}</span>
            <span v-else-if="stop.notified">{{ $t('agenda_confirmation.notified_already') }}</span>
            <span v-else-if="notifiesMembers(stop)">{{
              $tChoice('agenda_confirmation.notified_members', stop.members.length)
            }}</span>
            <LabelledUsersFact
              v-else-if="stop.recipients.length"
              :label="$t('agenda_confirmation.notified')"
              :popover-title="$t('agenda_confirmation.notified')"
              :users="stop.recipients"
            />
            <span v-else class="flex items-center gap-1.5 text-status-attention">
              <BellOff class="size-4 shrink-0" aria-hidden="true" />{{
                $t('agenda_confirmation.notified_none')
              }}
            </span>
          </template>
          <AgendaItemHandoffThread
            v-if="earlierThread(stop.institution)"
            :thread="earlierThread(stop.institution)!"
            :default-open="openThread === earlierThread(stop.institution)!.id"
          />
        </AgendaItemJourneyStep>
      </ol>

      <div v-if="canConfirm" class="space-y-4 border-t border-border p-4 sm:px-5">
        <div
          v-if="completes"
          class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm"
          data-testid="agenda-item-completes"
        >
          <span class="flex items-center gap-2"
            ><ListChecks class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />{{
              $t('agenda_confirmation.last_unconfirmed')
            }}</span
          >
          <LabelledUsersFact
            v-if="completes.recipients.length"
            :label="$t('agenda_confirmation.notified')"
            :popover-title="$t('agenda_confirmation.notified')"
            :users="completes.recipients"
          />
          <span v-if="completes.followers" class="text-muted-foreground">{{
            $tChoice('agenda_confirmation.followers', completes.followers, {
              count: String(completes.followers),
            })
          }}</span>
          <span
            v-if="!completes.recipients.length && !completes.followers"
            class="text-muted-foreground"
            >{{ $t('agenda_confirmation.notified_none') }}</span
          >
        </div>
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
          <p class="max-w-prose min-w-0 flex-1 basis-64 text-sm text-muted-foreground">
            <template v-if="next.length">
              {{ $t('agenda_confirmation.passing_confirms') }}
              {{
                $t(
                  sharesPosition ? 'agenda_confirmation.shares' : 'agenda_confirmation.shares_vote',
                )
              }}
            </template>
            {{ $t('agenda_confirmation.change_later') }}
          </p>
          <Button
            variant="brand"
            class="max-sm:w-full"
            :disabled="processing"
            data-testid="agenda-item-confirm"
            @click="emit('confirm')"
          >
            <Loader2 v-if="processing" class="size-4 animate-spin" aria-hidden="true" />
            <BadgeCheck v-else class="size-4" aria-hidden="true" />
            {{ $t(next.length ? 'agenda_confirmation.pass_on' : 'agenda_confirmation.confirm') }}
          </Button>
        </div>
      </div>
      <div
        v-else-if="editable && confirmation?.confirmed_at"
        class="flex justify-end border-t border-border px-4 py-2 sm:px-5"
      >
        <Button
          variant="ghost"
          size="sm"
          voice="sentence"
          class="pointer-coarse:h-11"
          :disabled="processing"
          data-testid="agenda-item-undo-confirmation"
          @click="emit('undo')"
        >
          <Undo2 class="size-4" aria-hidden="true" />
          {{ $t('agenda_confirmation.undo') }}
        </Button>
      </div>
    </div>
  </OverviewSection>
</template>

<script lang="ts">
export interface JourneyCheck {
  key: string;
  /** Names the part and leads to it. */
  label: string;
  done: boolean;
  /** Worth adding, but the item can be confirmed without it. */
  optional?: boolean;
  run: () => void;
}
</script>

<script setup lang="ts">
import {
  BadgeCheck,
  BellOff,
  ChevronDown,
  CircleCheck,
  CircleDashed,
  CircleDot,
  ListChecks,
  Loader2,
  MessageSquareQuote,
  Undo2,
  Waypoints,
} from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed } from 'vue';

import LabelledUsersFact from '@/Components/Avatars/LabelledUsersFact.vue';
import { OverviewSection, StatusText } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import { Button } from '@/Components/ui/button';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/Components/ui/collapsible';
import {
  agendaHandoffStatuses,
  agendaItemStatuses,
  statusRoleParts,
  voteStatuses,
  type StatusPresentation,
} from '@/Constants/statusIcons';
import type {
  AgendaItemConfirmation,
  AgendaItemHandoff,
  ConfirmationPerson,
} from '@/Types/PendingAgendaItem';

import AgendaItemHandoffThread from './AgendaItemHandoffThread.vue';
import AgendaItemJourneyStep from './AgendaItemJourneyStep.vue';
import AgendaItemSharedPosition from './AgendaItemSharedPosition.vue';
import { TOGGLE_CLASS, useJourneyDate } from './journey';

/** The institutions one question goes through, the same for each of them. Confirming passes it on. */
const props = withDefaults(
  defineProps<{
    here: {
      institution: string;
      members: ConfirmationPerson[];
      status?: StatusPresentation;
      detail?: string | null;
    };
    handoff?: Pick<AgendaItemHandoff, 'from' | 'to'> | null;
    confirmation?: AgendaItemConfirmation | null;
    /** What the recording needs before it can be confirmed, in the order it stands on the page. */
    checks?: JourneyCheck[];
    editable?: boolean;
    processing?: boolean;
    /** A tap not saved yet already refused it, so it goes nowhere. */
    refused?: boolean;
    sharesPosition?: boolean;
    /** The conversation a notification links to. */
    openThread?: number | null;
  }>(),
  {
    handoff: null,
    confirmation: null,
    checks: () => [],
    openThread: null,
  },
);

const emit = defineEmits<{ confirm: []; undo: [] }>();

const journeyDate = useJourneyDate();

const from = computed(() => props.handoff?.from ?? null);

const canConfirm = computed(() =>
  Boolean(props.editable && props.confirmation?.ready && !props.confirmation.confirmed_at),
);
const missing = computed(() =>
  props.editable && !props.confirmation?.confirmed_at
    ? props.checks.filter((check) => !check.done)
    : [],
);
const completes = computed(() => props.confirmation?.completes_agenda ?? null);

/** Named before the vote; who gets the message is known once everything is filled in. */
const next = computed(() => {
  if (props.refused || !props.confirmation || props.confirmation.confirmed_at) return [];
  if (canConfirm.value) {
    return props.confirmation.passes_to.map(
      ({ institution, members, recipients, already_notified: notified }) => ({
        institution,
        members,
        recipients,
        notified,
      }),
    );
  }

  return props.confirmation.if_adopted.map(({ institution, members }) => ({
    institution,
    members,
    recipients: null,
    notified: false,
  }));
});

/** Then the same faces would stand twice on one line. */
const notifiesMembers = ({
  members,
  recipients,
}: {
  members: ConfirmationPerson[];
  recipients: ConfirmationPerson[] | null;
}) =>
  members.length > 0 &&
  recipients?.length === members.length &&
  recipients.every(({ id }) => members.some((member) => member.id === id));

const DECISIONS: Record<string, StatusPresentation> = {
  positive: agendaItemStatuses.decision_positive,
  negative: agendaItemStatuses.decision_negative,
  neutral: agendaItemStatuses.neutral_decided,
};
const outcome = (value: string | null): StatusPresentation | undefined =>
  value ? DECISIONS[value] : undefined;
const studentVote = (value: string | null): StatusPresentation | undefined =>
  value ? voteStatuses[value as keyof typeof voteStatuses] : undefined;

/** An institution told before the confirmation was taken back stands once: as the next stop, with its conversation. */
const isNext = (institution: string) => next.value.some((stop) => stop.institution === institution);
const to = computed(() =>
  (props.handoff?.to ?? []).filter(
    (stop) => stop.status !== 'revising' || !isNext(stop.institution),
  ),
);
const earlierThread = (institution: string) =>
  props.handoff?.to.find((stop) => stop.institution === institution)?.thread;

type Stop = AgendaItemHandoff['to'][number];
const stopStatus = (stop: Stop): StatusPresentation =>
  outcome(stop.decision) ?? agendaHandoffStatuses[stop.status];
const stopDetail = (stop: Stop): string | null => {
  if (stop.status === 'listed') return journeyDate(stop.meeting_date);
  if (stop.status === 'dismissed' || stop.status === 'revising') return null;

  return stop.notified_at
    ? $t('pending_agenda.next_notified', { date: journeyDate(stop.notified_at) })
    : $t('pending_agenda.next_untold');
};
</script>
