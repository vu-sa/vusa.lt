<template>
  <!--
    Every decision — row-level or bulk — goes through this dialog. Approving advances each item one
    step along created → reserved → lent → returned, so the operator has to see what their click is
    about to do before it happens, and can attach a note explaining why.
  -->
  <Dialog :open @update:open="emit('update:open', $event)">
    <DialogContent class="max-w-lg" data-slot="reservation-decision-dialog">
      <DialogHeader>
        <DialogTitle>{{ title }}</DialogTitle>
        <DialogDescription>{{ description }}</DialogDescription>
      </DialogHeader>

      <div class="flex flex-col gap-4">
        <div :class="['flex flex-col gap-3 rounded-md border p-3 text-sm', isDestructive ? 'border-destructive/40' : 'border-border']">
          <div v-for="group in groups" :key="group.state" class="flex flex-col gap-1">
            <StatusText :status="group.status" class="gap-1.5 font-medium" />
            <ul class="ml-5 flex flex-col gap-0.5">
              <li v-for="item in group.items" :key="item.key" class="flex gap-2">
                <span :class="['mt-[0.45rem] size-1.5 shrink-0 rounded-xs', isDestructive ? 'bg-destructive' : 'bg-foreground']" />
                <!-- One run of text, so a long name and its reservation wrap together. -->
                <span class="min-w-0 break-words">
                  {{ item.name }}
                  <span v-if="item.quantity > 1" class="text-muted-foreground">×{{ item.quantity }}</span>
                  <span class="text-xs text-muted-foreground">· {{ item.reservation }}</span>
                </span>
              </li>
            </ul>
          </div>
        </div>

        <!-- Rejection is only legal out of `created`; the rest of a mixed selection is skipped. -->
        <p v-if="decision === 'rejected' && hasUnrejectable" class="text-xs text-muted-foreground">
          {{ $t('reservations.bulk.reject_only_pending') }}
        </p>
        <p v-if="decision === 'resolved'" class="text-xs text-muted-foreground">
          {{ $t('reservations.bulk.resolve_hint') }}
        </p>
        <p v-if="decision === 'backtracked'" class="text-xs text-muted-foreground">
          {{ $t('reservations.bulk.backtrack_hint') }}
        </p>

        <div class="flex flex-col gap-2">
          <Label for="reservation-decision-notes">
            {{ $t('reservations.actions.notes') }}
            <span class="text-muted-foreground">({{ $t('reservations.actions.notes_optional') }})</span>
          </Label>
          <Textarea id="reservation-decision-notes" v-model="notes" rows="2" :placeholder="notesPlaceholder" />
        </div>

        <div class="flex justify-end gap-2">
          <Button variant="ghost" voice="sentence" class="pointer-coarse:h-11" @click="emit('update:open', false)">
            {{ $t('reservations.actions.cancel') }}
          </Button>
          <Button
            :variant="isDestructive ? 'destructive' : 'brand'"
            class="pointer-coarse:h-11"
            :disabled="processing || pivotIds.length === 0"
            @click="submit"
          >
            <component :is="icon" aria-hidden="true" />
            {{ confirmLabel }}
          </Button>
        </div>
      </div>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { Ban, Check, CheckCheck, PackageCheck, PackageX, Undo2, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

import { StatusText } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/Components/ui/dialog';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { reservationResourceStatuses } from '@/Constants/statusIcons';
import {
  getActionablePivotIds,
  getBacktrackAction,
  getCancellablePivotIds,
  getLendablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  getRejectablePivotIds,
  getUncollectedPivotIds,
  type DashboardReservation,
  type ReservationPrimaryAction,
  type ReservationResourceState,
} from '@/Utils/ReservationStatus';

import type { ReservationDecision } from './types';

const props = defineProps<{
  open: boolean;
  decision: ReservationDecision;
  targets: DashboardReservation[];
}>();

const emit = defineEmits<{
  'update:open': [open: boolean];
  /** The server accepted the decision; the caller refreshes its rows. */
  'done': [];
}>();

const notes = ref('');
const processing = ref(false);

watch(() => props.open, (open) => {
  if (open) {
    notes.value = '';
  }
});

/** The step an approval advances; an expired request has none, so a bulk approval skips it. */
function approvalOf(reservation: DashboardReservation): ReservationPrimaryAction | null {
  const primary = getPrimaryAction(reservation);

  return primary?.decision === 'approved' ? primary : null;
}

/**
 * Which pivots the decision submits. Never reservation ids — the approval endpoint operates on
 * reservation_resource rows, and a selected reservation may hold items this user cannot touch.
 */
function pivotIdsFor(reservation: DashboardReservation): string[] {
  switch (props.decision) {
    case 'approved':
      return approvalOf(reservation)?.pivotIds ?? [];
    case 'lent':
      return getLendablePivotIds(reservation);
    case 'rejected':
      return getRejectablePivotIds(reservation);
    case 'not_collected':
      return getUncollectedPivotIds(reservation);
    // Fully resolving takes every item still in flight, whatever step it is on.
    case 'resolved':
      return getActionablePivotIds(reservation);
    case 'backtracked':
      return getBacktrackAction(reservation)?.pivotIds ?? [];
    default:
      return getCancellablePivotIds(reservation);
  }
}

const pivotIds = computed(() => props.targets.flatMap(pivotIdsFor));

const hasUnrejectable = computed(() =>
  props.targets.some(reservation =>
    getActionablePivotIds(reservation).length > getRejectablePivotIds(reservation).length));

const TRANSITION_LABELS: Partial<Record<ReservationResourceState, string>> = {
  created: 'reservations.bulk.will_approve',
  reserved: 'reservations.bulk.will_hand_over',
  lent: 'reservations.bulk.will_return',
};

const BACKTRACK_LABELS: Partial<Record<ReservationResourceState, string>> = {
  reserved: 'reservations.bulk.will_backtrack_approval',
  lent: 'reservations.bulk.will_backtrack_hand_over',
  returned: 'reservations.bulk.will_backtrack_return',
};

const OUTCOME_LABELS: Record<string, string> = {
  lent: 'reservations.bulk.will_lend',
  rejected: 'reservations.bulk.will_reject',
  cancelled: 'reservations.bulk.will_cancel',
  resolved: 'reservations.bulk.will_resolve',
  not_collected: 'reservations.bulk.will_not_collected',
};

/** The state each item ends in, whose icon and colour its group carries. */
const APPROVED_STATE: Partial<Record<ReservationResourceState, ReservationResourceState>> = {
  created: 'reserved',
  reserved: 'lent',
  lent: 'returned',
};

const BACKTRACKED_STATE: Partial<Record<ReservationResourceState, ReservationResourceState>> = {
  reserved: 'created',
  lent: 'reserved',
  returned: 'lent',
};

const OUTCOME_STATE = {
  lent: 'lent',
  rejected: 'rejected',
  cancelled: 'cancelled',
  resolved: 'returned',
  not_collected: 'cancelled',
} satisfies Partial<Record<ReservationDecision, ReservationResourceState>>;

function resultingState(from: ReservationResourceState): ReservationResourceState {
  switch (props.decision) {
    case 'approved':
      return APPROVED_STATE[from] ?? from;
    case 'backtracked':
      return BACKTRACKED_STATE[from] ?? from;
    default:
      return OUTCOME_STATE[props.decision];
  }
}

/** Group the affected items by the transition they trigger, so the dialog cannot mislead. */
const groups = computed(() => {
  const byKey = new Map<string, { key: string; name: string; quantity: number; reservation: string }[]>();
  const perState = props.decision === 'approved' || props.decision === 'backtracked';

  props.targets.forEach((reservation) => {
    const ids = pivotIdsFor(reservation);

    reservation.resources
      .filter(resource => ids.includes(String(resource.pivot.id)))
      .forEach((resource) => {
        // Approving advances each state differently, so group by state. The others are uniform.
        const key = perState ? resource.pivot.state : props.decision;
        const items = byKey.get(key) ?? [];

        items.push({
          key: String(resource.pivot.id),
          name: resource.name,
          quantity: resource.pivot.quantity,
          reservation: reservation.name,
        });
        byKey.set(key, items);
      });
  });

  return [...byKey.entries()].map(([state, items]) => {
    const labelKey = props.decision === 'approved'
      ? TRANSITION_LABELS[state as ReservationResourceState]
      : props.decision === 'backtracked'
        ? BACKTRACK_LABELS[state as ReservationResourceState]
        : OUTCOME_LABELS[props.decision];

    const status = reservationResourceStatuses[resultingState(state as ReservationResourceState)];

    return { state, status: { ...status, label: labelKey ?? status.label }, items };
  });
});

const isDestructive = computed(() => ['rejected', 'cancelled', 'not_collected'].includes(props.decision));

/** The one stage every approved item moves to; a mixed bulk selection has none and keeps the general wording. */
const sharedApproval = computed(() => {
  const approvals = props.targets.map(approvalOf).filter(approval => approval !== null);

  return approvals.length > 0 && approvals.every(({ kind }) => kind === approvals[0]!.kind) ? approvals[0]! : null;
});

/** Items past their time are being recorded as returned rather than hurried through the remaining steps. */
const isClosing = computed(() => props.targets.length > 0
  && props.targets.every(reservation => getPrimaryAction(reservation)?.kind === 'close'));

const titleKey = computed(() => {
  if (props.decision === 'approved') {
    return { handOver: 'hand_over_title', takeBack: 'return_title', approve: 'approve_title', close: 'approve_title' }[sharedApproval.value?.kind ?? 'approve'];
  }
  if (props.decision === 'resolved') {
    return isClosing.value ? 'return_title' : 'resolve_title';
  }

  return {
    lent: 'lend_title',
    rejected: 'reject_title',
    cancelled: 'cancel_title',
    backtracked: 'backtrack_title',
    not_collected: 'not_collected_title',
  }[props.decision];
});

const title = computed(() => $t(`reservations.bulk.${titleKey.value}`));

const description = computed(() =>
  $tChoice('reservations.bulk.affects', pivotIds.value.length, { count: pivotIds.value.length }));

const confirmLabel = computed(() => {
  if (props.decision === 'approved') {
    return $t(sharedApproval.value ? getPrimaryActionLabelKey(sharedApproval.value) : 'reservations.actions.approve');
  }
  if (props.decision === 'resolved' && isClosing.value) {
    return $t('reservations.actions.mark_returned');
  }

  return $t(`reservations.actions.${{
    lent: 'mark_lent',
    rejected: 'reject',
    cancelled: 'cancel_reservation',
    resolved: 'resolve',
    backtracked: 'backtrack',
    not_collected: 'not_collected',
  }[props.decision]}`);
});

const notesPlaceholder = computed(() => $t(`reservations.actions.${{
  approved: 'notes_placeholder',
  lent: 'notes_placeholder',
  rejected: 'reject_notes_placeholder',
  cancelled: 'notes_placeholder',
  resolved: 'notes_placeholder',
  not_collected: 'notes_placeholder',
  backtracked: 'backtrack_notes_placeholder',
}[props.decision]}`));

const icon = computed(() => ({
  approved: Check,
  lent: PackageCheck,
  resolved: CheckCheck,
  cancelled: Ban,
  backtracked: Undo2,
  rejected: X,
  not_collected: PackageX,
}[props.decision]));

function submit(): void {
  if (pivotIds.value.length === 0) {
    return;
  }

  processing.value = true;

  // Fully resolving and backtracking walk the state chain server-side; the rest are a single decision.
  const url = props.decision === 'resolved'
    ? route('approvals.resolve')
    : props.decision === 'backtracked'
      ? route('approvals.backtrack')
      : route('approvals.bulkStore');

  const payload: Record<string, unknown> = {
    approvable_type: 'reservation_resource',
    approvable_ids: pivotIds.value,
    notes: notes.value || null,
  };

  // The server skips an item that has moved on since this dialog listed it.
  if (props.decision !== 'resolved') {
    payload.expected_states = Object.fromEntries(props.targets
      .flatMap(({ resources }) => resources)
      .filter(({ pivot }) => pivotIds.value.includes(String(pivot.id)))
      .map(({ pivot }) => [String(pivot.id), pivot.state]));
  }

  if (props.decision !== 'resolved' && props.decision !== 'backtracked') {
    // Never collected is a cancellation the administrator records.
    payload.decision = { not_collected: 'cancelled', lent: 'approved' }[props.decision as string] ?? props.decision;
    payload.step = 1;
  }

  router.post(url, payload, {
    preserveScroll: true,
    onSuccess: () => {
      emit('update:open', false);
      emit('done');
    },
    onFinish: () => {
      processing.value = false;
    },
  });
}
</script>
