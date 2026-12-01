<template>
  <div>
    <RecordPage
      :history-subject="{ type: 'reservation', id: reservation.id }"
      :title="reservation.name"
      :entity-type="ModelEnum.RESERVATION"
      :sections
      :primary-action
      :overflow-actions
      actions-beside-title
      @action="handleRecordAction"
    >
      <template #lead>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
          <ReservationStateSummary :states="reservationStates" />
          <span class="inline-flex items-center gap-1.5 text-sm text-foreground">
            <Calendar class="size-3.5 shrink-0 text-muted-foreground" aria-hidden="true" />
            {{ periodSummary }}
          </span>
          <span class="text-xs text-muted-foreground">
            · {{ $t('reservations.record.submitted_on', { date: formatNearDate(reservation.created_at) }) }}
          </span>
        </div>
      </template>

      <template v-if="isUnresolved || hasOverbooked" #alert>
        <div class="space-y-3">
          <div
            v-if="isUnresolved"
            class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-status-danger-border border-l-2 border-l-status-danger bg-status-danger-surface/75 px-4 py-3 text-sm backdrop-blur-sm [.a11y-contrast_&]:bg-status-danger-surface [.a11y-contrast_&]:backdrop-blur-none"
            data-testid="reservation-overdue-alert"
          >
            <div class="flex items-start gap-3">
              <TriangleAlert class="mt-0.5 size-4 shrink-0 text-status-danger" aria-hidden="true" />
              <div>
                <p class="font-semibold text-foreground">
                  {{ overdueAlertTitle }}
                </p>
                <p class="mt-0.5 text-muted-foreground">
                  {{ canResolveOverdue ? $t('reservations.record.overdue_hint_admin') : $t('reservations.record.overdue_hint_requester') }}
                </p>
              </div>
            </div>
            <Button
              v-if="canResolveOverdue"
              variant="outline"
              size="sm"
              voice="sentence"
              class="pointer-coarse:h-11"
              data-testid="overdue-resolve-action"
              @click="openDecision(overdueActionDecision, overdueTarget)"
            >
              <CheckCheck class="size-4" aria-hidden="true" />
              {{ overdueActionLabel }}
            </Button>
          </div>

          <div
            v-if="hasOverbooked"
            class="flex items-start gap-3 rounded-lg border border-status-attention-border border-l-2 border-l-status-attention bg-status-attention-surface/75 px-4 py-3 text-sm backdrop-blur-sm [.a11y-contrast_&]:bg-status-attention-surface [.a11y-contrast_&]:backdrop-blur-none"
            data-testid="reservation-overbooked-alert"
          >
            <AlertCircle class="mt-0.5 size-4 shrink-0 text-status-attention" aria-hidden="true" />
            <div>
              <p class="font-semibold text-foreground">
                {{ $t('reservations.record.overbooked_title') }}
              </p>
              <p class="mt-0.5 text-muted-foreground">
                {{ $t('reservations.record.overbooked_hint') }}
              </p>
            </div>
          </div>
        </div>
      </template>

      <template #content>
        <div class="space-y-8">
          <OverviewSection
            v-if="reservation.description?.trim()"
            variant="home"
            :title="$t('reservations.record.purpose')"
            :icon="FileText"
            data-slot="reservation-description"
          >
            <p class="max-w-prose whitespace-pre-wrap text-sm leading-relaxed text-foreground">
              {{ reservation.description }}
            </p>
          </OverviewSection>

          <OverviewSection
            variant="home"
            content-ruled
            :title="capitalize($tChoice('entities.resource.model', 2))"
            :icon="ResourceIcon"
            :count="reservation.resources.length"
          >
            <template v-if="resourceTenants.length > 1" #actions>
              <div class="flex flex-wrap items-center gap-1.5" role="group" :aria-label="$t('reservations.dashboard.filters.tenant')" data-testid="tenant-filter">
                <button
                  v-for="option in tenantFilterOptions"
                  :key="option.value"
                  type="button"
                  :class="controlVariants({ size: 'sm', active: tenantFilter === option.value, voice: 'sentence' })"
                  :aria-pressed="tenantFilter === option.value"
                  :data-tenant-filter="option.value"
                  @click="tenantFilter = option.value"
                >
                  {{ option.label }}
                </button>
              </div>
            </template>

            <div v-if="hasNoResourcesForTenant" class="flex flex-col items-center gap-3 border border-border py-8" data-testid="filtered-out">
              <p class="text-sm text-muted-foreground">
                {{ $t('reservations.show.no_resources_for_tenant') }}
              </p>
              <Button variant="outline" size="sm" voice="sentence" @click="tenantFilter = 'all'">
                {{ $t('reservations.dashboard.filters.clear') }}
              </Button>
            </div>
            <ReservationResourceList
              v-else
              :resources="visibleResources"
              :target="decisionTarget"
              :reservation-start-time="reservation.start_time"
              :reservation-end-time="reservation.end_time"
              :can-edit="can.update"
              @add-resource="handleAddResource"
              @edit="editReservationResource"
            />
          </OverviewSection>
        </div>
      </template>

      <template #activity>
        <RecordActivity
          commentable-type="reservation"
          :commentable-id="reservation.id"
          :mentionables-key="reservation.users.map(user => user.id).join(',')"
        />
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

    <Sheet :open="showReservationResourceCreateModal" @update:open="showReservationResourceCreateModal = $event">
      <SheetContent
        :side="isMobile ? 'bottom' : 'right'"
        :class="['flex flex-col p-0', isMobile ? 'h-[92dvh] max-h-[92dvh]' : 'w-full sm:max-w-xl']"
        data-slot="reservation-resource-sheet"
      >
        <SheetHeader class="border-b border-border px-6 py-4">
          <SheetTitle class="text-xl font-semibold tracking-tight text-foreground">
            {{ RESERVATION_CARD_MODAL_TITLES.create_reservation_resource[$page.props.app.locale][reservationResourceFormRouteName] }}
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
      :save-label="$t('Pridėti')"
      :processing="reservationUserForm.processing"
      :disabled="selectedUsersList.length === 0"
      :dirty="selectedUsersList.length > 0"
      @submit="handleSubmitUserForm"
    >
      <div class="space-y-2">
        <Label for="reservation-add-users">{{ $t('reservations.show.participants') }}</Label>
        <PeopleSearchField v-model="selectedUsersList" input-id="reservation-add-users" />
      </div>
    </SheetForm>

    <ReservationDecisionDialog
      v-model:open="decideAllOpen"
      :decision="decisionKind"
      :targets="[decisionScope]"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      :title="$t('Ištrinti rezervaciją?')"
      :description="$t('Rezervacija bus perkelta į šiukšlinę.')"
      :confirm-label="$t('Ištrinti')"
      destructive
      @confirm="deleteReservation"
    />
  </div>
</template>

<script setup lang="ts">
import { useClipboard } from '@vueuse/core';
import { trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { computed, ref, watch, capitalize } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import {
  AlertCircle,
  Ban,
  Calendar,
  CheckCheck,
  FileText,
  Link2,
  Plus,
  Trash2,
  TriangleAlert,
  UserPlus,
  X,
} from '@lucide/vue';
import { toast } from 'vue-sonner';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import ReservationResourceForm from '@/Components/AdminForms/ReservationResourceForm.vue';
import { ResourceIcon } from '@/Components/icons';
import RecordPage, { type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, OverviewSection, SheetForm } from '@/Components/Patterns';
import PeopleSearchField from '@/Components/Pickers/PeopleSearchField.vue';
import type { MemberHit } from '@/Components/Pickers/UserSearchField.vue';
import ReservationDecisionDialog from '@/Components/Reservations/ReservationDecisionDialog.vue';
import ReservationDetailsSidebar from '@/Components/Reservations/ReservationDetailsSidebar.vue';
import ReservationResourceList from '@/Components/Reservations/ReservationResourceList.vue';
import ReservationStateSummary from '@/Components/Reservations/ReservationStateSummary.vue';
import type { ReservationDecision, ReservationRecordPayload, ReservationTableRow } from '@/Components/Reservations/types';
import { Button } from '@/Components/ui/button';
import { controlVariants } from '@/Components/ui/control';
import { Label } from '@/Components/ui/label';
import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import { useIsMobile } from '@/Composables/useIsMobile';
import { RESERVATION_CARD_MODAL_TITLES } from '@/Constants/I18n/CardModalTitles';
import type { AdminRecordAction as ActionDescriptor } from '@/Types/AdminRecordAction';
import { ModelEnum } from '@/Types/enums';
import { formatEventDateSpan, formatNearDate, parseDate } from '@/Utils/dateTime';
import {
  getActionablePivotIds,
  getCancellablePivotIds,
  getPrimaryAction,
  getPrimaryActionLabelKey,
  getRejectablePivotIds,
  isPivotUnresolved,
  reservationDaysUnresolved,
  summarizeStates,
  type ReservationResourceState,
} from '@/Utils/ReservationStatus';

const props = defineProps<{
  reservation: ReservationRecordPayload;
  /** The same reservation with the server's approve / backtrack / cancel flags per item. */
  decisionTarget: ReservationTableRow;
  can: { update: boolean; delete: boolean; addUsers?: boolean };
  allResources?: App.Entities.Resource[];
}>();

const isMobile = useIsMobile();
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

const reservationStates = computed(() => summarizeStates(
  (props.reservation.resources ?? [])
    .map(resource => resource.pivot?.state)
    .filter((state): state is ReservationResourceState => state != null),
));

const isUnresolved = computed(() => (props.reservation.resources ?? []).some(
  resource => resource.pivot != null && isPivotUnresolved(resource.pivot),
));

const unresolvedItemCount = computed(() => (props.reservation.resources ?? []).filter(
  resource => resource.pivot != null && isPivotUnresolved(resource.pivot),
).length);

const daysLate = computed(() => reservationDaysUnresolved(props.decisionTarget));

const overdueAlertTitle = computed(() => {
  const latePart = daysLate.value > 0
    ? $tChoice('reservations.unresolved_days', daysLate.value, { count: String(daysLate.value) })
    : $t('reservations.record.overdue_today');

  return $tChoice('reservations.record.overdue_title', unresolvedItemCount.value, {
    count: String(unresolvedItemCount.value),
    late: latePart,
  });
});

const hasOverbooked = computed(() => (props.reservation.resources ?? []).some(
  resource => ['created', 'reserved'].includes(resource.pivot.state) && (resource.lowestCapacityAtDateTimeRange ?? 0) < 0,
));

const page = usePage();
const locale = computed(() => (page.props as { app?: { locale?: string } }).app?.locale ?? 'lt');

const periodSummary = computed(() =>
  formatEventDateSpan(props.reservation.start_time, props.reservation.end_time, { locale: locale.value }).primary,
);

// --- Unit filter -------------------------------------------------------------------------------

const tenantFilter = ref<string>('all');

const resourceTenants = computed(() => {
  const tenants = new Map<string, { id: string; shortname: string; count: number }>();

  props.reservation.resources?.forEach((resource) => {
    if (resource.tenant) {
      const id = String(resource.tenant.id);
      const current = tenants.get(id) ?? { id, shortname: resource.tenant.shortname ?? '', count: 0 };
      current.count += 1;
      tenants.set(id, current);
    }
  });

  return [...tenants.values()];
});

const tenantFilterOptions = computed(() => [
  { value: 'all', label: `${$t('reservations.dashboard.filters.tenant_all')} · ${props.reservation.resources.length}` },
  ...resourceTenants.value.map(tenant => ({
    value: tenant.id,
    label: `${$t(tenant.shortname)} · ${tenant.count}`,
  })),
]);

const visibleResources = computed(() => (props.reservation.resources ?? []).filter(
  resource => tenantFilter.value === 'all' || String(resource.tenant?.id) === tenantFilter.value,
));

const hasNoResourcesForTenant = computed(() =>
  Boolean(props.reservation.resources?.length) && visibleResources.value.length === 0);

// --- Actions -----------------------------------------------------------------------------------

const decideAllOpen = ref(false);
const decisionKind = ref<ReservationDecision>('approved');
const decisionScope = ref<ReservationTableRow>(props.decisionTarget);

const primaryDecision = computed(() => getPrimaryAction(props.decisionTarget));
const rejectablePivotIds = computed(() => getRejectablePivotIds(props.decisionTarget));
const cancellablePivotIds = computed(() => getCancellablePivotIds(props.decisionTarget));

// The overdue alert acts on the overdue items alone, never on the rest of the reservation.
const overdueTarget = computed<ReservationTableRow>(() => ({
  ...props.decisionTarget,
  resources: props.decisionTarget.resources.filter(resource => isPivotUnresolved(resource.pivot)),
}));
const canResolveOverdue = computed(() => getActionablePivotIds(overdueTarget.value).length > 0);

const overdueActionDecision = computed<ReservationDecision>(() =>
  getPrimaryAction(overdueTarget.value)?.state === 'lent' ? 'approved' : 'resolved',
);

const overdueActionLabel = computed(() => (overdueActionDecision.value === 'approved'
  ? $t('reservations.actions.mark_returned')
  : $t('reservations.actions.resolve')));

const showDecisionAsPrimary = computed(() => {
  const count = primaryDecision.value?.pivotIds.length ?? 0;

  return count > 1 || (count === 1 && !props.can.update);
});

const primaryAction = computed<ActionDescriptor | undefined>(() => {
  if (showDecisionAsPrimary.value && primaryDecision.value) {
    const verb = $t(getPrimaryActionLabelKey(primaryDecision.value.state));
    const count = primaryDecision.value.pivotIds.length;

    return {
      key: 'decide-all',
      label: count > 1 ? `${verb} (${count})` : verb,
      icon: CheckCheck,
    };
  }

  return props.can.update ? { key: 'add-resource', label: $t('Pridėti išteklių'), icon: Plus } : undefined;
});

const overflowActions = computed<ActionDescriptor[]>(() => {
  const actions: ActionDescriptor[] = [];

  if (props.can.update && showDecisionAsPrimary.value) {
    actions.push({ key: 'add-resource', label: $t('Pridėti išteklių'), icon: Plus });
  }

  if (canAddUsers.value) {
    actions.push({ key: 'add-user', label: $t('reservations.record.add_participant'), icon: UserPlus });
  }

  if (rejectablePivotIds.value.length > 1) {
    actions.push({ key: 'reject-all', label: $t('reservations.actions.reject'), icon: X, destructive: true });
  }

  if (cancellablePivotIds.value.length > 0) {
    actions.push({ key: 'cancel-all', label: $t('reservations.actions.cancel_reservation'), icon: Ban, destructive: true });
  }

  actions.push({ key: 'copy-link', label: $t('reservations.resource.copy_link'), icon: Link2 });

  if (props.can.delete) {
    actions.push({ key: 'delete', label: $t('Ištrinti rezervaciją'), icon: Trash2, destructive: true });
  }

  return actions;
});

function openDecision(next: ReservationDecision, scope: ReservationTableRow = props.decisionTarget): void {
  decisionKind.value = next;
  decisionScope.value = scope;
  decideAllOpen.value = true;
}

const handleRecordAction = async (key: string) => {
  switch (key) {
    case 'decide-all':
      openDecision('approved');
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
      toast.success($t('reservations.resource.link_copied'));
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

watch(selectedUsersList, (users) => {
  reservationUserForm.users = users.map(user => user.id);
}, { deep: true });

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

const editReservationResource = ({ id, pivot }: {
  id: string;
  pivot: { id: number | string; resource_id?: string; quantity: number; start_time: string | null; end_time: string | null };
}) => {
  reservationResourceForm.reset();
  reservationResourceForm.id = String(pivot.id);
  reservationResourceForm.resource_id = String(pivot.resource_id ?? id);
  reservationResourceForm.quantity = Number(pivot.quantity);
  reservationResourceForm.start_time = parseDate(pivot.start_time ?? props.reservation.start_time)?.getTime() ?? Date.now();
  reservationResourceForm.end_time = parseDate(pivot.end_time ?? props.reservation.end_time)?.getTime() ?? Date.now();

  reservationResourceFormRouteName.value = 'reservationResources.update';
  currentlyUsedCapacity.value = Number(pivot.quantity);

  showReservationResourceCreateModal.value = true;
};
</script>
