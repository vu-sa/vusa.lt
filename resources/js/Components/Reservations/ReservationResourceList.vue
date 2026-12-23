<template>
  <div data-slot="reservation-resource-list">
    <EmptyState
      v-if="resources.length === 0"
      :title="$t('Ištekliai dar nepridėti')"
      :description="$t('Pridėk išteklių, kuriuos šiai rezervacijai reikia paimti.')"
      :icon="ResourceIcon"
      :action-label="canEdit ? $t('Pridėti išteklių') : undefined"
      @action="emit('add-resource')"
    />

    <div v-else class="space-y-4">
      <section
        v-for="group in groupedResources"
        :key="group.key"
        class="overflow-hidden rounded-md border border-border"
        data-slot="reservation-unit-group"
        :data-unit-approvable="group.hasApprovable || undefined"
      >
        <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-border px-4 py-2.5">
          <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-xs font-semibold uppercase tracking-[0.06em] text-foreground">
                {{ group.shortname }}
              </h3>
              <span class="text-xs text-muted-foreground tabular-nums">
                {{ $tChoice('reservations.cart.items', group.items.length, { count: String(group.items.length) }) }}
              </span>
              <span
                v-if="viewerManagesAny && !group.hasApprovable"
                class="text-xs text-muted-foreground"
                data-slot="foreign-unit-note"
              >
                · {{ $t('reservations.record.other_unit_items') }}
              </span>
            </div>

            <div
              v-if="group.managers.length > 0"
              class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-muted-foreground"
              data-slot="resource-managers"
            >
              <span>{{ $t('reservations.record.unit_managers') }}:</span>
              <ul class="flex flex-wrap items-center gap-x-3 gap-y-1 text-foreground">
                <li v-for="manager in group.managers" :key="manager.id" class="inline-flex items-center gap-1.5">
                  <UserAvatar :user="manager" size="xxs" class="shrink-0" />
                  <a
                    v-if="manager.email"
                    :href="`mailto:${manager.email}`"
                    class="inline-flex items-center underline decoration-border underline-offset-4 hover:text-brand hover:decoration-brand pointer-coarse:min-h-11"
                  >{{ manager.name }}</a>
                  <span v-else>{{ manager.name }}</span>
                </li>
              </ul>
            </div>
          </div>

          <Button
            v-if="group.bulkAction"
            variant="outline"
            size="sm"
            voice="sentence"
            class="pointer-coarse:h-11"
            data-testid="unit-bulk-action"
            @click="onDecide(group.bulkAction.decision, group.unitTarget)"
          >
            <CheckCheck class="size-3.5" aria-hidden="true" />
            {{ group.bulkAction.label }}
          </Button>
        </header>

        <ul class="divide-y divide-border/60">
          <li
            v-for="resource in group.items"
            :key="resource.pivot.id"
            class="bg-card/60 px-4 py-3.5 backdrop-blur-sm transition-colors hover:bg-secondary/60 [.a11y-contrast_&]:bg-card [.a11y-contrast_&]:backdrop-blur-none"
            data-slot="reservation-resource-row"
          >
            <div class="flex items-start gap-3.5">
              <!-- Thumbnail grounds physical equipment without adding card-in-card chrome. -->
              <Link
                :href="route('resources.show', resource.id)"
                class="flex size-12 shrink-0 items-center justify-center overflow-hidden border border-border bg-secondary/50"
              >
                <span class="sr-only">{{ resource.name }}</span>
                <img
                  v-if="resource.image_url"
                  :src="resource.image_url"
                  alt=""
                  class="size-full object-cover"
                  loading="lazy"
                >
                <component :is="ResourceIcon" v-else class="size-5 text-muted-foreground" aria-hidden="true" />
              </Link>

              <div class="min-w-0 flex-1 space-y-2">
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                  <div class="min-w-0 grow basis-44 space-y-0.5">
                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                      <Link
                        :href="route('resources.show', resource.id)"
                        class="text-sm font-semibold text-foreground hover:text-brand hover:underline"
                      >
                        {{ resource.name }}
                      </Link>
                      <span
                        v-if="resource.pivot.quantity > 1"
                        class="text-sm font-medium text-muted-foreground tabular-nums"
                        data-slot="item-quantity"
                      >
                        ×{{ resource.pivot.quantity }}
                      </span>
                      <span v-if="resource.location" class="text-xs text-muted-foreground">
                        · {{ resource.location }}
                      </span>
                    </div>

                    <div
                      v-if="hasCustomPeriod(resource) || showItemOverdue(resource) || isOverbooked(resource)"
                      class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-0.5 text-xs"
                    >
                      <span
                        v-if="hasCustomPeriod(resource)"
                        class="inline-flex items-center gap-1 text-muted-foreground tabular-nums"
                        data-testid="custom-period"
                      >
                        <CalendarClock class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ formatCustomPeriod(resource.pivot.start_time!, resource.pivot.end_time!) }}
                      </span>

                      <span
                        v-if="showItemOverdue(resource)"
                        class="inline-flex items-center gap-1 font-medium text-status-danger"
                        data-testid="item-overdue"
                      >
                        <TriangleAlert class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ $t(resource.pivot.state === 'lent' ? 'reservations.record.item_late' : 'reservations.record.item_expired') }}
                      </span>

                      <span
                        v-if="isOverbooked(resource)"
                        class="inline-flex items-center gap-1 font-medium text-status-danger"
                        data-testid="overbooked"
                      >
                        <AlertCircle class="size-3.5 shrink-0" aria-hidden="true" />
                        {{ $t('Trūksta išteklių šiam laikotarpiui') }}
                      </span>
                    </div>
                  </div>

                  <CollectionRowActions
                    data-slot="reservation-row-actions"
                    :actions="resourceActions(resource)"
                    @select="key => selectResourceAction(resource, key)"
                  />
                </div>

                <ReservationLifecycleTrack
                  :state="resource.pivot.state"
                  :terminal-note="terminalNoteOf(resource)"
                />

                <!-- Who decided what, with notes and any later reversion. -->
                <div v-if="approvalsOf(resource).length > 0" class="pt-0.5">
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 text-xs text-muted-foreground transition-colors hover:text-foreground pointer-coarse:min-h-11"
                    :aria-expanded="isHistoryOpen(resource.pivot.id)"
                    data-testid="decision-history-toggle"
                    @click="toggleHistory(resource.pivot.id)"
                  >
                    <ChevronRight
                      :class="['size-3.5 transition-transform', isHistoryOpen(resource.pivot.id) && 'rotate-90']"
                      aria-hidden="true"
                    />
                    {{ $t('Sprendimų istorija') }}
                    <span class="tabular-nums">({{ approvalsOf(resource).length }})</span>
                  </button>

                  <ul
                    v-if="isHistoryOpen(resource.pivot.id)"
                    class="mt-2 space-y-2 border-l-2 border-border pl-3"
                    data-testid="decision-history-list"
                  >
                    <li v-for="approval in approvalsOf(resource)" :key="approval.id" class="space-y-0.5 text-xs">
                      <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                        <span :class="approval.reverted_at ? 'text-muted-foreground line-through' : 'font-medium text-foreground'">
                          {{ decisionLabel(approval.decision) }}
                        </span>
                        <span aria-hidden="true" class="text-muted-foreground">—</span>
                        <span :class="['inline-flex items-center gap-1.5', approval.reverted_at ? 'text-muted-foreground line-through' : 'text-foreground']">
                          <UserAvatar v-if="approval.user" :user="approval.user" size="xxs" class="shrink-0" />
                          <span>{{ approval.user?.name ?? $t('Nežinomas') }}</span>
                        </span>
                        <span class="text-muted-foreground tabular-nums">
                          · {{ formatDateTime(approval.created_at) }}
                        </span>
                      </div>

                      <p v-if="approval.notes" class="text-foreground/90" data-testid="approval-note">
                        „{{ approval.notes }}“
                      </p>

                      <p v-if="approval.reverted_at" class="text-muted-foreground" data-testid="approval-reverted">
                        {{ $t('reservations.history.reverted', {
                          user: approval.reverted_by?.name ?? $t('Nežinomas'),
                          date: formatDateTime(approval.reverted_at),
                        }) }}
                        <template v-if="approval.reversion_notes">
                          · {{ $t('reservations.history.reversion_reason', { reason: approval.reversion_notes }) }}
                        </template>
                      </p>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </li>
        </ul>
      </section>
    </div>

    <ReservationDecisionDialog
      v-model:open="decisionOpen"
      :decision
      :targets="decisionTargets"
      @done="emit('changed')"
    />

    <ConfirmDialog
      v-model:open="removeOpen"
      :title="$t('Pašalinti išteklių?')"
      :description="$t('Išteklius bus pašalintas iš šios rezervacijos.')"
      :confirm-label="$t('Pašalinti')"
      destructive
      @confirm="remove"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { AlertCircle, CalendarClock, CheckCheck, ChevronRight, Pencil, Trash2, TriangleAlert } from '@lucide/vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowActions from '@/Components/Collection/CollectionRowActions.vue';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { ResourceIcon } from '@/Components/icons';
import { ConfirmDialog, EmptyState } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import {
  getLendablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  isPivotUnresolved,
  type DashboardReservation,
} from '@/Utils/ReservationStatus';
import { formatDateTime, formatEventDateSpan, parseDate } from '@/Utils/dateTime';

import { reservationRowActions } from './reservationRowActions';
import ReservationDecisionDialog from './ReservationDecisionDialog.vue';
import ReservationLifecycleTrack from './ReservationLifecycleTrack.vue';
import type { ReservationDecision, ReservationRecordApproval, ReservationRecordResource } from './types';
import type { ResourceManagerContact } from './ResourceManagers.vue';

/** Accepts the full record resource shape as well as minimal fixtures in component tests. */
type ListResource = DashboardReservation['resources'][number] & {
  image_url?: string | null;
  location?: string | null;
  pivot: { approvals?: Partial<ReservationRecordApproval>[] };
  lowestCapacityAtDateTimeRange?: number | null;
  managers?: ResourceManagerContact[];
  can_edit?: boolean;
};

const props = defineProps<{
  /** The rows to show — the record's resources, already narrowed by any unit filter. */
  resources: (ReservationRecordResource | ListResource)[];
  /**
   * The same reservation through `ReservationPresenter::tableRows()`, the one source of the
   * approvable / backtrackable / cancellable flags — so a row never offers what the server refuses.
   */
  target: DashboardReservation;
  /** Parent reservation window; an item repeats its period only when it differs from this. */
  reservationStartTime?: string | null;
  reservationEndTime?: string | null;
  /** `reservations.update` on this record: changing or removing an item. */
  canEdit?: boolean;
}>();

const emit = defineEmits<{
  'add-resource': [];
  'edit': [resource: ListResource];
  /** A decision or removal went through; the page refreshes its props. */
  'changed': [];
}>();

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

const viewerManagesAny = computed(() =>
  props.target.resources.some(resource => resource.pivot.approvable));

/**
 * Only mark individual items as overdue when a multi-item reservation mixes overdue and
 * non-overdue items; otherwise the page's top `#alert` callout already states it once.
 */
const hasMixedOverdue = computed(() => {
  const items = props.resources as ListResource[];
  if (items.length <= 1) {
    return false;
  }

  const overdueCount = items.filter(resource => isPivotUnresolved(resource.pivot)).length;

  return overdueCount > 0 && overdueCount < items.length;
});

const showItemOverdue = (resource: ListResource) =>
  hasMixedOverdue.value && isPivotUnresolved(resource.pivot);

interface UnitGroup {
  key: string;
  shortname: string;
  items: ListResource[];
  managers: ResourceManagerContact[];
  hasApprovable: boolean;
  unitTarget: DashboardReservation;
  bulkAction: { label: string; decision: ReservationDecision } | null;
}

/**
 * Group by unit so unit managers appear once per unit instead of repeating on every item,
 * with the current administrator's own units placed first.
 */
const groupedResources = computed<UnitGroup[]>(() => {
  const byKey = new Map<string, { shortname: string; items: ListResource[]; managers: Map<string, ResourceManagerContact> }>();

  for (const resource of props.resources as ListResource[]) {
    const key = resource.tenant ? String(resource.tenant.id) : 'none';
    const existing = byKey.get(key) ?? {
      shortname: resource.tenant?.shortname ? $t(resource.tenant.shortname) : $t('reservations.record.no_unit'),
      items: [],
      managers: new Map<string, ResourceManagerContact>(),
    };

    existing.items.push(resource);

    for (const manager of resource.managers ?? []) {
      existing.managers.set(manager.id, manager);
    }

    byKey.set(key, existing);
  }

  const groups: UnitGroup[] = [...byKey.entries()].map(([key, group]) => {
    const pivotIds = new Set(group.items.map(item => String(item.pivot.id)));
    const flaggedItems = props.target.resources.filter(item => pivotIds.has(String(item.pivot.id)));
    const unitTarget: DashboardReservation = { ...props.target, resources: flaggedItems };
    const hasApprovable = flaggedItems.some(item => item.pivot.approvable);
    const primary = getPrimaryAction(unitTarget);
    const lendableCount = getLendablePivotIds(unitTarget).length;
    const bulkAction = primary && primary.pivotIds.length > 1
      ? {
          label: `${$t(getPrimaryActionLabelKey(primary))} (${primary.pivotIds.length})`,
          decision: primary.decision,
        }
      : !primary && lendableCount > 1
          ? { label: `${$t('reservations.actions.mark_lent')} (${lendableCount})`, decision: 'lent' as const }
          : null;

    return {
      key,
      shortname: group.shortname,
      items: group.items,
      managers: [...group.managers.values()],
      hasApprovable,
      unitTarget,
      bulkAction,
    };
  });

  // Sort the administrator's own units first without scrambling relative order within each bucket.
  return groups.sort((a, b) => Number(b.hasApprovable) - Number(a.hasApprovable));
});

const isEditable = (resource: ListResource) => resource.pivot.state === 'created';

const isRemovable = (resource: ListResource) => ['created', 'reserved'].includes(resource.pivot.state);

const isOverbooked = (resource: ListResource) =>
  isRemovable(resource) && (resource.lowestCapacityAtDateTimeRange ?? 0) < 0;

const MINUTE_MS = 60_000;

/** Only print a per-item period when it actually differs from the reservation's overall window. */
function hasCustomPeriod(resource: ListResource): boolean {
  if (!resource.pivot.start_time || !resource.pivot.end_time) {
    return false;
  }

  if (!props.reservationStartTime || !props.reservationEndTime) {
    return true;
  }

  const itemStart = parseDate(resource.pivot.start_time)?.getTime();
  const itemEnd = parseDate(resource.pivot.end_time)?.getTime();
  const parentStart = parseDate(props.reservationStartTime)?.getTime();
  const parentEnd = parseDate(props.reservationEndTime)?.getTime();

  if (itemStart === undefined || itemEnd === undefined || parentStart === undefined || parentEnd === undefined) {
    return true;
  }

  return Math.abs(itemStart - parentStart) > MINUTE_MS || Math.abs(itemEnd - parentEnd) > MINUTE_MS;
}

function formatCustomPeriod(start: string, end: string): string {
  const span = formatEventDateSpan(start, end, { locale: locale.value });

  return span.secondary ? `${span.primary} · ${span.secondary}` : span.primary;
}

const approvalsOf = (resource: ListResource): ReservationRecordApproval[] =>
  (resource.pivot.approvals ?? []) as ReservationRecordApproval[];

const terminalNoteOf = (resource: ListResource): string | null => {
  if (resource.pivot.state !== 'rejected' && resource.pivot.state !== 'cancelled') {
    return null;
  }

  const match = approvalsOf(resource).find(
    approval => approval.decision === resource.pivot.state && !approval.reverted_at && approval.notes,
  );

  return match?.notes ?? null;
};

const decisionLabel = (value: string) => $t(`reservations.decision.${value}`);

const openHistory = reactive<Record<string, boolean>>({});
const isHistoryOpen = (pivotId: number | string) => Boolean(openHistory[String(pivotId)]);
const toggleHistory = (pivotId: number | string) => {
  const key = String(pivotId);
  openHistory[key] = !openHistory[key];
};

/** One row = the target reduced to that item, so the shared row actions and dialog act on it alone. */
const rowTarget = (resource: ListResource): DashboardReservation => {
  const flagged = props.target.resources.find(item => String(item.pivot.id) === String(resource.pivot.id));

  return { ...props.target, resources: flagged ? [flagged] : [] };
};

const decision = ref<ReservationDecision>('approved');
const decisionOpen = ref(false);
const decisionTargets = ref<DashboardReservation[]>([]);

const onDecide = (next: ReservationDecision, reservation: DashboardReservation) => {
  decision.value = next;
  decisionTargets.value = [reservation];
  decisionOpen.value = true;
};

const removeOpen = ref(false);
const removing = ref<ListResource | null>(null);

const askRemove = (resource: ListResource) => {
  removing.value = resource;
  removeOpen.value = true;
};

const remove = () => {
  if (!removing.value) {
    return;
  }

  router.delete(route('reservationResources.destroy', { reservationResource: removing.value.pivot.id }), {
    preserveScroll: true,
    onSuccess: () => emit('changed'),
  });
};

function resourceActions(resource: ListResource): AdminRecordAction[] {
  const itemTarget = rowTarget(resource);
  const hasWorkflowPrimary = Boolean(getPrimaryAction(itemTarget)) || getLendablePivotIds(itemTarget).length > 0;

  return [
    ...reservationRowActions(itemTarget, false, { includeOpen: false, includeResolve: true }),
    ...(props.canEdit && isEditable(resource)
      ? [{ key: 'edit', label: $t('Redaguoti'), icon: Pencil, role: 'edit' as const, menuOnly: hasWorkflowPrimary }]
      : []),
    ...(props.canEdit && isRemovable(resource)
      ? [{ key: 'remove', label: $t('Pašalinti'), icon: Trash2, destructive: true, menuOnly: true }]
      : []),
  ];
}

function selectResourceAction(resource: ListResource, key: string): void {
  if (key === 'edit') emit('edit', resource);
  else if (key === 'remove') askRemove(resource);
  else onDecide(key as ReservationDecision, rowTarget(resource));
}
</script>
