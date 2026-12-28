<template>
  <div>
    <RecordPage
      :history-subject="{ type: 'reservation', id: reservation.id }"
      :title="reservation.name"
      :entity-type="ModelEnum.RESERVATION"
      :sections
      :primary-action
      :overflow-actions
      @action="handleRecordAction"
    >
      <template #eyebrow-action>
        <LiveUpdateMark :change :waiting />
      </template>

      <template #subtitle>
        <span class="inline-flex items-center gap-1.5">
          <Calendar class="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
          {{ periodSummary }}
        </span>
        <span class="text-xs text-muted-foreground">
          ·
          {{
            $t('reservations.record.submitted_on', { date: formatNearDate(reservation.created_at) })
          }}
        </span>
      </template>

      <template v-if="isUnresolved || hasOverbooked" #alert>
        <div class="space-y-3">
          <RecordAlert
            v-if="isUnresolved"
            tone="danger"
            :icon="TriangleAlert"
            :title="overdueAlertTitle"
            data-testid="reservation-overdue-alert"
          >
            {{
              overdueAction
                ? $t('reservations.record.overdue_hint_admin')
                : $t('reservations.record.overdue_hint_requester')
            }}
            <template v-if="overdueAction" #actions>
              <Button
                variant="outline"
                size="sm"
                voice="sentence"
                data-testid="overdue-resolve-action"
                @click="openDecision(overdueAction.decision, overdueTarget)"
              >
                <CheckCheck class="size-4" aria-hidden="true" />
                {{ $t(getPrimaryActionLabelKey(overdueAction)) }}
              </Button>
            </template>
          </RecordAlert>

          <RecordAlert
            v-if="hasOverbooked"
            :icon="AlertCircle"
            :title="$t('reservations.record.overbooked_title')"
            data-testid="reservation-overbooked-alert"
          >
            {{ $t('reservations.record.overbooked_hint') }}
          </RecordAlert>
        </div>
      </template>

      <template #content>
        <div class="space-y-8">
          <section
            v-if="reservation.description?.trim()"
            :aria-label="$t('reservations.record.purpose')"
            data-slot="reservation-description"
          >
            <p
              class="max-w-prose text-base leading-relaxed whitespace-pre-wrap text-foreground"
              v-text="reservation.description.trim()"
            />
          </section>

          <section class="space-y-4" aria-labelledby="reservation-items-heading">
            <h2 id="reservation-items-heading" class="sr-only">
              {{ capitalize($tChoice('entities.resource.model', 2)) }}
            </h2>
            <ReservationProgress :states="reservationStates" />
            <div
              v-if="resourceTenants.length > 1"
              class="flex flex-wrap items-center gap-1.5"
              role="group"
              :aria-label="$t('reservations.dashboard.filters.tenant')"
              data-testid="tenant-filter"
            >
              <button
                v-for="option in tenantFilterOptions"
                :key="option.value"
                type="button"
                :class="
                  controlVariants({
                    size: 'sm',
                    active: tenantFilter === option.value,
                    voice: 'sentence',
                  })
                "
                :aria-pressed="tenantFilter === option.value"
                :data-tenant-filter="option.value"
                @click="tenantFilter = option.value"
              >
                {{ option.label }}
              </button>
            </div>
            <div
              v-if="hasNoResourcesForTenant"
              class="flex flex-col items-center gap-3 u-panel py-8"
              data-testid="filtered-out"
            >
              <p class="text-sm text-muted-foreground">
                {{ $t('reservations.show.no_resources_for_tenant') }}
              </p>
              <Button variant="outline" size="sm" voice="sentence" @click="tenantFilter = 'all'">
                {{ $t('common.clear_filters') }}
              </Button>
            </div>
            <ReservationResourceList
              v-else
              :resources="visibleResources"
              :tenant-filter
              :target="decisionTarget"
              :reservation-start-time="reservation.start_time"
              :reservation-end-time="reservation.end_time"
              :can-edit="can.update"
              :covered-pivot-ids
              :changed-ids
              @add-resource="handleAddResource"
              @edit="editReservationResource"
            />
          </section>
        </div>
      </template>

      <template #activity>
        <RecordActivity
          v-if="showComments"
          commentable-type="reservation"
          :commentable-id="reservation.id"
          :mentionables-key="reservation.users.map((user) => user.id).join(',')"
          @cancel-empty="hideComments"
        />
        <FillActionButton v-else :label="entityText('add', 'comment')" @click="revealComments" />
      </template>

      <template #aside>
        <ReservationDetailsSidebar
          :start-time="reservation.start_time"
          :end-time="reservation.end_time"
          :users="reservation.users"
          :is-unresolved
          :can-add-users
          @add-user="handleAddUser"
        />
      </template>
    </RecordPage>

    <Sheet
      :open="showReservationResourceCreateModal"
      @update:open="showReservationResourceCreateModal = $event"
    >
      <SheetContent
        :side
        :class="['flex flex-col p-0', sizeClasses]"
        data-slot="reservation-resource-sheet"
      >
        <SheetHeader class="border-b border-border px-6 py-4">
          <SheetTitle class="text-xl font-semibold tracking-tight text-foreground">
            {{
              RESERVATION_CARD_MODAL_TITLES.create_reservation_resource[$page.props.app.locale][
                reservationResourceFormRouteName
              ]
            }}
          </SheetTitle>
        </SheetHeader>
        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
          <ReservationResourceForm
            :reservation-resource-form
            :all-resources
            :reservation-resource-form-route-name
            :currently-used-capacity
            @success="showReservationResourceCreateModal = false"
          />
        </div>
      </SheetContent>
    </Sheet>

    <SheetForm
      v-model:open="showReservationAddUserModal"
      :title="$t('reservations.record.add_participant_title')"
      :description="$t('reservations.record.add_participant_description')"
      :save-label="$t('common.add')"
      :processing="reservationUserForm.processing"
      :disabled="selectedUsersList.length === 0"
      :dirty="selectedUsersList.length > 0"
      @submit="handleSubmitUserForm"
    >
      <FormFieldWrapper id="reservation-add-users" :label="$t('reservations.show.participants')">
        <PeopleSearchField v-model="selectedUsersList" input-id="reservation-add-users" />
      </FormFieldWrapper>
    </SheetForm>

    <ReservationDecisionDialog
      v-model:open="decideAllOpen"
      :decision="decisionKind"
      :targets="[decisionScope]"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      v-bind="deleteDialog(reservation.name, { irreversible: true })"
      @confirm="deleteReservation"
    />
  </div>
</template>

<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
  AlertCircle,
  Ban,
  Calendar,
  CheckCheck,
  Link2,
  PackageCheck,
  Plus,
  Trash2,
  TriangleAlert,
  UserPlus,
  X,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch, capitalize } from 'vue';
import { toast } from 'vue-sonner';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import FormFieldWrapper from '@/Components/AdminForms/FormFieldWrapper.vue';
import ReservationResourceForm from '@/Components/AdminForms/ReservationResourceForm.vue';
import LiveUpdateMark from '@/Components/Layouts/LiveUpdateMark.vue';
import RecordPage, { type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, RecordAlert, SheetForm } from '@/Components/Patterns';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import PeopleSearchField from '@/Components/Pickers/PeopleSearchField.vue';
import type { MemberHit } from '@/Components/Pickers/UserSearchField.vue';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationDetailsSidebar from '@/Components/Reservations/ReservationDetailsSidebar.vue';
import ReservationProgress from '@/Components/Reservations/ReservationProgress.vue';
import ReservationResourceList from '@/Components/Reservations/ReservationResourceList.vue';
import type {
  ReservationDecision,
  ReservationRecordPayload,
  ReservationTableRow,
} from '@/Components/Reservations/types';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { useLiveChanges } from '@/Composables/useLiveChanges';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { useSheetSide } from '@/Composables/useSheetSide';
import { RESERVATION_CARD_MODAL_TITLES } from '@/Constants/I18n/CardModalTitles';
import type { AdminRecordAction as ActionDescriptor } from '@/Types/AdminRecordAction';
import { ModelEnum } from '@/Types/enums';
import { formatEventDateSpan, parseDate } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';
import {
  getCancellablePivotIds,
  getLendablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  getRejectablePivotIds,
  isPivotUnresolved,
  reservationDaysUnresolved,
  summarizeStates,
  type ReservationResourceState,
} from '@/Utils/ReservationStatus';

const { formatNearDate } = useDateFormatter();

const props = defineProps<{
  commentsCount?: number;
  reservation: ReservationRecordPayload;
  /** The same reservation with the server's approve / backtrack / cancel flags per item. */
  decisionTarget: ReservationTableRow;
  can: { update: boolean; delete: boolean; addUsers?: boolean };
  allResources?: App.Entities.Resource[];
}>();
const { showComments, revealComments, hideComments } = useRevealedComments(
  () => props.commentsCount ?? 0,
);

const { change, changedIds, waiting } = useLiveChanges(
  () => `records.reservation.${props.reservation.id}`,
  () =>
    props.reservation.resources.map((resource) => ({ ...resource, id: String(resource.pivot.id) })),
);

const { side, sizeClasses } = useSheetSide();
const { copy: copyUrl } = useClipboard({ legacy: true });

const canAddUsers = computed(() => props.can.addUsers ?? props.can.update);

// Single stacked body beside `#aside`: no artificial tabs, no duplicate heading.
const sections = computed<RecordPageSection[]>(() => [
  {
    value: 'content',
    label: capitalize($tChoice('entities.resource.model', 2)),
    hideHeading: true,
  },
]);

// --- Status, timing & alerts -------------------------------------------------------------------

const reservationStates = computed(() =>
  summarizeStates(
    (props.reservation.resources ?? [])
      .map((resource) => resource.pivot?.state)
      .filter((state): state is ReservationResourceState => state != null),
  ),
);

const isUnresolved = computed(() =>
  (props.reservation.resources ?? []).some(
    (resource) => resource.pivot != null && isPivotUnresolved(resource.pivot),
  ),
);

const unresolvedItemCount = computed(
  () =>
    (props.reservation.resources ?? []).filter(
      (resource) => resource.pivot != null && isPivotUnresolved(resource.pivot),
    ).length,
);

const daysLate = computed(() => reservationDaysUnresolved(props.decisionTarget));

const overdueAlertTitle = computed(() => {
  const latePart =
    daysLate.value > 0
      ? $tChoice('reservations.unresolved_days', daysLate.value, { count: String(daysLate.value) })
      : $t('reservations.record.overdue_today');

  return $tChoice('reservations.record.overdue_title', unresolvedItemCount.value, {
    count: String(unresolvedItemCount.value),
    late: latePart,
  });
});

const hasOverbooked = computed(() =>
  (props.reservation.resources ?? []).some(
    (resource) =>
      ['created', 'reserved'].includes(resource.pivot.state) &&
      (resource.lowestCapacityAtDateTimeRange ?? 0) < 0,
  ),
);

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

const periodSummary = computed(
  () =>
    formatEventDateSpan(props.reservation.start_time, props.reservation.end_time, {
      locale: locale.value,
    }).primary,
);

// --- Unit filter -------------------------------------------------------------------------------

const tenantFilter = ref<string>('all');

const resourceTenants = computed(() => {
  const tenants = new Map<string, { id: string; shortname: string; count: number }>();

  props.reservation.resources?.forEach((resource) => {
    if (resource.tenant) {
      const id = String(resource.tenant.id);
      const current = tenants.get(id) ?? {
        id,
        shortname: resource.tenant.shortname ?? '',
        count: 0,
      };
      current.count += 1;
      tenants.set(id, current);
    }
  });

  return [...tenants.values()];
});

const tenantFilterOptions = computed(() => [
  { value: 'all', label: `${entityText('all', 'tenant')} · ${props.reservation.resources.length}` },
  ...resourceTenants.value.map((tenant) => ({
    value: tenant.id,
    label: `${$t(tenant.shortname)} · ${tenant.count}`,
  })),
]);

const visibleResources = computed(() =>
  (props.reservation.resources ?? []).filter(
    (resource) =>
      tenantFilter.value === 'all' || String(resource.tenant?.id) === tenantFilter.value,
  ),
);

const hasNoResourcesForTenant = computed(
  () => Boolean(props.reservation.resources?.length) && visibleResources.value.length === 0,
);

// --- Actions -----------------------------------------------------------------------------------

const decideAllOpen = ref(false);
const decisionKind = ref<ReservationDecision>('approved');
const decisionScope = ref<ReservationTableRow>(props.decisionTarget);

// Items past their time, late returns included, are closed from the overdue alert, not from the record's one brand button.
const primaryDecision = computed(() => {
  const primary = getPrimaryAction({
    ...props.decisionTarget,
    resources: props.decisionTarget.resources.filter(
      (resource) => !isPivotUnresolved(resource.pivot),
    ),
  });

  return primary?.kind === 'close' ? null : primary;
});
const rejectablePivotIds = computed(() => getRejectablePivotIds(props.decisionTarget));
const lendablePivotIds = computed(() => getLendablePivotIds(props.decisionTarget));
const cancellablePivotIds = computed(() => getCancellablePivotIds(props.decisionTarget));

// The overdue alert acts on the overdue items alone, never on the rest of the reservation.
const overdueTarget = computed<ReservationTableRow>(() => ({
  ...props.decisionTarget,
  resources: props.decisionTarget.resources.filter((resource) => isPivotUnresolved(resource.pivot)),
}));
const overdueAction = computed(() => getPrimaryAction(overdueTarget.value));

const showDecisionAsPrimary = computed(() => {
  const count = primaryDecision.value?.pivotIds.length ?? 0;

  return count > 1 || (count === 1 && !props.can.update);
});

/** A manager's step comes first; otherwise several collected items are marked together. */
const showLendAsPrimary = computed(
  () =>
    !showDecisionAsPrimary.value &&
    (lendablePivotIds.value.length > 1 ||
      (lendablePivotIds.value.length === 1 && !props.can.update)),
);

const primaryAction = computed<ActionDescriptor | undefined>(() => {
  if (showDecisionAsPrimary.value && primaryDecision.value) {
    const verb = $t(getPrimaryActionLabelKey(primaryDecision.value));
    const count = primaryDecision.value.pivotIds.length;

    return {
      key: 'decide-all',
      label: count > 1 ? `${verb} (${count})` : verb,
      icon: CheckCheck,
    };
  }

  if (showLendAsPrimary.value) {
    const count = lendablePivotIds.value.length;
    const verb = $t('reservations.actions.mark_lent');

    return { key: 'lend-all', label: count > 1 ? `${verb} (${count})` : verb, icon: PackageCheck };
  }

  return props.can.update
    ? { key: 'add-resource', label: entityText('add', 'resource'), icon: Plus }
    : undefined;
});

/** What the header and the overdue alert act on, so the list does not offer the same again. */
const coveredPivotIds = computed(() => [
  ...(showDecisionAsPrimary.value && primaryDecision.value ? [primaryDecision.value.pivotIds] : []),
  ...(showLendAsPrimary.value ? [lendablePivotIds.value] : []),
  ...(isUnresolved.value && overdueAction.value ? [overdueAction.value.pivotIds] : []),
]);

const overflowActions = computed<ActionDescriptor[]>(() => {
  const actions: ActionDescriptor[] = [];

  if (props.can.update && (showDecisionAsPrimary.value || showLendAsPrimary.value)) {
    actions.push({
      key: 'add-resource',
      group: 'work',
      label: entityText('add', 'resource'),
      icon: Plus,
    });
  }

  if (canAddUsers.value) {
    actions.push({
      key: 'add-user',
      group: 'work',
      label: $t('reservations.record.add_participant'),
      icon: UserPlus,
    });
  }

  if (rejectablePivotIds.value.length > 1) {
    actions.push({
      key: 'reject-all',
      group: 'change',
      label: $t('reservations.actions.reject'),
      icon: X,
      destructive: true,
    });
  }

  if (cancellablePivotIds.value.length > 0) {
    actions.push({
      key: 'cancel-all',
      group: 'change',
      label: $t('reservations.actions.cancel_reservation'),
      icon: Ban,
      destructive: true,
    });
  }

  actions.push({ key: 'copy-link', group: 'view', label: $t('common.copy_link'), icon: Link2 });

  if (props.can.delete) {
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: entityText('delete', 'reservation'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

function openDecision(
  next: ReservationDecision,
  scope: ReservationTableRow = props.decisionTarget,
): void {
  decisionKind.value = next;
  decisionScope.value = scope;
  decideAllOpen.value = true;
}

const handleRecordAction = async (key: string) => {
  switch (key) {
    case 'decide-all':
      openDecision('approved');
      break;
    case 'lend-all':
      openDecision('lent');
      break;
    case 'reject-all':
      openDecision('rejected');
      break;
    case 'cancel-all':
      openDecision('cancelled');
      break;
    case 'add-resource':
      handleAddResource();
      break;
    case 'add-user':
      handleAddUser();
      break;
    case 'copy-link':
      await copyUrl(window.location.href);
      toast.success($t('common.link_copied'));
      break;
    case 'delete':
      deleteOpen.value = true;
      break;
  }
};

const deleteOpen = ref(false);
const deleteReservation = () => router.delete(route('reservations.destroy', props.reservation.id));

// --- Resource and participant sheets -----------------------------------------------------------

const showReservationResourceCreateModal = ref(false);
const showReservationAddUserModal = ref(false);

const reservationResourceForm = useForm({
  id: undefined as string | undefined,
  resource_id: null as string | null,
  reservation_id: props.reservation.id,
  quantity: 1,
  start_time: parseDate(props.reservation.start_time)?.getTime() ?? Date.now(),
  end_time: parseDate(props.reservation.end_time)?.getTime() ?? Date.now(),
});

const reservationResourceFormRouteName = ref('reservationResources.store');
const currentlyUsedCapacity = ref(0);

const reservationUserForm = useForm({
  users: null as string[] | null,
});

const selectedUsersList = ref<MemberHit[]>([]);

watch(
  selectedUsersList,
  (users) => {
    reservationUserForm.users = users.map((user) => user.id);
  },
  { deep: true },
);

const handleAddResource = () => {
  reservationResourceFormRouteName.value = 'reservationResources.store';
  currentlyUsedCapacity.value = 0;
  reservationResourceForm.reset();
  showReservationResourceCreateModal.value = true;
};

const handleAddUser = () => {
  selectedUsersList.value = [];
  showReservationAddUserModal.value = true;
};

const handleSubmitUserForm = () => {
  reservationUserForm.put(route('reservations.add-users', { reservation: props.reservation.id }), {
    preserveScroll: true,
    onSuccess: () => {
      reservationUserForm.reset();
      selectedUsersList.value = [];
      showReservationAddUserModal.value = false;
    },
  });
};

const editReservationResource = ({
  id,
  pivot,
}: {
  id: string;
  pivot: {
    id: number | string;
    resource_id?: string;
    quantity: number;
    start_time: string | null;
    end_time: string | null;
  };
}) => {
  reservationResourceForm.reset();
  reservationResourceForm.id = String(pivot.id);
  reservationResourceForm.resource_id = String(pivot.resource_id ?? id);
  reservationResourceForm.quantity = Number(pivot.quantity);
  reservationResourceForm.start_time =
    parseDate(pivot.start_time ?? props.reservation.start_time)?.getTime() ?? Date.now();
  reservationResourceForm.end_time =
    parseDate(pivot.end_time ?? props.reservation.end_time)?.getTime() ?? Date.now();

  reservationResourceFormRouteName.value = 'reservationResources.update';
  currentlyUsedCapacity.value = Number(pivot.quantity);

  showReservationResourceCreateModal.value = true;
};
</script>
