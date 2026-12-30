<template>
  <RecordPage
    v-model:section="currentSection"
    section-query-key="tab"
    :history-subject="readOnly ? undefined : { type: 'institution', id: institution.id }"
    :title="institution.name"
    title-size="large"
    :entity-type="ModelEnum.INSTITUTION"
    :eyebrow="primaryType ?? scopeLabel"
    :eyebrow-suffix="institution.tenant?.shortname"
    :eyebrow-class="institutionScopeTextClass(institution.governance_scope)"
    :eyebrow-sr-label="primaryType ? scopeLabel : undefined"
    :status="activityStatus"
    :status-detail="activityDetail"
    :status-detail-link="statusMeetingLink"
    :status-label="$t('visak.institution_summary.status')"
    :facts="recordFacts"
    facts-density="compact"
    actions-placement="below"
    :sections="tabs"
    :primary-action
    :fill-actions
    :overflow-actions
    @action="handleRecordAction"
  >
    <template v-if="hasDescription" #lead>
      <InstitutionAbout :description="institution.description" />
    </template>

    <template v-if="secondaryAction" #actions>
      <Button
        v-if="secondaryAction === 'activity'"
        variant="outline"
        size="icon-lg"
        voice="sentence"
        :aria-label="$t('action_window.report.title')"
        :title="$t('action_window.report.title')"
        data-testid="institution-activity"
        @click="openActivityWindow"
      >
        <CalendarIcon class="size-4" aria-hidden="true" />
      </Button>
      <Button
        v-else
        as-child
        variant="outline"
        size="icon-lg"
        voice="sentence"
        :aria-label="entityText('edit', 'institution')"
        :title="entityText('edit', 'institution')"
        data-testid="institution-edit"
      >
        <Link :href="route('institutions.edit', institution.id)">
          <Edit3 class="size-4" aria-hidden="true" />
        </Link>
      </Button>
    </template>

    <template v-if="assignmentLoading || can.unarchive" #alert>
      <ArchivedRecordAlert v-if="can.unarchive" entity="institutions" :record-id="institution.id" />
      <p v-else role="status" class="text-sm text-muted-foreground">
        {{ $t('Kraunami duomenys') }}
      </p>
    </template>

    <template #fact-managers>
      <LabelledUsersFact
        :label="$t('Koordinuoja')"
        :popover-title="$t('Koordinatoriai')"
        :users="institution.managers"
      />
    </template>

    <template #overview>
      <PendingAgendaItemsSection
        v-if="pendingAgendaItems"
        :pending="pendingAgendaItems"
        :upcoming-meeting
        class="mb-10"
        @record="(item) => openMeetingWindow(item.id)"
      />
      <InstitutionOverviewSection
        :institution
        :overview
        :upcoming-meeting
        :duties="overviewDuties ?? []"
        :study-programs="committeePrograms"
        :successions
        :can-manage="can.update"
        :can-create-duty="can.createDuty"
        :can-record-meeting="can.recordMeeting"
        :meetings-tab="tabs.some((tab) => tab.value === 'meetings')"
        @navigate-tab="currentSection = $event"
        @assign="openAssignSheet"
        @edit-term="openTermSheet"
        @record-meeting="openMeetingWindow()"
        @link-predecessor="predecessorSheetOpen = true"
        @unlink-predecessor="unlinkPredecessor"
      />
    </template>

    <template v-if="canViewActivityRequests" #activityRequests>
      <WhenVisible :key="institution.id" :buffer="0" :always="false" data="activityRequests">
        <template #fallback>
          <Skeleton class="h-32" />
        </template>
        <InstitutionActivityRequestHistory
          v-if="activityRequests"
          :key="institution.id"
          :history="activityRequests"
        />
      </WhenVisible>
    </template>

    <template #duties>
      <WhenVisible :key="institution.id" :buffer="0" :always="false" data="duties">
        <template #fallback>
          <div class="space-y-3" data-testid="duties-skeleton">
            <Skeleton v-for="n in 3" :key="n" class="h-14" />
          </div>
        </template>
        <InstitutionDutiesSection
          :duties="sortedDuties"
          :institution-id="institution.id"
          :can-create="can.createDuty"
          :can-merge="can.mergeDuties"
          :can-manage="can.update"
          :highlight-reorder
          :trashed-duties
          @assign="openAssignSheet"
          @edit-term="openTermSheet"
        />
      </WhenVisible>
      <WhenVisible
        v-if="!readOnly"
        :key="`past-${institution.id}`"
        :buffer="0"
        :always="false"
        data="pastMembers"
      >
        <template #fallback>
          <Skeleton class="mt-10 h-14" data-testid="past-members-skeleton" />
        </template>
        <InstitutionPastMembers
          v-if="pastMembers"
          :key="institution.id"
          class="mt-10"
          :duties="pastMembers"
          :open="isArchived"
        />
      </WhenVisible>
    </template>

    <template #meetings>
      <!-- Mounted once the section is in view, so the page never searches for a tab nobody opens. -->
      <div ref="meetingsAnchor">
        <InstitutionMeetingsCollection
          v-if="meetingsSeen"
          :key="institution.id"
          :institution-id="String(institution.id)"
          :can-record-meeting="can.recordMeeting"
          @record="() => openMeetingWindow()"
        />
        <div v-else class="space-y-3" data-testid="meetings-skeleton">
          <Skeleton class="h-14" />
          <Skeleton v-for="n in 3" :key="n" class="h-14" />
        </div>
      </div>
    </template>

    <template #terms>
      <WhenVisible :key="institution.id" :buffer="0" :always="false" data="management">
        <template #fallback>
          <div class="space-y-3">
            <Skeleton v-for="n in 2" :key="n" class="h-16" />
          </div>
        </template>
        <div
          v-if="management"
          class="grid gap-10 xl:grid-cols-2 xl:gap-16"
          data-testid="institution-terms"
        >
          <OverviewSection
            variant="home"
            content-ruled
            :title="$t('secretaries.institution.title')"
            :icon="UserCheck"
          >
            <SecretariesSection
              :institution-id="institution.id"
              :rosters="management.secretaryRosters"
            />
          </OverviewSection>

          <OverviewSection
            variant="home"
            content-ruled
            :title="$t('cadences.institution.title')"
            :icon="CalendarRange"
          >
            <CadenceStartsSection
              :institution-id="institution.id"
              :starts="management.cadenceStarts"
              :cadences="management.globalCadences"
              :followers="management.cadenceFollowers"
              :source="management.cadenceInstitution"
              :reload-only="['management']"
            />
          </OverviewSection>
        </div>
      </WhenVisible>
    </template>

    <template #related>
      <WhenVisible
        :key="institution.id"
        :buffer="0"
        :always="false"
        :data="['relatedInstitutions', 'institutionLinks']"
      >
        <template #fallback>
          <div class="space-y-3">
            <Skeleton v-for="n in 3" :key="n" class="h-12" />
          </div>
        </template>
        <InstitutionRelationsList
          :related="relatedInstitutions ?? []"
          :links="institutionLinks ?? []"
          :record-id="String(institution.id)"
          :record-name="institution.name"
          :can-manage="!!can.manageLinks"
          :kinds="relationKinds ?? []"
          :pass-templates
          data-testid="institution-relationships"
        />
      </WhenVisible>
    </template>

    <template #problems>
      <WhenVisible :key="institution.id" :buffer="0" :always="false" data="problems">
        <template #fallback>
          <div class="space-y-3">
            <Skeleton v-for="n in 2" :key="n" class="h-12" />
          </div>
        </template>
        <OverviewSection
          variant="home"
          content-ruled
          :title="$t('Problemos')"
          :icon="getEntityTypeDefinition(ModelEnum.PROBLEM)?.icon"
          :count="problems?.length"
          data-testid="institution-problems"
        >
          <template v-if="can.createProblem" #actions>
            <SectionHeaderAction
              :icon="Plus"
              :label="entityText('new', 'problem')"
              :href="route('problems.create', { institution: institution.id })"
            />
          </template>
          <ProblemSummaryList :problems="problems ?? []" frame="panel" />
        </OverviewSection>
      </WhenVisible>
    </template>

    <template #files>
      <WhenVisible :key="institution.id" data="files" :buffer="0" :always="false">
        <template #fallback>
          <div class="space-y-3" data-testid="files-skeleton">
            <Skeleton v-for="n in 3" :key="n" class="h-12" />
          </div>
        </template>
        <FileableFilesPanel
          :fileable="{ id: institution.id, type: 'Institution' }"
          :files
          :can-upload="canUploadFiles"
          :folder-url="institution.sharepointFolderUrl"
          :can-delete="can.update"
        />
      </WhenVisible>
    </template>

    <template #tasks>
      <WhenVisible :key="institution.id" :buffer="0" :always="false" data="tasks">
        <template #fallback>
          <div class="space-y-3">
            <Skeleton v-for="n in 2" :key="n" class="h-14" />
          </div>
        </template>
        <TaskManager
          :tasks="taskManagerTasks"
          :taskable="{ id: institution.id, type: ModelEnum.INSTITUTION }"
          @open-task-detail="openTaskDetail"
        />
      </WhenVisible>
    </template>

    <template v-if="!readOnly" #comments>
      <div data-slot="record-activity">
        <RecordActivity
          v-if="showComments || isArchived"
          commentable-type="institution"
          :commentable-id="institution.id"
          :landmark="false"
          @cancel-empty="hideComments"
        />
        <FillActionButton
          v-else-if="!isArchived"
          :label="entityText('add', 'comment')"
          @click="revealComments"
        />
      </div>
    </template>
  </RecordPage>

  <AssignDutyUserSheet
    v-if="assignSheetOpen"
    v-model:open="assignSheetOpen"
    :duty="sheetDuty"
    :dutiable="sheetDutiable"
    :user="sheetUser"
    :study-programs="management?.studyPrograms ?? []"
    :existing-terms="sheetPicker?.terms"
    :delegated-seat-tenants="sheetPicker?.delegatedSeatTenants"
  />

  <RelationshipLinkSheet
    v-if="linkSheetMounted"
    v-model:open="linkSheetOpen"
    subject="institution"
    :record-id="String(institution.id)"
    :record-name="institution.name"
    :link="null"
    :kinds="relationKinds ?? []"
    :pass-templates
  />

  <LinkInstitutionPredecessorSheet
    v-if="can.update"
    v-model:open="predecessorSheetOpen"
    :institution-id="String(institution.id)"
    :suggested-date="tookOver?.date"
  />

  <AddCheckInDialog
    v-if="showCheckInModal"
    :open="showCheckInModal"
    :institution-id="institution.id"
    :initial-start-date="checkInRange.start"
    :initial-end-date="checkInRange.end"
    :reload-props="['institution', 'overview', 'incompleteTasksCount']"
    @close="showCheckInModal = false"
  />

  <TaskDetailDialog
    v-if="selectedDetailTask"
    :open="showTaskDetail"
    :task="selectedDetailTask"
    @close="closeTaskDetail"
    @report="reportFromDetail"
  />

  <ArchiveRecordDialog
    v-if="can.update"
    v-model:open="archiveOpen"
    entity="institutions"
    :record-id="institution.id"
    :name="institution.name"
  />
</template>

<script setup lang="ts">
import { Link, WhenVisible, router, usePage } from '@inertiajs/vue3';
import {
  Archive,
  Calendar as CalendarIcon,
  CalendarRange,
  Clock,
  Edit3,
  ExternalLink,
  Eye,
  EyeOff,
  GitBranch,
  Globe,
  LayoutGrid,
  Lock,
  MailQuestion,
  MessageSquare,
  Plus,
  UserCheck,
} from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, defineAsyncComponent, ref, watch } from 'vue';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import PendingAgendaItemsSection from '@/Components/AgendaItems/PendingAgendaItemsSection.vue';
import { ArchivedRecordAlert, ArchiveRecordDialog } from '@/Components/Archive';
import LabelledUsersFact from '@/Components/Avatars/LabelledUsersFact.vue';
import { CadenceStartsSection } from '@/Components/Cadences';
import { SecretariesSection } from '@/Components/Institutions';
import AddCheckInDialog from '@/Components/Institutions/AddCheckInDialog.vue';
import InstitutionAbout from '@/Components/Institutions/InstitutionAbout.vue';
import {
  describeInstitutionRecordActivity,
  resolveUntrackedRecordActivity,
} from '@/Components/Institutions/institutionActivity';
import InstitutionActivityRequestHistory from '@/Components/Institutions/InstitutionActivityRequestHistory.vue';
import InstitutionDutiesSection from '@/Components/Institutions/InstitutionDutiesSection.vue';
import InstitutionMeetingsCollection from '@/Components/Institutions/InstitutionMeetingsCollection.vue';
import InstitutionOverviewSection from '@/Components/Institutions/InstitutionOverviewSection.vue';
import { institutionScopeTextClass } from '@/Components/Institutions/institutionScope';
import LinkInstitutionPredecessorSheet from '@/Components/Institutions/LinkInstitutionPredecessorSheet.vue';
import RecordPage, {
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import { OverviewSection, SectionHeaderAction, type RecordNextAction } from '@/Components/Patterns';
import FillActionButton from '@/Components/Patterns/FillActionButton.vue';
import ProblemSummaryList from '@/Components/Problems/ProblemSummaryList.vue';
import { Button } from '@/Components/ui/button';
import { Skeleton } from '@/Components/ui/skeleton';
import { useActionWindow } from '@/Composables/useActionWindow';
import { useDateFormatter } from '@/Composables/useDateFormatter';
import { useInstitutionSubscription } from '@/Composables/useInstitutionSubscription';
import { useOptionalPanelProps } from '@/Composables/useOptionalPanelProps';
import { enterInstitution } from '@/Composables/useRecordTrail';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { getSuggestedCheckInRange, type TaskDisplayData } from '@/Composables/useTaskPresentation';
import { resolveTenantSubdomain } from '@/Composables/useTenantSubdomain';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import {
  archivedStatus,
  institutionActivityStatuses,
  type StatusPresentation,
} from '@/Constants/statusIcons';
import InstitutionPastMembers from '@/Features/Admin/Occupancy/InstitutionPastMembers.vue';
import { useDutyAssignmentSheet } from '@/Features/Admin/Occupancy/useDutyAssignmentSheet';
import TaskManager from '@/Features/Admin/TaskManager/TaskManager.vue';
import type { AdminRecordAction as ActionDescriptor } from '@/Types/AdminRecordAction';
import { InstitutionActivityStatus, InstitutionScope, ModelEnum } from '@/Types/enums';
import type { LinkedInstitution } from '@/Types/InstitutionPage';
import type { ShowInstitutionPageProps } from '@/Types/ShowInstitutionPage';
import { entityText } from '@/Utils/entityText';

const { formatDate } = useDateFormatter();

const props = defineProps<ShowInstitutionPageProps>();
const isArchived = computed(() => props.institution.is_active === false);
const archiveOpen = ref(false);
const { showComments, revealComments, hideComments } = useRevealedComments(
  () => props.commentsCount ?? 0,
);

watch(
  () => props.institution.id,
  () => enterInstitution(props.institution),
  { immediate: true },
);

const AssignDutyUserSheet = defineAsyncComponent(
  () => import('@/Features/Admin/Occupancy/AssignDutyUserSheet.vue'),
);
const FileableFilesPanel = defineAsyncComponent(
  () => import('@/Components/Files/FileableFilesPanel.vue'),
);
const RelationshipLinkSheet = defineAsyncComponent(
  () => import('@/Components/Relationships/RelationshipLinkSheet.vue'),
);
const TaskDetailDialog = defineAsyncComponent(
  () => import('@/Features/Admin/TaskManager/TaskDetailDialog.vue'),
);
const InstitutionRelationsList = defineAsyncComponent(
  () => import('@/Components/Institutions/InstitutionRelationsList.vue'),
);

// --- Sections ---------------------------------------------------------------------------------

const highlightReorder =
  new URL(usePage().url, 'http://localhost').searchParams.get('highlight') === 'reorder';
const currentSection = ref(
  new URL(usePage().url, 'http://localhost').searchParams.get('tab') ?? 'overview',
);

const entityIcon = (type: ModelEnum) => getEntityTypeDefinition(type)?.icon;

const visitedOptionalSections = ref(new Set<string>());
watch(
  currentSection,
  (value) => {
    if (value === 'files' || value === 'related') visitedOptionalSections.value.add(value);
  },
  { immediate: true },
);

const canUploadFiles = computed(() => props.can.update && !!props.institution.sharepointPath);

const tabs = computed<RecordPageSection[]>(() => {
  const overview: RecordPageSection = {
    value: 'overview',
    label: $t('Santrauka'),
    icon: LayoutGrid,
  };
  // Nothing can be added to an archived record, so its empty sections go.
  const kept = (count: number) => !isArchived.value || count > 0;
  const duties: RecordPageSection[] = kept(
    props.institution.duties_count + props.trashedDuties.length,
  )
    ? [
        {
          value: 'duties',
          label: $t('Pareigybės'),
          count: props.institution.duties_count,
          icon: entityIcon(ModelEnum.DUTY),
        },
      ]
    : [];
  const meetings: RecordPageSection = {
    value: 'meetings',
    label: $t('Posėdžiai'),
    count: props.institution.meetings_count,
    icon: entityIcon(ModelEnum.MEETING),
  };
  const problems: RecordPageSection[] =
    (props.institution.problems_count ?? 0) > 0
      ? [
          {
            value: 'problems',
            label: $t('Problemos'),
            count: props.institution.problems_count,
            icon: entityIcon(ModelEnum.PROBLEM),
          },
        ]
      : [];
  const activityRequests: RecordPageSection[] = props.canViewActivityRequests
    ? [
        {
          value: 'activityRequests',
          label: $t('activity_requests.history_title'),
          icon: MailQuestion,
        },
      ]
    : [];

  // A reader outside the institution gets its public face; meetings only where they are public.
  if (props.readOnly) {
    return [
      overview,
      ...duties,
      ...(props.institution.has_public_meetings ? [meetings] : []),
      ...problems,
      ...activityRequests,
    ];
  }

  // The work first, the configuration last.
  return [
    overview,
    ...duties,
    ...(kept(props.institution.meetings_count) ? [meetings] : []),
    ...(isArchived.value
      ? []
      : [
          {
            value: 'tasks',
            label: $t('Užduotys'),
            count: props.incompleteTasksCount,
            icon: entityIcon(ModelEnum.TASK),
          },
        ]),
    ...problems,
    // An empty Ryšiai gives way to an "add" action (see fillActions); an empty Failai stays for those who can upload into it.
    ...(props.institution.related_institutions_count > 0 ||
    visitedOptionalSections.value.has('related')
      ? [
          {
            value: 'related',
            label: $t('Ryšiai'),
            count: props.institution.related_institutions_count,
            icon: entityIcon(ModelEnum.RELATIONSHIP),
          },
        ]
      : []),
    ...(props.institution.has_files ||
    canUploadFiles.value ||
    visitedOptionalSections.value.has('files')
      ? [
          {
            value: 'files',
            label: $t('Failai'),
            count:
              props.files === undefined ? (props.institution.files_count ?? 0) : props.files.length,
            icon: entityIcon(ModelEnum.FILE),
          },
        ]
      : []),
    ...activityRequests,
    ...(props.can.update
      ? [{ value: 'terms', label: $t('Kadencijos ir sekretoriai'), icon: CalendarRange }]
      : []),
    ...(kept(props.commentsCount ?? 0)
      ? [{ value: 'comments', label: $t('Komentarai'), icon: MessageSquare }]
      : []),
  ];
});

// --- Adding the first link: no empty tab, an action instead --------------------------------------

const linkSheetOpen = ref(false);
const linkSheetMounted = ref(false);
/** The first link brings Ryšiai back; it opens once the reload shows it. */
const revealRelated = ref(false);

const predecessorSheetOpen = ref(false);
const tookOver = computed(() => props.successions?.find((event) => event.kind === 'took_over'));

const unlinkPredecessor = (linked: LinkedInstitution) => {
  router.delete(
    route('institutions.predecessors.destroy', [props.institution.id, linked.link_id]),
    { preserveScroll: true },
  );
};

const fillActions = computed<RecordNextAction[]>(() => [
  ...(props.can.manageLinks && props.institution.related_institutions_count === 0
    ? [
        {
          key: 'add-link',
          label: entityText('add', 'relationship'),
          icon: entityIcon(ModelEnum.RELATIONSHIP),
          run: () => {
            linkSheetMounted.value = true;
            linkSheetOpen.value = true;
            revealRelated.value = true;
          },
        },
      ]
    : []),
  // With either side recorded, the section's own header offers it.
  ...(props.can.update && !props.successions?.length
    ? [
        {
          key: 'link-predecessor',
          label: $t('institutions.succession.link'),
          icon: GitBranch,
          run: () => {
            predecessorSheetOpen.value = true;
          },
        },
      ]
    : []),
]);

// Closed without adding anything: nothing to reveal. A save closes the sheet after the reload, so the tab is back by then.
watch(linkSheetOpen, (open) => {
  if (!open && !tabs.value.some((tab) => tab.value === 'related')) {
    revealRelated.value = false;
  }
});

watch(tabs, (current) => {
  if (revealRelated.value && current.some((tab) => tab.value === 'related')) {
    currentSection.value = 'related';
    revealRelated.value = false;
  }
});

// A tab remembered from a fuller visit may not exist here.
watch(
  [tabs, currentSection],
  () => {
    if (!tabs.value.some((tab) => tab.value === currentSection.value)) {
      currentSection.value = 'overview';
    }
  },
  { immediate: true },
);

const optionalProps = [
  'duties',
  'pastMembers',
  'tasks',
  'problems',
  'management',
  'relatedInstitutions',
  'institutionLinks',
  'files',
  'activityRequests',
  'assignmentTerms',
  'assignmentPicker',
] as const;

useOptionalPanelProps({ keys: optionalProps, isLoaded: (key) => props[key] !== undefined });

watch(
  () => props.institution.id,
  () => {
    currentSection.value =
      new URL(usePage().url, 'http://localhost').searchParams.get('tab') ?? 'overview';
  },
);

// --- Title band -------------------------------------------------------------------------------

const hasDescription = computed(
  () =>
    typeof props.institution.description === 'string' &&
    props.institution.description.trim() !== '',
);

const primaryType = computed(() => {
  const type = props.institution.types?.[0];

  return typeof type?.title === 'string' ? type.title : null;
});

const tracksPeriodicity = computed(() => props.overview.tracks_periodicity !== false);

const statusDateFormatters = {
  day: (value: string) => formatDate(value, { format: 'short' }),
  fullDay: (value: string) => formatDate(value, { format: 'full' }),
};

const untrackedRecord = computed(() =>
  !isArchived.value && !tracksPeriodicity.value && props.overview.activity_status
    ? resolveUntrackedRecordActivity(props.overview.activity_status, statusDateFormatters)
    : null,
);

// Tracked institutions show the full status (or withheld when private). Untracked ones
// only show a positive/factual card (upcoming meeting, active check-in, or last meeting) and omit
// the card completely when there are no meetings or meetings are withheld.
const activityStatus = computed<StatusPresentation | undefined>(() => {
  if (isArchived.value) {
    return archivedStatus;
  }

  if (!tracksPeriodicity.value) {
    if (!untrackedRecord.value) {
      return undefined;
    }

    if (untrackedRecord.value.kind === 'upcoming_meeting') {
      return institutionActivityStatuses[InstitutionActivityStatus.CoveredByUpcomingMeeting];
    }

    if (untrackedRecord.value.kind === 'active_check_in') {
      return institutionActivityStatuses[InstitutionActivityStatus.CoveredByCheckIn];
    }

    return { label: 'visak.institution_summary.status', role: 'neutral', icon: CalendarIcon };
  }

  return props.overview.activity_status
    ? institutionActivityStatuses[
        props.overview.activity_status.status as InstitutionActivityStatus
      ]
    : { label: 'visak.institution_summary.status_withheld', role: 'neutral', icon: EyeOff };
});

const activityDetail = computed(() => {
  if (isArchived.value) {
    return props.institution.archived_at
      ? $t('archive.archived_on', {
          date: formatDate(props.institution.archived_at, { format: 'full' }),
        })
      : null;
  }

  if (!props.overview.activity_status) {
    return null;
  }

  if (!tracksPeriodicity.value) {
    return untrackedRecord.value?.detail ?? null;
  }

  return describeInstitutionRecordActivity(props.overview.activity_status, statusDateFormatters);
});

/** The date the status names opens its meeting; a date from a check-in has none. */
const statusMeetingLink = computed(() => {
  if (isArchived.value) {
    return null;
  }

  const status = props.overview.activity_status;
  if (status?.next_meeting_at) {
    return props.upcomingMeeting
      ? {
          text: formatDate(status.next_meeting_at, { format: 'short' }),
          href: route('meetings.show', props.upcomingMeeting.id),
        }
      : null;
  }

  const lastMeeting = props.overview.recentMeetings[0];
  const showingLastMeeting = tracksPeriodicity.value
    ? Boolean(
        status?.last_meeting_at &&
        lastMeeting &&
        status.last_activity_type !== 'check_in' &&
        !status.active_check_in_until,
      )
    : untrackedRecord.value?.kind === 'last_meeting' &&
      Boolean(status?.last_meeting_at && lastMeeting);

  return showingLastMeeting && status?.last_meeting_at && lastMeeting
    ? {
        text: formatDate(status.last_meeting_at, { format: 'full' }),
        href: route('meetings.show', lastMeeting.id),
      }
    : null;
});

const scopeLabel = computed(() =>
  $t(`forms.options.governance_scope_${props.institution.governance_scope}`),
);

const recordFacts = computed<RecordFact[]>(() => [
  {
    key: 'visibility',
    size: 'short',
    label: $t('Posėdžiai'),
    icon: props.institution.has_public_meetings ? Globe : Lock,
    value: props.institution.has_public_meetings ? $t('Vieši posėdžiai') : $t('Nevieši posėdžiai'),
  },
  ...(props.institution.is_public === false && !isArchived.value
    ? [
        {
          key: 'public-page',
          size: 'short' as const,
          label: $t('forms.fields.public_page'),
          icon: EyeOff,
          value: $t('forms.fields.not_shown_publicly'),
        },
      ]
    : []),
  ...(props.institution.managers.length
    ? [{ key: 'managers', size: 'long' as const, label: $t('Koordinatoriai') }]
    : []),
]);

// --- Subscription (Sekti / Nebesekti) ---------------------------------------------------------

const isFollowed = ref(props.subscription?.is_followed ?? false);
const isDutyBased = computed(() => props.subscription?.is_duty_based ?? false);

const subscriptionState = computed(() => ({
  is_followed: isFollowed.value,
  is_duty_based: isDutyBased.value,
}));

const { toggleFollow: doToggleFollow } = useInstitutionSubscription();

const toggleFollow = async () => {
  if (isDutyBased.value) {
    return;
  }

  const next = await doToggleFollow(String(props.institution.id), subscriptionState.value, [
    'subscription',
  ]);
  isFollowed.value = next;
};

const canRecordActivity = computed(() => props.can.recordMeeting || props.can.reportActivity);
/** Recording is the work of the body's own people; whoever else may edit it comes to keep its record. */
const activityLeads = computed(() => canRecordActivity.value && (props.isOwn || !props.can.update));

const primaryAction = computed<ActionDescriptor | undefined>(() => {
  if (activityLeads.value) {
    return { key: 'activity', label: $t('action_window.report.title'), icon: CalendarIcon };
  }

  return props.can.update
    ? {
        key: 'edit',
        label: $t('common.edit'),
        icon: Edit3,
        href: route('institutions.edit', props.institution.id),
      }
    : undefined;
});

/** The other of the two, as an icon button. */
const secondaryAction = computed<'activity' | 'edit' | null>(() => {
  if (!props.can.update || !canRecordActivity.value) {
    return null;
  }

  return activityLeads.value ? 'edit' : 'activity';
});

/** By id, so it resolves whatever the institution's alias is (same as the old form's status link). */
const publicUrl = computed(() =>
  route('contacts.institution', {
    institution: props.institution.id,
    subdomain: resolveTenantSubdomain(props.institution.tenant?.id ?? undefined),
    lang: usePage().props.app?.locale || 'lt',
  }),
);

const overflowActions = computed<ActionDescriptor[]>(() => {
  const actions: ActionDescriptor[] = [];

  if (props.can.reportActivity) {
    actions.push({ key: 'check-in', group: 'work', label: $t('Pridėti pažymą'), icon: Clock });
  }

  if (props.can.askAboutActivity) {
    actions.push({
      key: 'ask-activity',
      group: 'work',
      label: $t('shell.actions.ask_activity.title'),
      icon: MailQuestion,
    });
  }

  if (!props.readOnly) {
    actions.push({
      key: 'timeline',
      group: 'view',
      label: $t('dutiables.timeline.open'),
      icon: CalendarRange,
    });
  }
  // An archived or hidden institution has no public page.
  if (!isArchived.value && props.institution.is_public !== false) {
    actions.push({
      key: 'public',
      group: 'view',
      label: $t('Atidaryti vusa.lt'),
      icon: ExternalLink,
      href: publicUrl.value,
      external: true,
    });
  }

  if (props.can.update) {
    actions.push({ key: 'archive', group: 'change', label: $t('archive.archive'), icon: Archive });
  }

  // A member hears about the institution through their seat, so following is not offered.
  if (props.subscription && !isDutyBased.value) {
    actions.push({
      key: 'follow',
      group: 'personal',
      label: isFollowed.value ? $t('Nebesekti') : $t('Sekti'),
      icon: isFollowed.value ? EyeOff : Eye,
    });
  }

  return actions;
});

const handleRecordAction = (key: string) => {
  switch (key) {
    case 'activity':
      openActivityWindow();
      break;
    case 'check-in':
      openCheckInModal();
      break;
    case 'ask-activity':
      actionWindow.open({
        flow: 'activity.request',
        institutions: [{ id: props.institution.id, name: props.institution.name }],
        lockActivityRequestInstitutions: true,
      });
      break;
    case 'timeline':
      router.visit(route('dutiables.timeline', { institution: props.institution.id }));
      break;
    case 'archive':
      archiveOpen.value = true;
      break;
    case 'follow':
      void toggleFollow();
      break;
  }
};

// --- Meeting window, check-ins and tasks ------------------------------------------------------

const actionWindow = useActionWindow();

const openMeetingWindow = (pendingItemId?: string) =>
  actionWindow.open({
    flow: 'meeting.create',
    pendingItemId,
    institution: {
      id: props.institution.id,
      name: props.institution.name,
      isInternal: props.institution.governance_scope === InstitutionScope.Vusa,
    },
  });

const openActivityWindow = () =>
  actionWindow.open({
    flow: 'institution.report',
    institution: {
      id: props.institution.id,
      name: props.institution.name,
      isInternal: props.institution.governance_scope === InstitutionScope.Vusa,
    },
  });

const showCheckInModal = ref(false);
const checkInRange = computed(() => getSuggestedCheckInRange(null));

const openCheckInModal = () => {
  showCheckInModal.value = true;
};

const taskManagerTasks = computed(() => props.tasks ?? []);

const showTaskDetail = ref(false);
const selectedDetailTask = ref<TaskDisplayData | null>(null);

const openTaskDetail = (task: TaskDisplayData) => {
  selectedDetailTask.value = task;
  showTaskDetail.value = true;
};

const closeTaskDetail = () => {
  showTaskDetail.value = false;
  selectedDetailTask.value = null;
};

// A periodicity task is always about this institution: record a meeting, or say there was none.
const reportFromDetail = () => {
  closeTaskDetail();
  openActivityWindow();
};

// --- Meetings tab -----------------------------------------------------------------------------

const meetingsAnchor = ref<HTMLElement | null>(null);
const meetingsSeen = ref(false);
useIntersectionObserver(meetingsAnchor, ([entry]) => {
  if (entry?.isIntersecting) {
    meetingsSeen.value = true;
  }
});

// --- Duties tab and the Priskirti sheet (O21) -------------------------------------------------

const sortedDuties = computed(() =>
  [...(props.duties ?? [])].sort((a, b) => (a.order || 0) - (b.order || 0)),
);

const {
  open: assignSheetOpen,
  loading: assignmentLoading,
  duty: sheetDuty,
  dutiable: sheetDutiable,
  user: sheetUser,
  assign: openAssignSheet,
  editTerm: openTermSheet,
} = useDutyAssignmentSheet({
  terms: () => props.assignmentTerms,
  needsManagement: () => props.management === undefined,
  needsPicker: () => props.assignmentPicker === undefined,
});
const sheetPicker = computed(() =>
  sheetDuty.value ? props.assignmentPicker?.[String(sheetDuty.value.id)] : null,
);
</script>
