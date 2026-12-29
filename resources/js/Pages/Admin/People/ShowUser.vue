<template>
  <RecordPage
    v-model:section="currentSection"
    section-query-key="tab"
    :title="user.name"
    :entity-type="ModelEnum.USER"
    :history-subject="{ type: 'user', id: String(user.id) }"
    :facts="recordFacts"
    :sections="tabs"
    :primary-action
    :overflow-actions
    @action="handleRecordAction"
  >
    <template #identity>
      <UserAvatar :user size="xl" border class="size-12 shrink-0 sm:size-14" />
    </template>

    <template #subtitle>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
        <span v-if="subtitle">{{ subtitle }}</span>
        <Badge v-if="pronounsBadge" variant="outline">
          {{ pronounsBadge }}
        </Badge>
      </div>
    </template>

    <template #fact-email>
      <a v-if="user.email" :href="`mailto:${user.email}`" class="underline underline-offset-4">{{
        user.email
      }}</a>
      <span v-else>—</span>
    </template>

    <template #fact-phone>
      <a
        v-if="user.phone"
        :href="`tel:${user.phone}`"
        class="tabular-nums underline underline-offset-4"
        >{{ user.phone }}</a
      >
      <span v-else>—</span>
    </template>

    <!-- The same hover list as the members collection: where they serve now and served before. -->
    <template #fact-years>
      <MemberTermsSummary :duties="allTerms">
        <span class="font-medium text-foreground">{{ yearSpan }}</span>
      </MemberTermsSummary>
    </template>

    <template #alert>
      <!-- Shown once: the server flashes the password on the redirect and never keeps it. -->
      <RecordAlert
        v-if="generatedPassword"
        :title="$t('Sugeneruotas slaptažodis:')"
        data-testid="generated-password"
      >
        <div class="flex flex-wrap items-center gap-2 pt-1">
          <Input readonly :model-value="generatedPassword" class="max-w-xs font-mono" />
          <Button type="button" variant="outline" size="sm" @click="copyPassword">
            <Copy class="size-4" aria-hidden="true" />
            {{ hasCopied ? $t('Nukopijuota!') : $t('common.copy') }}
          </Button>
        </div>
        <p class="pt-1.5 text-xs text-muted-foreground">
          {{
            $t('Šis slaptažodis bus rodomas tik vieną kartą! Įsitikink, kad jį išsaugojai saugiai.')
          }}
        </p>
      </RecordAlert>
    </template>

    <template #duties>
      <div v-if="allDuties.length" class="flex min-w-0 flex-col gap-8">
        <OverviewSection
          v-if="upcomingRows.length"
          variant="home"
          :title="$t('Būsimos pareigos')"
          :icon="CalendarClock"
          :count="upcomingRows.length"
          data-group="upcoming"
        >
          <CollectionRowList
            frame="panel"
            :items="upcomingRows"
            :item-key="(row) => row.key"
            :row-hover="() => false"
          >
            <template #default="{ item: { duty, nested, sourceLabel } }">
              <UserTermRow
                :duty
                :nested
                :source-label
                :holder="dutyHolder"
                :can-manage="canEdit"
                @edit="openTermSheet(duty)"
                @end="openTermSheet(duty)"
              />
            </template>
          </CollectionRowList>
        </OverviewSection>

        <OverviewSection
          v-if="historyGroups.length"
          variant="home"
          :title="$t('Laikotarpių istorija')"
          :icon="History"
          :count="allDuties.length - upcomingRows.length"
          data-group="history"
        >
          <CadenceHistory :groups="historyGroups">
            <template #default="{ item: { duty, nested, sourceLabel, manageable } }">
              <UserTermRow
                :duty
                :nested
                :source-label
                :holder="dutyHolder"
                :can-manage="manageable"
                @edit="openTermSheet(duty)"
                @end="openTermSheet(duty)"
              />
            </template>
          </CadenceHistory>
        </OverviewSection>
      </div>

      <EmptyState
        v-else
        :title="$t('Pareigų nėra')"
        :description="$t('Šiam nariui dar nėra priskirta pareigybių.')"
        :action-icon="Briefcase"
        :action-label="can?.update ? entityText('add', 'duty') : undefined"
        @action="openAssignSheet"
      />
    </template>

    <template #access>
      <OverviewSection
        variant="home"
        content-ruled
        :title="$t('users.access.title')"
        :icon="Shield"
        class="max-w-2xl"
      >
        <div class="border-y border-border">
          <FormToggleRow
            :model-value="isSuperAdmin"
            :label="$t('Super Admin')"
            :hint="$t('users.access.super_admin_hint')"
            :disabled="!can?.updateSuperAdmin"
            data-testid="super-admin-toggle"
            @update:model-value="superAdminTarget = $event"
          />
        </div>
        <p class="text-sm text-muted-foreground">
          {{ $t('users.access.from_duties') }}
        </p>
      </OverviewSection>
    </template>

    <template #activityRequests>
      <Deferred data="activityRequests">
        <template #fallback>
          <CollectionSkeleton :rows="3" />
        </template>
        <UserActivityRequestHistory
          v-if="activityRequests"
          :key="user.id"
          :history="activityRequests"
        />
      </Deferred>
    </template>

    <template #tasks>
      <Deferred data="tasks">
        <template #fallback>
          <CollectionSkeleton :rows="3" />
        </template>
        <TaskManager v-if="tasks" :tasks @open-task-detail="openTaskDetail" />
      </Deferred>
    </template>
  </RecordPage>

  <AssignDutyUserSheet
    v-model:open="assignSheetOpen"
    :duty="sheetDuty"
    :dutiable="sheetDutiable"
    :user="sheetUser"
    :study-programs="assignment?.studyPrograms ?? []"
  />

  <ConfirmDialog
    :open="superAdminTarget !== null"
    :title="$t(superAdminTarget ? 'users.access.grant_title' : 'users.access.revoke_title')"
    :description="
      $t(superAdminTarget ? 'users.access.grant_description' : 'users.access.revoke_description', {
        name: user.name,
      })
    "
    :confirm-label="$t(superAdminTarget ? 'users.access.grant' : 'users.access.revoke')"
    :destructive="superAdminTarget === false"
    @update:open="!$event && (superAdminTarget = null)"
    @confirm="saveSuperAdmin"
  />

  <AccessChangeWarningDialog
    :open="accessWarningOpen"
    :report="accessWarningReport"
    @update:open="accessWarningOpen = $event"
    @confirm="accessWarningConfirm"
    @cancel="accessWarningCancel"
  />

  <ConfirmDialog
    v-model:open="generateOpen"
    :title="$t('Ar tikrai nori sugeneruoti naują slaptažodį šiam naudotojui?')"
    :description="
      user.has_password ? $t('Dėmesio: Tai pakeis esamą naudotojo slaptažodį!') : undefined
    "
    :confirm-label="$t('Generuoti')"
    @confirm="generatePassword"
  />
  <ConfirmDialog
    v-model:open="deletePasswordOpen"
    :title="$t('Ar tikrai nori ištrinti šio naudotojo slaptažodį?')"
    :description="$t('Dėmesio: Naudotojas nebegalės prisijungti su slaptažodžiu!')"
    :confirm-label="$t('common.delete')"
    destructive
    @confirm="deletePassword"
  />
  <ConfirmDialog
    v-model:open="deleteUserOpen"
    v-bind="deleteDialog(user.name, { note: $t('forms.delete_notes.user') })"
    @confirm="deleteUser"
  />

  <DutiableTimelineDialog v-model:open="timelineOpen" scope-type="user" :scope-id="user.id" />

  <TaskDetailDialog
    v-if="selectedDetailTask"
    :open="showTaskDetail"
    :task="selectedDetailTask"
    @close="closeTaskDetail"
    @report="reportFromDetail"
  />
</template>

<script setup lang="ts">
import { Deferred, router, usePage } from '@inertiajs/vue3';
import {
  Briefcase,
  CalendarClock,
  CalendarRange,
  Copy,
  Edit3,
  History,
  KeyRound,
  Plus,
  Shield,
  Trash2,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, ref } from 'vue';

import AccessChangeWarningDialog from '@/Components/AdminForms/AccessChangeWarningDialog.vue';
import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import CollectionRowList from '@/Components/Collection/CollectionRowList.vue';
import type { DutyLabelHolder } from '@/Components/Duties/DutyLabel.vue';
import UserActivityRequestHistory, {
  type UserActivityRequestHistory as RequestHistory,
} from '@/Components/Institutions/UserActivityRequestHistory.vue';
import RecordPage, {
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import {
  CollectionSkeleton,
  ConfirmDialog,
  EmptyState,
  FormToggleRow,
  OverviewSection,
  RecordAlert,
} from '@/Components/Patterns';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { useAccessChangeGuard } from '@/Composables/useAccessChangeGuard';
import { useTaskActionDialogs } from '@/Composables/useTaskActionDialogs';
import { getTranslatedValue } from '@/Composables/useTranslatedTitle';
import { DutiableTimelineDialog } from '@/Features/Admin/DutiableTimeline';
import {
  AssignDutyUserSheet,
  CadenceHistory,
  MemberTermsSummary,
  UserTermRow,
  groupByTerm,
  groupTermsByCadence,
  nestSeats,
  termYearSpan,
  type DutyCadence,
  type ServedCadence,
} from '@/Features/Admin/Occupancy';
import TaskManager from '@/Features/Admin/TaskManager/TaskManager.vue';
import type { AdminRecordAction as ActionDescriptor } from '@/Types/AdminRecordAction';
import type { AssignmentTerm } from '@/Types/DutyAssignment';
import { ModelEnum } from '@/Types/enums';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';
import { changeDutyNameEndings } from '@/Utils/String';

const TaskDetailDialog = defineAsyncComponent(
  () => import('@/Features/Admin/TaskManager/TaskDetailDialog.vue'),
);

interface Pivot {
  id?: string;
  via_dutiable_id?: string | null;
  tenant_id?: number | null;
  start_date?: string;
  end_date?: string | null;
  additional_email?: string | null;
  use_original_duty_name?: boolean;
}
type UserDuty = App.Entities.Duty & { pivot?: Pivot };
type RowDuty = InstanceType<typeof UserTermRow>['$props']['duty'];

const props = defineProps<{
  user: App.Entities.User & {
    current_duties: UserDuty[];
    upcoming_duties: UserDuty[];
    previous_duties: UserDuty[];
    has_password: boolean;
  };
  /** Which cadences each started term was served in, by term id. */
  termCadences: { terms: Record<string, ServedCadence[]>; cadences: DutyCadence[] };
  tasks?: Array<{
    id: string;
    name: string;
    description?: string | null;
    due_date?: string | null;
    completed_at?: string | null;
    created_at: string;
    action_type?: string | null;
    metadata?: Record<string, unknown>;
    progress?: { items_completed: number; items_total: number } | null;
    is_overdue?: boolean;
    can_be_manually_completed?: boolean;
    icon?: string;
    color?: string;
    taskable?: { id: string; name?: string | null; type?: string } | null;
    taskable_type: string;
    taskable_id: string;
    users?: Array<{ id: string; name: string; profile_photo_path?: string | null }>;
  }>;
  taskStats: {
    total: number;
    completed: number;
    pending: number;
    overdue: number;
    autoCompleting: number;
  };
  /** From the controller, not `auth.can`: the flat map holds index/create/forceDelete only. */
  activityRequests?: RequestHistory;
  can?: {
    viewActivityRequests?: boolean;
    update: boolean;
    delete?: boolean;
    updateSuperAdmin?: boolean;
    managePasswords?: boolean;
  };
  isSuperAdmin?: boolean;
  /** Deferred (`userPanels`): the Priskirti sheet's options, sent only to someone who may act on it. */
  assignment?: {
    studyPrograms: (App.Entities.StudyProgram & { tenant_id?: number | null })[];
  } | null;
}>();

// --- Sections and key facts -------------------------------------------------------------------

const currentSection = ref('duties');

const allTerms = computed(() => [
  ...(props.user.current_duties ?? []),
  ...(props.user.upcoming_duties ?? []),
  ...(props.user.previous_duties ?? []),
]);
const allDuties = allTerms;

const termRow = (duty: UserDuty, nested: boolean, sourceId: string | null) => {
  const source = sourceId ? allTerms.value.find((term) => term.pivot?.id === sourceId) : undefined;

  return {
    key: `${duty.id}-${duty.pivot?.id}`,
    duty: duty as unknown as RowDuty,
    nested,
    sourceLabel: source
      ? changeDutyNameEndings(
          props.user,
          source.name,
          usePage().props.app.locale,
          dutyHolder.value.pronouns,
          source.pivot?.use_original_duty_name ?? false,
        )
      : undefined,
  };
};

const terms = computed(() => groupByTerm(allTerms.value));
const upcomingRows = computed(() =>
  nestSeats(terms.value.upcoming).map(({ item, nested, sourceId }) =>
    termRow(item, nested, sourceId),
  ),
);

/** Running terms lead each cadence in the server's order of importance, then the ended ones, newest first. */
const historyGroups = computed(() => {
  const running = new Set(terms.value.current);
  const manageable = new Set<string>();
  const started = [...terms.value.current, ...terms.value.ended].map((duty) => ({
    key: `${duty.id}-${duty.pivot?.id}`,
    duty,
    pivot: duty.pivot,
    cadences: props.termCadences.terms[duty.pivot?.id ?? ''],
  }));

  return groupTermsByCadence(started, props.termCadences.cadences).map((group) => {
    const order = new Map(started.map((term, index) => [term.key, index]));
    const items = [...group.items].sort((a, b) => order.get(a.key)! - order.get(b.key)!);

    return {
      ...group,
      items: nestSeats(items, 'given').map(({ item, nested, sourceId }) => {
        // A long term stands in several cadences; its menu is on the newest one only.
        const first = canEdit.value && running.has(item.duty) && !manageable.has(item.key);
        if (first) manageable.add(item.key);

        return { ...item, ...termRow(item.duty, nested, sourceId), manageable: first };
      }),
    };
  });
});

const currentDuties = computed(() => terms.value.current);
const yearSpan = computed(() =>
  termYearSpan(
    allTerms.value.map((duty) => duty.pivot ?? {}),
    $t('dabar'),
  ),
);
const showAccessSection = computed(() =>
  Boolean(props.isSuperAdmin || props.can?.updateSuperAdmin),
);

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'duties', label: $t('Pareigos'), count: allDuties.value.length },
  ...(showAccessSection.value ? [{ value: 'access', label: $t('users.access.title') }] : []),
  // `pending`, not `total`: a finished task is not something the reader still has to act on.
  ...(props.can?.viewActivityRequests
    ? [{ value: 'activityRequests', label: $t('activity_requests.personal.record_title') }]
    : []),
  { value: 'tasks', label: $t('Užduotys'), count: props.taskStats.pending },
]);

const recordFacts = computed<RecordFact[]>(() => {
  const facts: RecordFact[] = [
    { key: 'email', label: $t('El. paštas'), value: props.user.email ?? '—' },
  ];

  if (props.user.phone) {
    facts.push({ key: 'phone', label: $t('Telefonas'), value: props.user.phone });
  }

  if (props.user.facebook_url) {
    facts.push({
      key: 'facebook',
      label: 'Facebook',
      value: $t('Facebook'),
      href: props.user.facebook_url,
      external: true,
    });
  }

  if (yearSpan.value) {
    facts.push({ key: 'years', label: $t('Veiklos metai'), value: yearSpan.value });
  }

  return facts;
});

// --- Title band -------------------------------------------------------------------------------

const pronounsBadge = computed(() => {
  if (!props.user.show_pronouns || !props.user.pronouns) {
    return null;
  }

  const { pronouns } = props.user;

  return typeof pronouns === 'string' ? pronouns : getTranslatedValue(pronouns) || null;
});

const dutyHolder = computed(
  () => ({ name: props.user.name, pronouns: props.user.pronouns }) as DutyLabelHolder,
);

/** The headline role, not the contacts — those are key facts, labelled and actionable. */
const subtitle = computed(() => {
  const primary = currentDuties.value[0];

  if (!primary) {
    return undefined;
  }

  const { locale } = usePage().props.app;

  return changeDutyNameEndings(
    props.user,
    primary.name,
    locale,
    dutyHolder.value.pronouns,
    primary.pivot?.use_original_duty_name ?? false,
  );
});

// --- Actions ----------------------------------------------------------------------------------

const canEdit = computed(() => props.can?.update ?? false);
const canDelete = computed(() => props.can?.delete ?? false);
const canManagePasswords = computed(() => props.can?.managePasswords ?? false);

const primaryAction = computed<ActionDescriptor | undefined>(() =>
  canEdit.value ? { key: 'assign', label: entityText('add', 'duty'), icon: Plus } : undefined,
);

const overflowActions = computed<ActionDescriptor[]>(() => {
  const actions: ActionDescriptor[] = [];

  if (canEdit.value) {
    actions.push({ key: 'edit', group: 'edit', label: $t('common.edit'), icon: Edit3 });
    actions.push({
      key: 'timeline',
      group: 'view',
      label: $t('dutiables.timeline.open'),
      icon: CalendarRange,
    });
  }

  if (canManagePasswords.value) {
    actions.push({
      key: 'generate-password',
      group: 'work',
      label: $t('Generuoti naują slaptažodį'),
      icon: KeyRound,
    });

    if (props.user.has_password) {
      actions.push({
        key: 'delete-password',
        group: 'change',
        label: $t('Ištrinti slaptažodį'),
        icon: Trash2,
        destructive: true,
      });
    }
  }

  if (canDelete.value) {
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: entityText('delete', 'user'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

const handleRecordAction = (key: string) => {
  switch (key) {
    case 'assign':
      openAssignSheet();
      break;
    case 'edit':
      router.get(route('users.edit', props.user.id));
      break;
    case 'timeline':
      timelineOpen.value = true;
      break;
    case 'generate-password':
      generateOpen.value = true;
      break;
    case 'delete-password':
      deletePasswordOpen.value = true;
      break;
    case 'delete':
      deleteUserOpen.value = true;
      break;
  }
};

const timelineOpen = ref(false);
const deleteUserOpen = ref(false);
const generateOpen = ref(false);
const deletePasswordOpen = ref(false);

const deleteUser = () => router.delete(route('users.destroy', props.user.id));

const passwordVisitOptions = {
  preserveState: true,
  preserveScroll: true,
  except: ['tasks', 'activityRequests', 'assignment'],
};

const generatePassword = () =>
  router.post(route('users.generatePassword', props.user.id), {}, passwordVisitOptions);

const deletePassword = () =>
  router.delete(route('users.deletePassword', props.user.id), passwordVisitOptions);

// The server flashes the generated password on the redirect back to this page.
const generatedPassword = computed(
  () => (usePage().props.flash as { data?: string } | undefined)?.data ?? null,
);
const { copy: copyToClipboard, copied: hasCopied } = useClipboard({
  legacy: true,
  copiedDuring: 2000,
});

const copyPassword = () => {
  if (!generatedPassword.value) {
    return;
  }

  void copyToClipboard(generatedPassword.value);
};

// --- The Priskirti sheet (O21), opened with the person fixed -----------------------------------

const assignSheetOpen = ref(false);
const sheetDuty = ref<(App.Entities.Duty & Record<string, unknown>) | null>(null);
const sheetDutiable = ref<AssignmentTerm | null>(null);
const sheetUser = computed(() => props.user as unknown as App.Entities.User);

const openAssignSheet = () => {
  sheetDuty.value = null;
  sheetDutiable.value = null;
  assignSheetOpen.value = true;
};

const openTermSheet = (duty: RowDuty) => {
  sheetDuty.value = duty as unknown as App.Entities.Duty & Record<string, unknown>;
  sheetDutiable.value = (duty.pivot ?? null) as AssignmentTerm | null;
  assignSheetOpen.value = true;
};

// --- Super Admin (super admin only) -----------------------------------------------------------

// The switch shows the saved state; flipping it asks first, since it grants or ends full access.
const superAdminTarget = ref<boolean | null>(null);
const {
  report: accessWarningReport,
  open: accessWarningOpen,
  guardedSubmit,
  confirm: accessWarningConfirm,
  cancel: accessWarningCancel,
} = useAccessChangeGuard();

const saveSuperAdmin = () => {
  const target = superAdminTarget.value;
  superAdminTarget.value = null;

  if (target === null) {
    return;
  }

  guardedSubmit((acknowledge) => {
    router.put(
      route('users.superAdmin.update', props.user.id),
      { is_super_admin: target, acknowledge_access_change: acknowledge },
      { preserveScroll: true },
    );
  });
};

// --- Tasks ------------------------------------------------------------------------------------

const { showTaskDetail, selectedDetailTask, openTaskDetail, closeTaskDetail, reportFromDetail } =
  useTaskActionDialogs();
</script>
