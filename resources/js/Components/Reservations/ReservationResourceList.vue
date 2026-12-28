<template>
  <div data-slot="reservation-resource-list" :class="selecting && 'pb-48 sm:pb-24'">
    <EmptyState
      v-if="resources.length === 0"
      :title="$t('Ištekliai dar nepridėti')"
      :description="$t('Pridėk išteklių, kuriuos šiai rezervacijai reikia paimti.')"
      :icon="ResourceIcon"
      :action-icon="ResourceIcon"
      :action-label="canEdit ? entityText('add', 'resource') : undefined"
      @action="emit('add-resource')"
    />

    <div v-else class="space-y-4">
      <section
        v-for="group in groupedResources"
        :key="group.key"
        :class="PANEL_CLASS"
        data-slot="reservation-unit-group"
        :data-unit-approvable="group.hasApprovable || undefined"
      >
        <header
          class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-border px-4 py-2.5"
        >
          <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-xs u-caps text-foreground">
                {{ group.shortname }}
              </h3>
              <span
                v-if="groupedResources.length > 1"
                class="text-xs text-muted-foreground tabular-nums"
              >
                {{
                  $tChoice('reservations.cart.items', group.items.length, {
                    count: String(group.items.length),
                  })
                }}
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
                <li v-for="manager in group.managers" :key="manager.id" class="inline-flex">
                  <UserPopover :user="manager" size="xxs" pressable />
                </li>
              </ul>
            </div>
          </div>
          <Button
            v-if="!selecting && eligibleIds(group.items).length >= 2"
            variant="outline"
            size="sm"
            voice="sentence"
            class="u-touch"
            data-testid="select-reservation-items"
            @click="selecting = true"
          >
            {{ $t('Pažymėti') }}
          </Button>
        </header>

        <div class="space-y-3 p-3">
          <ReservationStepGroup
            v-for="step in group.steps"
            :key="step.key"
            :group="step"
            :mine="isMine"
            :action="selecting ? null : step.action"
            @decide="(decision) => onDecide(decision, step.target)"
          >
            <template v-if="selecting && eligibleIds(step.resources).length" #selection>
              <Button
                variant="ghost"
                size="sm"
                voice="sentence"
                class="u-touch"
                @click="toggle(eligibleIds(step.resources))"
              >
                {{
                  $t(
                    eligibleIds(step.resources).every((id) => selected.has(id))
                      ? 'activity_requests.deselect_all'
                      : 'activity_requests.select_all',
                  )
                }}
              </Button>
            </template>
            <CollectionRowList
              :items="step.resources"
              :item-key="(resource) => resource.pivot.id"
              frame="panel"
            >
              <template #default="{ item: resource }">
                <ReservationResourceRow
                  :resource
                  :actions="selecting ? [] : resourceActions(resource, step.isRepeated)"
                  :selecting
                  :selected="selected.has(String(resource.pivot.id))"
                  :selectable="eligible.has(String(resource.pivot.id))"
                  :custom-period="
                    hasCustomPeriod(resource)
                      ? formatCustomPeriod(resource.pivot.start_time!, resource.pivot.end_time!)
                      : null
                  "
                  :overbooked="isOverbooked(resource)"
                  :class="changedIds?.has(String(resource.pivot.id)) && LIVE_WASH_CLASS"
                  @toggle="toggle([String(resource.pivot.id)])"
                  @select="(key) => selectResourceAction(resource, key)"
                  @open-photo="
                    (event) =>
                      lightbox?.open(
                        photos.findIndex((photo) => photo.id === resource.pivot.id),
                        event,
                      )
                  "
                />
              </template>
            </CollectionRowList>
          </ReservationStepGroup>
        </div>
      </section>
    </div>

    <CollectionSelectionBar
      v-if="selecting"
      :count="selectionTarget.resources.length"
      :count-label="$t('Pažymėta')"
      @clear="clear"
    >
      <Button
        v-for="choice in choices"
        :key="choice.decision"
        variant="outline"
        size="sm"
        voice="sentence"
        class="u-touch"
        :data-decision="choice.decision"
        @click="onDecide(choice.decision, selectionTarget, true)"
      >
        {{ $t(choice.label) }}
      </Button>
    </CollectionSelectionBar>

    <PhotoLightbox ref="lightbox" :images="photos" />

    <ReservationDecisionDialog
      v-model:open="decisionOpen"
      :decision
      :targets="decisionTargets"
      @done="decisionDone"
    />

    <ConfirmDialog
      v-model:open="removeOpen"
      :title="`${entityText('remove', 'resource')}?`"
      :description="$t('Išteklius bus pašalintas iš šios rezervacijos.')"
      :confirm-label="$t('common.remove')"
      destructive
      @confirm="remove"
    />
  </div>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, useTemplateRef, watch } from 'vue';

import UserPopover from '@/Components/Avatars/UserPopover.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import CollectionSelectionBar from '@/Components/Collection/CollectionSelectionBar.vue';
import { ResourceIcon } from '@/Components/icons';
import { ConfirmDialog, EmptyState, LIVE_WASH_CLASS } from '@/Components/Patterns';
import { PANEL_CLASS } from '@/Components/Patterns/panel';
import PhotoLightbox from '@/Components/Shared/PhotoLightbox.vue';
import { Button } from '@/Components/ui/button';
import { useLiveRowMotion } from '@/Composables/useLiveRowMotion';
import type { AdminRecordAction } from '@/Types/AdminRecordAction';
import { formatEventDateSpan, parseDate } from '@/Utils/dateTime';
import { entityText } from '@/Utils/entityText';
import {
  getLendablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  groupByStep,
  type DashboardReservation,
  type ReservationStepGroup as StepGroup,
} from '@/Utils/ReservationStatus';

import ReservationDecisionDialog from './ReservationDecisionDialog.vue';
import ReservationResourceRow from './ReservationResourceRow.vue';
import { reservationRowActions } from './reservationRowActions';
import ReservationStepGroup from './ReservationStepGroup.vue';
import type { ResourceManagerContact } from './ResourceManagers.vue';
import type {
  ReservationDecision,
  ReservationRecordApproval,
  ReservationRecordResource,
} from './types';
import { useReservationResourceSelection } from './useReservationResourceSelection';

/** Accepts the full record resource shape as well as minimal fixtures in component tests. */
type ListResource = DashboardReservation['resources'][number] & {
  image_url?: string | null;
  photo_url?: string | null;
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
  tenantFilter?: string;
  /** Parent reservation window; an item repeats its period only when it differs from this. */
  reservationStartTime?: string | null;
  reservationEndTime?: string | null;
  /** `reservations.update` on this record: changing or removing an item. */
  canEdit?: boolean;
  /** Items the page already offers an action for, in its header or alert, so no group repeats it. */
  coveredPivotIds?: string[][];
  /** Items a colleague just changed. */
  changedIds?: ReadonlySet<string>;
}>();

const emit = defineEmits<{
  'add-resource': [];
  edit: [resource: ListResource];
  /** A decision or removal went through; the page refreshes its props. */
  changed: [];
}>();

useLiveRowMotion(() => props.changedIds);

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

const viewerManagesAny = computed(() =>
  props.target.resources.some((resource) => resource.pivot.approvable),
);

/** Whoever may edit but manages none of the items is on the reservation, so the page speaks to them. */
const isMine = computed(() => Boolean(props.canEdit) && !viewerManagesAny.value);

interface UnitStep extends StepGroup<ListResource> {
  target: DashboardReservation;
  action: { label: string; decision: ReservationDecision } | null;
  /** The page's own button already does exactly what this step's only item would offer. */
  isRepeated: boolean;
}

/** Every item carries its own button; several at one step also share one. */
function unitStep(step: StepGroup<ListResource>): UnitStep {
  const pivotIds = new Set(step.resources.map((item) => String(item.pivot.id)));
  const target = {
    ...props.target,
    resources: props.target.resources.filter((item) => pivotIds.has(String(item.pivot.id))),
  };
  const primary = getPrimaryAction(target);
  const actionIds = primary?.pivotIds ?? getLendablePivotIds(target);
  const isCovered =
    actionIds.length > 0 &&
    (props.coveredPivotIds ?? []).some((covered) => actionIds.every((id) => covered.includes(id)));
  const verb = $t(primary ? getPrimaryActionLabelKey(primary) : 'reservations.actions.mark_lent');

  return {
    ...step,
    target,
    isRepeated: isCovered && actionIds.length === 1,
    action:
      actionIds.length > 1
        ? { label: `${verb} (${actionIds.length})`, decision: primary?.decision ?? 'lent' }
        : null,
  };
}

interface UnitGroup {
  key: string;
  shortname: string;
  items: ListResource[];
  managers: ResourceManagerContact[];
  hasApprovable: boolean;
  steps: UnitStep[];
}

/**
 * Group by unit so unit managers appear once per unit instead of repeating on every item,
 * with the current administrator's own units placed first.
 */
const groupedResources = computed<UnitGroup[]>(() => {
  const byKey = new Map<
    string,
    { shortname: string; items: ListResource[]; managers: Map<string, ResourceManagerContact> }
  >();

  for (const resource of props.resources as ListResource[]) {
    const key = resource.tenant ? String(resource.tenant.id) : 'none';
    const existing = byKey.get(key) ?? {
      shortname: resource.tenant?.shortname
        ? $t(resource.tenant.shortname)
        : $t('reservations.record.no_unit'),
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
    const pivotIds = new Set(group.items.map((item) => String(item.pivot.id)));
    const period = {
      start_time: props.reservationStartTime ?? props.target.start_time,
      end_time: props.reservationEndTime ?? props.target.end_time,
    };

    return {
      key,
      shortname: group.shortname,
      items: group.items,
      managers: [...group.managers.values()],
      hasApprovable: props.target.resources.some(
        (item) => pivotIds.has(String(item.pivot.id)) && item.pivot.approvable,
      ),
      steps: groupByStep(group.items, period).map(unitStep),
    };
  });

  // Sort the administrator's own units first without scrambling relative order within each bucket.
  return groups.sort((a, b) => Number(b.hasApprovable) - Number(a.hasApprovable));
});

const lightbox = useTemplateRef<InstanceType<typeof PhotoLightbox>>('lightbox');

/** Every photo in the order the rows stand, so the arrows walk through the reservation. */
const photos = computed(() =>
  groupedResources.value
    .flatMap((group) => group.steps.flatMap((step) => step.resources))
    .flatMap(({ pivot, name, image_url, photo_url }) => {
      const src = photo_url ?? image_url;

      return src ? [{ id: pivot.id, src, title: name, alt: name }] : [];
    }),
);

const isEditable = (resource: ListResource) => resource.pivot.state === 'created';

const isRemovable = (resource: ListResource) =>
  ['created', 'reserved'].includes(resource.pivot.state);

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

  if (
    itemStart === undefined ||
    itemEnd === undefined ||
    parentStart === undefined ||
    parentEnd === undefined
  ) {
    return true;
  }

  return Math.abs(itemStart - parentStart) > MINUTE_MS || Math.abs(itemEnd - parentEnd) > MINUTE_MS;
}

function formatCustomPeriod(start: string, end: string): string {
  const span = formatEventDateSpan(start, end, { locale: locale.value });

  return span.secondary ? `${span.primary} · ${span.secondary}` : span.primary;
}

/** One row = the target reduced to that item, so the shared row actions and dialog act on it alone. */
const rowTarget = (resource: ListResource): DashboardReservation => {
  const flagged = props.target.resources.find(
    (item) => String(item.pivot.id) === String(resource.pivot.id),
  );

  return { ...props.target, resources: flagged ? [flagged] : [] };
};

const visiblePivotIds = computed(
  () => new Set(props.resources.map((resource) => String(resource.pivot.id))),
);
const {
  active: selecting,
  selected,
  eligible,
  target: selectionTarget,
  choices,
  toggle,
  clear,
} = useReservationResourceSelection(
  () => ({
    ...props.target,
    resources: props.target.resources.filter((item) =>
      visiblePivotIds.value.has(String(item.pivot.id)),
    ),
  }),
  () => props.tenantFilter,
);

const eligibleIds = (resources: ListResource[]) =>
  resources.map(({ pivot }) => String(pivot.id)).filter((id) => eligible.value.has(id));

const decision = ref<ReservationDecision>('approved');
const decisionOpen = ref(false);
const decisionTargets = ref<DashboardReservation[]>([]);

const selectionDecision = ref(false);
watch(selected, () => {
  if (selectionDecision.value) decisionOpen.value = false;
});

function decisionDone(): void {
  clear();
  emit('changed');
}

const onDecide = (
  next: ReservationDecision,
  reservation: DashboardReservation,
  fromSelection = false,
) => {
  selectionDecision.value = fromSelection;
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

  router.delete(
    route('reservationResources.destroy', { reservationResource: removing.value.pivot.id }),
    {
      preserveScroll: true,
      onSuccess: () => emit('changed'),
    },
  );
};

/** `folded` keeps the step's action in the menu, where the page already offers exactly that. */
function resourceActions(resource: ListResource, folded: boolean): AdminRecordAction[] {
  const itemTarget = rowTarget(resource);
  const hasWorkflowPrimary =
    Boolean(getPrimaryAction(itemTarget)) || getLendablePivotIds(itemTarget).length > 0;

  return [
    ...reservationRowActions(itemTarget, false, { includeOpen: false, includeResolve: true }).map(
      (action) => (folded ? { ...action, primary: false, menuOnly: true } : action),
    ),
    ...(props.canEdit && isEditable(resource)
      ? [
          {
            key: 'edit',
            label: $t('common.edit'),
            role: 'edit' as const,
            menuOnly: hasWorkflowPrimary && !folded,
          },
        ]
      : []),
    ...(props.canEdit && isRemovable(resource)
      ? [
          {
            key: 'remove',
            label: $t('common.remove'),
            icon: Trash2,
            destructive: true,
            menuOnly: true,
          },
        ]
      : []),
  ];
}

function selectResourceAction(resource: ListResource, key: string): void {
  if (key === 'edit') emit('edit', resource);
  else if (key === 'remove') askRemove(resource);
  else onDecide(key as ReservationDecision, rowTarget(resource));
}
</script>
