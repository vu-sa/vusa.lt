<template>
  <div :class="ROW_PADDING_CLASS" data-slot="reservation-resource-row">
    <div class="flex items-start gap-3">
      <label
        v-if="selecting && selectable"
        class="flex size-11 shrink-0 cursor-pointer items-center justify-center"
      >
        <Checkbox
          :model-value="selected"
          :aria-label="`${$t('Pažymėti')}: ${resource.name}`"
          @update:model-value="emit('toggle')"
        />
      </label>
      <button
        v-else-if="resource.image_url"
        type="button"
        class="relative shrink-0 cursor-zoom-in rounded-md transition-opacity after:absolute after:-inset-0.5 hover:opacity-80 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
        :aria-label="`${$t('Padidinti nuotrauką')}: ${resource.name}`"
        data-testid="open-photo"
        @click="emit('openPhoto', $event)"
      >
        <ResourceThumb :url="resource.image_url" />
      </button>
      <ResourceThumb v-else />

      <div
        class="flex min-h-10 min-w-0 flex-1 flex-wrap items-center justify-between gap-x-4 gap-y-2"
      >
        <div class="min-w-0 grow basis-44 space-y-0.5">
          <p class="flex flex-wrap items-baseline gap-x-2">
            <Link
              :href="route('resources.show', resource.id)"
              class="text-sm font-medium text-foreground hover:text-brand hover:underline"
            >
              {{ resource.name }}
            </Link>
            <span
              v-if="resource.pivot.quantity > 1"
              class="text-sm text-muted-foreground tabular-nums"
              data-slot="item-quantity"
              data-live-part="quantity"
            >
              ×{{ resource.pivot.quantity }}
            </span>
          </p>

          <div
            v-if="hasDetails"
            class="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-muted-foreground"
          >
            <span
              v-if="outcome"
              class="inline-flex flex-wrap items-center gap-x-1.5"
              data-live-part="outcome"
            >
              <StatusText :status="outcome" class="font-medium" />
              <span v-if="returnedOn" class="tabular-nums">{{ returnedOn }}</span>
              <span v-if="outcomeNote">„{{ outcomeNote }}“</span>
            </span>
            <span v-if="resource.location">{{ resource.location }}</span>
            <span
              v-if="customPeriod"
              class="inline-flex items-center gap-1 tabular-nums"
              data-testid="custom-period"
              data-live-part="period"
            >
              <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
              {{ customPeriod }}
            </span>
            <span
              v-if="overbooked"
              class="inline-flex items-center gap-1 font-medium text-status-danger"
              data-testid="overbooked"
            >
              <AlertCircle class="size-3.5 shrink-0" aria-hidden="true" />
              {{ $t('Trūksta išteklių šiam laikotarpiui') }}
            </span>
            <button
              v-if="showsHistoryButton"
              type="button"
              class="inline-flex items-center gap-1 u-touch hover:text-foreground"
              :aria-expanded="historyOpen"
              data-testid="decision-history-toggle"
              @click="historyOpen = !historyOpen"
            >
              <History class="size-3.5" aria-hidden="true" />
              {{ $t('Sprendimų istorija') }}
            </button>
          </div>
        </div>

        <CollectionRowActions
          v-if="!selecting"
          data-slot="reservation-row-actions"
          :actions="menu"
          @select="select"
        />

        <div v-if="historyOpen" class="basis-full pb-1">
          <ul
            v-if="historyOpen"
            class="space-y-2 border-l-2 border-border pl-3"
            data-testid="decision-history-list"
          >
            <li v-for="approval in approvals" :key="approval.id" class="space-y-0.5 text-xs">
              <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                <span
                  :class="
                    approval.reverted_at
                      ? 'text-muted-foreground line-through'
                      : 'font-medium text-foreground'
                  "
                >
                  {{ decisionLabel(approval.decision) }}
                </span>
                <span aria-hidden="true" class="text-muted-foreground">—</span>
                <span
                  :class="[
                    'inline-flex items-center gap-1.5',
                    approval.reverted_at ? 'text-muted-foreground line-through' : 'text-foreground',
                  ]"
                >
                  <UserAvatar
                    v-if="approval.user"
                    :user="approval.user"
                    size="xxs"
                    class="shrink-0"
                  />
                  <span>{{ approval.user?.name ?? $t('Nežinomas') }}</span>
                </span>
                <span class="text-muted-foreground tabular-nums">
                  · {{ formatDateTime(approval.created_at) }}
                </span>
              </div>

              <p v-if="approval.notes" class="text-foreground/90" data-testid="approval-note">
                „{{ approval.notes }}“
              </p>

              <p
                v-if="approval.reverted_at"
                class="text-muted-foreground"
                data-testid="approval-reverted"
              >
                {{
                  $t('reservations.history.reverted', {
                    user: approval.reverted_by?.name ?? $t('Nežinomas'),
                    date: formatDateTime(approval.reverted_at),
                  })
                }}
                <template v-if="approval.reversion_notes">
                  ·
                  {{
                    $t('reservations.history.reversion_reason', {
                      reason: approval.reversion_notes,
                    })
                  }}
                </template>
              </p>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertCircle, CalendarClock, History } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import { ROW_PADDING_CLASS } from '@/Components/Collection/rowList';
import { StatusText } from '@/Components/Patterns';
import { Checkbox } from '@/Components/ui/checkbox';
import { reservationResourceStatuses } from '@/Constants/statusIcons';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { formatDateTime } from '@/Utils/dateTime';
import type { ReservationResource } from '@/Utils/ReservationStatus';

import ResourceThumb from './ResourceThumb.vue';
import type { ReservationRecordApproval } from './types';
import { useReservationStepLabel } from './useReservationStepLabel';

const props = defineProps<{
  resource: ReservationResource & {
    location?: string | null;
    pivot: { approvals?: Partial<ReservationRecordApproval>[] };
  };
  actions: AdminRecordAction[];
  selecting?: boolean;
  selectable?: boolean;
  selected?: boolean;
  /** The item's own period, when it differs from the reservation's. */
  customPeriod?: string | null;
  overbooked?: boolean;
}>();

const emit = defineEmits<{ toggle: []; select: [key: string]; openPhoto: [event: MouseEvent] }>();

const { shortDate } = useReservationStepLabel();

const approvals = computed(
  () => (props.resource.pivot.approvals ?? []) as ReservationRecordApproval[],
);

const isRefused = computed(() => ['rejected', 'cancelled'].includes(props.resource.pivot.state));
const outcome = computed(() =>
  isRefused.value || props.resource.pivot.state === 'returned'
    ? reservationResourceStatuses[props.resource.pivot.state]
    : null,
);
const returnedOn = computed(() =>
  props.resource.pivot.returned_at ? shortDate(props.resource.pivot.returned_at) : null,
);
const outcomeApproval = computed(() =>
  isRefused.value
    ? approvals.value.find(
        ({ decision, reverted_at, notes }) =>
          decision === props.resource.pivot.state && !reverted_at && notes,
      )
    : undefined,
);
const outcomeNote = computed(() => outcomeApproval.value?.notes ?? null);

const historyOpen = ref(false);
/** A note or a reverted step must not be only in the menu; the note of the outcome is already in the row. */
const showsHistoryButton = computed(() =>
  approvals.value.some(
    (approval) => approval.reverted_at || (approval.notes && approval !== outcomeApproval.value),
  ),
);

const hasDetails = computed(() =>
  Boolean(
    outcome.value ||
    props.resource.location ||
    props.customPeriod ||
    props.overbooked ||
    showsHistoryButton.value,
  ),
);

/** A row always shows one action: its step's, else editing, else its history or another harmless one. */
const menu = computed<AdminRecordAction[]>(() => {
  const actions: AdminRecordAction[] = [
    ...props.actions,
    ...(approvals.value.length > 0 && !showsHistoryButton.value
      ? [{ key: 'history', label: $t('Sprendimų istorija'), icon: History, menuOnly: true }]
      : []),
  ];

  if (actions.some((action) => action.primary || (action.role === 'edit' && !action.menuOnly))) {
    return actions;
  }

  const shown =
    actions.find((action) => action.key === 'history') ??
    actions.find((action) => !action.destructive);

  return actions.map((action) =>
    action === shown ? { ...action, primary: true, menuOnly: false } : action,
  );
});

function select(key: string): void {
  if (key === 'history') {
    historyOpen.value = !historyOpen.value;
  } else {
    emit('select', key);
  }
}

const decisionLabel = (value: string) => $t(`reservations.decision.${value}`);
</script>
