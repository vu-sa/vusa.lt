<template>
  <RecordPage
    v-model:section="currentTab"
    section-query-key="tab"
    :title="meetingTitle"
    title-size="large"
    :entity-type="ModelEnum.MEETING"
    :eyebrow="meeting.type_label ?? undefined"
    :eyebrow-icon="meeting.type ? meetingTypeIcons[meeting.type] : undefined"
    :status="meetingStatus"
    :status-detail
    :facts="recordFacts"
    facts-density="compact"
    :sections="tabs"
    :primary-action
    :overflow-actions
    @action="handleRecordAction"
  >
    <template #eyebrow-action>
      <LiveUpdateMark :change :waiting />
    </template>

    <template #identity>
      <MeetingDatePlate
        :value="meeting.start_time"
        :time="meetingTime"
        :end-time="meetingEndTime"
        :navigation="recordNavigation"
      />
    </template>

    <template #title>
      <!-- On a phone the plate beside it already gives the date, and the name needs the room. -->
      <span :class="titleParts.institution && 'max-sm:sr-only'">{{ `${titleParts.before} ` }}</span>
      <Link
        v-if="titleParts.institution && !readOnly"
        :href="route('institutions.show', titleParts.institution.id)"
        :class="INSTITUTION_LINK_CLASS"
      >
        {{ titleParts.institution.name }}
      </Link>
      <template v-else-if="titleParts.institution">
        {{ titleParts.institution.name }}
      </template>
      {{ titleParts.after }}
    </template>

    <template v-if="soleInstitution && !soleInstitution.is_active" #subtitle>
      <StatusBadge :status="archivedStatus" voice="sentence" />
    </template>

    <template v-if="abilities.update && primaryAction?.key !== 'edit'" #actions>
      <Button
        variant="outline"
        size="icon-lg"
        voice="sentence"
        :aria-label="entityText('edit', 'meeting')"
        :title="entityText('edit', 'meeting')"
        data-testid="meeting-edit"
        @click="showMeetingModal = true"
      >
        <Edit class="size-4" aria-hidden="true" />
      </Button>
    </template>

    <template v-if="unconfirmedCount" #alert>
      <RecordAlert
        :icon="BadgeCheck"
        :title="$t('agenda_confirmation.alert_title')"
        data-testid="meeting-unconfirmed"
      >
        {{ $t('agenda_confirmation.alert_body') }}
        <template #actions>
          <Button
            :variant="onlyConfirmationsLeft ? 'brand' : 'outline'"
            voice="sentence"
            class="max-sm:w-full"
            :disabled="confirming"
            @click="showConfirmItems = true"
          >
            {{ confirmLabel }}
          </Button>
        </template>
      </RecordAlert>
    </template>

    <template #fact-institution>
      <span v-if="meeting.institutions.length" class="flex min-w-0 items-center gap-2">
        <component
          :is="institutionIcon"
          class="size-4 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
        <span class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
          <span
            v-for="institution in meeting.institutions"
            :key="institution.id"
            class="inline-flex min-w-0 flex-wrap items-center gap-1.5"
          >
            <InstitutionName
              :name="institution.name"
              :archived="institution.is_active === false"
              :href="readOnly ? undefined : route('institutions.show', institution.id)"
              :class="
                readOnly
                  ? undefined
                  : [
                      'relative before:absolute before:inset-x-0 before:-inset-y-3',
                      INSTITUTION_LINK_CLASS,
                    ]
              "
            />
          </span>
        </span>
      </span>
      <span v-else>{{ $t('Be institucijos') }}</span>
    </template>

    <template #fact-people>
      <LabelledUsersFact
        :label="$t('Atstovauja')"
        :popover-title="$t('Atstovai')"
        :users="representatives"
      />
    </template>

    <template #fact-visibility>
      <div class="flex items-center gap-2">
        <component
          :is="shownPublicly ? Eye : EyeOff"
          :class="[
            'size-4 shrink-0',
            shownPublicly ? 'text-status-success' : 'text-muted-foreground',
          ]"
          aria-hidden="true"
        />
        <a
          v-if="publicVisibility.url"
          :href="publicVisibility.url"
          target="_blank"
          rel="noopener noreferrer"
          class="relative inline-flex min-w-0 items-center gap-1.5 underline decoration-foreground/40 underline-offset-4 before:absolute before:inset-x-0 before:-inset-y-3 hover:decoration-foreground"
        >
          {{ meetingVisibilityLabel(publicVisibility) }}
          <ExternalLink class="size-3.5 shrink-0" aria-hidden="true" />
        </a>
        <span v-else class="min-w-0 text-muted-foreground">{{
          meetingVisibilityLabel(publicVisibility)
        }}</span>
        <button
          v-if="!readOnly"
          type="button"
          :class="[inlineIconButtonClass, '-my-1']"
          :aria-label="$t('meetings.visibility.trigger')"
          :title="$t('meetings.visibility.trigger')"
          data-testid="meeting-visibility-explain"
          @click="showVisibilityDialog = true"
        >
          <CircleHelp class="size-4" aria-hidden="true" />
        </button>
      </div>
      <MeetingPublicVisibilityDialog
        v-model:open="showVisibilityDialog"
        :mode="publicVisibility.mode"
      />
    </template>

    <template #agenda>
      <MeetingAgendaPanel
        :meeting
        :can-add="abilities.createAgendaItems"
        :can-reorder="abilities.reorderAgendaItems"
        :requires-student-perspective="!isInternalBody"
        :is-public="shownPublicly"
        :missing-actions="completion.missingActions"
        :changed-ids
        @add="openAgendaSheet"
      />
      <div v-if="fillActions.length" class="mt-6">
        <RecordNextActions layout="strip" only="additions" :fill="fillActions" />
      </div>
    </template>

    <template #documents>
      <WhenVisible v-if="!readOnly" :data="['documents', 'pendingDocuments']">
        <template #fallback>
          <div class="space-y-3">
            <Skeleton class="h-10 w-full" />
            <Skeleton class="h-24 w-full" />
          </div>
        </template>
        <MeetingDocumentsPanel
          :meeting-id="meeting.id"
          :documents="documents ?? []"
          :pending-documents
          :institution-ids
          :tenant-shortnames
          :can-link="abilities.linkDocuments"
          :can-pick="abilities.pickDocuments"
          :can-unlink="abilities.update"
        />
      </WhenVisible>
    </template>

    <template #files>
      <WhenVisible v-if="!readOnly" data="files">
        <template #fallback>
          <div class="space-y-3">
            <Skeleton class="h-10 w-full" />
            <Skeleton class="h-24 w-full" />
          </div>
        </template>
        <FileableFilesPanel
          :fileable="{ id: meeting.id, type: 'Meeting' }"
          :files
          :can-upload="canUploadFiles"
          :folder-url="meeting.sharepointFolderUrl"
          :can-delete="abilities.update"
          :primary-types="MEETING_PRIMARY_FILE_TYPES"
          :default-date="meeting.start_time"
        />
      </WhenVisible>
    </template>

    <template #tasks>
      <WhenVisible v-if="!readOnly" data="tasks">
        <template #fallback>
          <div class="space-y-3">
            <Skeleton class="h-10 w-full" />
            <Skeleton class="h-24 w-full" />
          </div>
        </template>
        <TaskManager
          :taskable="{ id: meeting.id, type: ModelEnum.MEETING }"
          :tasks="tasks ?? []"
          @open-task-detail="openTaskDetail"
        />
      </WhenVisible>
    </template>

    <template v-if="showActivity" #activity>
      <RecordActivity
        subject-type="meeting"
        :subject-id="meeting.id"
        commentable-type="meeting"
        :commentable-id="meeting.id"
        @cancel-empty="hideComments"
      />
    </template>

    <!-- Modals -->
    <MeetingForm v-model:open="showMeetingModal" :meeting />

    <AddAgendaItemsSheet
      v-model:open="showAgendaSheet"
      :meeting-id="meeting.id"
      :initial-mode="agendaSheetMode"
      :recent-agendas
      :pending="pendingAgendaItems"
      :initial-pending-id="requestedPendingId"
      :agenda-template-schemas="meeting.agenda_template_schemas"
    />

    <AttachMeetingInstitutionDialog
      v-model:open="showAddInstitutionDialog"
      :meeting-id="meeting.id"
      :attached-ids="institutionIds"
      :available-institutions="availableInstitutionsForAttach"
    />

    <ConfirmDialog
      v-model:open="showConfirmItems"
      :title="
        $tChoice('agenda_confirmation.all_title', unconfirmedCount, {
          count: String(unconfirmedCount),
        })
      "
      :description="$t('agenda_confirmation.all_body')"
      :confirm-label="$t('agenda_confirmation.confirm')"
      @confirm="confirmItems"
    >
      <ul class="max-h-60 divide-y divide-border overflow-y-auto border-y border-border text-sm">
        <li
          v-for="action in unconfirmedActions"
          :key="action.agenda_item_id"
          class="py-2 wrap-anywhere"
        >
          {{ action.title }}
        </li>
      </ul>
    </ConfirmDialog>

    <ConfirmDialog
      v-model:open="showDeleteDialog"
      v-bind="
        deleteDialog(
          meetingTitle,
          abilities?.discard
            ? { irreversible: true, note: $t('meetings.delete_notes.discard') }
            : { note: $t('meetings.delete_notes.tasks') },
        )
      "
      @confirm="handleMeetingDelete"
    />
    <AnnounceMeetingDialog
      v-if="isInternalBody"
      v-model:open="showAnnounceDialog"
      :meeting-id="meeting.id"
      :tenant-ids
    />

    <TaskDetailDialog
      v-if="selectedDetailTask"
      :open="showTaskDetail"
      :task="selectedDetailTask"
      @close="closeTaskDetail"
      @report="reportFromDetail"
    />
  </RecordPage>
</template>

<script setup lang="ts">
import { Link, router, WhenVisible } from '@inertiajs/vue3';
import {
  BadgeCheck,
  CalendarClock,
  CalendarPlus,
  CalendarX,
  CircleHelp,
  Copy,
  Edit,
  ExternalLink,
  Eye,
  EyeOff,
  Inbox,
  Link2,
  MessageSquare,
  Plus,
  Trash2,
} from '@lucide/vue';
import { useClipboard, useStorage } from '@vueuse/core';
import { getActiveLanguage, trans as $t, transChoice as $tChoice } from 'laravel-vue-i18n';
import { ref, computed, watch, onMounted, defineAsyncComponent } from 'vue';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import MeetingForm from '@/Components/AdminForms/MeetingForm.vue';
import LabelledUsersFact from '@/Components/Avatars/LabelledUsersFact.vue';
import { FileableFilesPanel, type DocumentFolderRow } from '@/Components/Files';
import InstitutionName from '@/Components/Institutions/InstitutionName.vue';
import LiveUpdateMark from '@/Components/Layouts/LiveUpdateMark.vue';
import RecordPage, {
  type RecordAction,
  type RecordFact,
} from '@/Components/Layouts/RecordPage.vue';
import AddAgendaItemsSheet, {
  type AddAgendaMode,
  type RecentAgenda,
} from '@/Components/Meetings/AddAgendaItemsSheet.vue';
import AnnounceMeetingDialog from '@/Components/Meetings/AnnounceMeetingDialog.vue';
import AttachMeetingInstitutionDialog from '@/Components/Meetings/AttachMeetingInstitutionDialog.vue';
import MeetingAgendaPanel from '@/Components/Meetings/MeetingAgendaPanel.vue';
import {
  isAgendaItemAction,
  isConfirmationAction,
  type MeetingMissingAction,
} from '@/Components/Meetings/meetingCompletion';
import MeetingDatePlate from '@/Components/Meetings/MeetingDatePlate.vue';
import MeetingDocumentsPanel from '@/Components/Meetings/MeetingDocumentsPanel.vue';
import {
  isShownPublicly,
  meetingVisibilityLabel,
  type MeetingPublicVisibility,
} from '@/Components/Meetings/meetingPublicVisibility';
import MeetingPublicVisibilityDialog from '@/Components/Meetings/MeetingPublicVisibilityDialog.vue';
import { meetingRecordTitleParts } from '@/Components/Meetings/meetingRecordTitle';
import { meetingTypeIcons } from '@/Components/Meetings/meetingTypeIcons';
import { RecordAlert, RecordNextActions, type RecordNextAction } from '@/Components/Patterns';
import ConfirmDialog from '@/Components/Patterns/ConfirmDialog.vue';
import StatusBadge from '@/Components/Patterns/StatusBadge.vue';
import { Button } from '@/Components/ui/button';
import { inlineIconButtonClass } from '@/Components/ui/control';
import { Skeleton } from '@/Components/ui/skeleton';
import { useLiveChanges } from '@/Composables/useLiveChanges';
import { useOptionalPanelProps } from '@/Composables/useOptionalPanelProps';
import { enterMeeting } from '@/Composables/useRecordTrail';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { useTaskActionDialogs } from '@/Composables/useTaskActionDialogs';
import { countIncompleteTasks } from '@/Composables/useTaskUrgency';
import { useToasts } from '@/Composables/useToasts';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { MEETING_PRIMARY_FILE_TYPES } from '@/Constants/fileTypes';
import { archivedStatus } from '@/Constants/statusIcons';
import { meetingCompletionStatuses } from '@/Constants/statusIcons';
import TaskManager from '@/Features/Admin/TaskManager/TaskManager.vue';
import { InstitutionScope, ModelEnum } from '@/Types/enums';
import type {
  AttachableMeetingInstitution,
  LinkedMeetingDocument,
  MeetingAbilities,
  MeetingCompletion,
  MeetingFile,
  MeetingInstitution,
  MeetingNavigation,
  MeetingRecord,
  MeetingRepresentative,
} from '@/Types/MeetingPage';
import type { PendingAgendaItems } from '@/Types/PendingAgendaItem';
import type { TaskRow } from '@/Types/TaskRow';
import { formatDateFact } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';
import { formatMeetingTimeOnly } from '@/Utils/MeetingDisplay';

const props = withDefaults(
  defineProps<{
    meeting: MeetingRecord;
    representatives: MeetingRepresentative[];
    availableInstitutionsForAttach?: AttachableMeetingInstitution[];
    governanceScope?: string;
    abilities: MeetingAbilities;
    completion: MeetingCompletion;
    publicVisibility: MeetingPublicVisibility;
    recordNavigation?: MeetingNavigation | null;
    tasks?: TaskRow[];
    documents?: LinkedMeetingDocument[];
    /** Unpublished SharePoint files this meeting could link. */
    pendingDocuments?: DocumentFolderRow[];
    recentAgendas?: RecentAgenda[] | null;
    /** Deferred; absent when no other body passes items on to this meeting's. */
    pendingAgendaItems?: PendingAgendaItems;
    files?: MeetingFile[];
    filesCount?: number;
    incompleteTasksCount: number;
    commentsCount?: number;
    /** A public meeting outside the user's reach: its agenda only (MeetingPolicy::viewSummary). */
    readOnly: boolean;
  }>(),
  {
    availableInstitutionsForAttach: undefined,
    governanceScope: undefined,
    abilities: () => ({
      update: false,
      delete: false,
      discard: false,
      createAgendaItems: false,
      reorderAgendaItems: false,
      attachInstitution: false,
      linkDocuments: false,
      pickDocuments: false,
    }),
    completion: () => ({ status: 'no_items', missingActions: [] }),
    publicVisibility: () => ({ mode: 'internal', url: null }),
    recordNavigation: undefined,
    tasks: undefined,
    documents: undefined,
    pendingDocuments: undefined,
    recentAgendas: undefined,
    pendingAgendaItems: undefined,
    files: undefined,
    filesCount: 0,
    commentsCount: 0,
  },
);

const { change, changedIds, waiting } = useLiveChanges(
  () => `records.meeting.${props.meeting.id}`,
  () =>
    [...props.meeting.agenda_items]
      .sort((a, b) => a.order - b.order)
      .map(({ order: _order, ...item }) => item),
);

const institutionIds = computed(
  () => props.meeting.institutions?.map((institution) => institution.id) ?? [],
);
const tenantIds = computed(() =>
  (props.meeting.institutions ?? [])
    .map((institution) => institution.tenant_id)
    .filter((id): id is number => typeof id === 'number'),
);
/** Names the documents picker also accepts, next to the meeting's own institutions. */
const tenantShortnames = computed(() => [
  ...new Set(
    (props.meeting.institutions ?? [])
      .map((institution) => institution.tenant?.shortname)
      .filter((name): name is string => typeof name === 'string'),
  ),
]);

/**
 * Nutarimai and protokolai are how VU SA's own bodies keep their record. VU/national bodies file
 * their paperwork through SharePoint on the meeting itself, so the tab would only be noise there.
 */
const isInternalBody = computed(() => props.governanceScope === InstitutionScope.Vusa);

/**
 * The calendar event standing for this meeting. Publishing it is what opens the agenda to the
 * public — see Meeting::isPubliclyVisible() on the backend.
 */
const calendarEvent = computed(() => props.meeting.has_calendar_event);

const TaskDetailDialog = defineAsyncComponent(
  () => import('@/Features/Admin/TaskManager/TaskDetailDialog.vue'),
);

const { showTaskDetail, selectedDetailTask, openTaskDetail, closeTaskDetail, reportFromDetail } =
  useTaskActionDialogs();

const showAnnounceDialog = ref(false);

const showVisibilityDialog = ref(false);

const openAnnounceDialog = () => {
  showAnnounceDialog.value = true;
};

const handleUnlinkCalendarEvent = () => {
  router.delete(route('meetings.calendarEvent.destroy', { meeting: props.meeting.id }), {
    preserveScroll: true,
    except: ['documents', 'tasks', 'pendingDocuments'],
  });
};

const shownPublicly = computed(() => isShownPublicly(props.publicVisibility));

const toMinutes = (time: string): number => {
  const [hour = 0, minute = 0] = time.split(/\D/).map(Number);

  return hour * 60 + minute;
};

const meetingTime = computed(() => formatMeetingTimeOnly(props.meeting));

/** Latest agenda item end time after the meeting's start, drawn visually on the clock plate. */
const meetingEndTime = computed(() => {
  if (!meetingTime.value) {
    return null;
  }

  const startMinutes = toMinutes(meetingTime.value);
  let latest: { label: string; minutes: number } | null = null;

  for (const item of props.meeting.agenda_items ?? []) {
    if ('end_time' in item && item.end_time) {
      const label = String(item.end_time).slice(0, 5);
      const minutes = toMinutes(label);
      if (minutes > startMinutes && (!latest || minutes > latest.minutes)) {
        latest = { label, minutes };
      }
    }
  }

  return latest?.label ?? null;
});

/** How near it is; the plate and the title give the date and the hour. */
const timeFact = computed(() => {
  const { isNear, relative } = formatDateFact(props.meeting.start_time, {
    locale: getActiveLanguage(),
  });

  return isNear ? relative : null;
});
const meetingStatus = computed(() =>
  props.completion.status === null ? undefined : meetingCompletionStatuses[props.completion.status],
);
// The folder needs an institution with a padalinys; without one there is nowhere to upload.
const canUploadFiles = computed(() => props.abilities.update && !!props.meeting.sharepointPath);

// Component state
const showMeetingModal = ref(false);
const showAgendaSheet = ref(false);
const agendaSheetMode = ref<AddAgendaMode>('lines');
const showDeleteDialog = ref(false);
/** The waiting item an institution's page sent the reader here to add (`?action=add&pending=`). */
const requestedPendingId = ref<string | null>(null);

const openAgendaSheet = (mode: AddAgendaMode) => {
  agendaSheetMode.value = mode;
  showAgendaSheet.value = true;
};

const tabs = computed(() => [
  // A filled agenda draws its own section header.
  {
    value: 'agenda',
    label: $t('Darbotvarkė'),
    count: props.meeting.agenda_items?.length,
    hideHeading: props.meeting.agenda_items.length > 0,
  },
  ...(props.readOnly ? [] : panelTabs.value),
]);

const panelTabs = computed(() => [
  ...(isInternalBody.value
    ? [{ value: 'documents', label: $t('Dokumentai'), count: props.documents?.length }]
    : []),
  {
    value: 'files',
    label: $t('Failai'),
    count: props.files === undefined ? props.filesCount : props.files.length,
  },
  // Outstanding only: a finished task is not something the reader still has to act on.
  {
    value: 'tasks',
    label: $t('Užduotys'),
    count:
      props.tasks === undefined ? props.incompleteTasksCount : countIncompleteTasks(props.tasks),
  },
]);

// Tab state with smart defaults (agenda is the landing tab)
// Guards the `?tab=` URL param.
const TAB_NAMES = computed(() => tabs.value.map((tab) => tab.value));
const storedTab = useStorage('show-meeting-tab', 'agenda');

// Check URL for tab parameter (priority over localStorage)
const getInitialTab = () => {
  if (typeof window !== 'undefined') {
    const params = new URLSearchParams(window.location.search);
    const urlTab = params.get('tab');
    if (urlTab && TAB_NAMES.value.includes(urlTab)) {
      return urlTab;
    }
  }
  return TAB_NAMES.value.includes(storedTab.value) ? storedTab.value : 'agenda';
};

const currentTab = ref(getInitialTab());

const { load: loadOptionalProps } = useOptionalPanelProps({
  keys: [
    'files',
    'tasks',
    'documents',
    'pendingDocuments',
    'availableInstitutionsForAttach',
  ] as const,
  isLoaded: (key) => props[key] !== undefined,
  alwaysExcept: ['recentAgendas'],
  disabled: () => props.readOnly,
  recordKey: () => props.meeting.id,
});

watch(currentTab, (newTab) => {
  storedTab.value = newTab;
});

/** The card shows no status word, so this reads on its own; the rows below mark which items are counted. */
const statusDetail = computed(() => {
  if (props.completion.status === 'complete') return $t('meetings.completion.agenda_complete');
  if (props.completion.status !== 'incomplete') return null;

  if (onlyConfirmationsLeft.value) {
    return $tChoice('agenda_confirmation.items_unconfirmed', unconfirmedCount.value, {
      count: String(unconfirmedCount.value),
    });
  }

  const incomplete = new Set(
    props.completion.missingActions
      .filter(isAgendaItemAction)
      .filter((action) => !isConfirmationAction(action))
      .map((action) => action.agenda_item_id),
  ).size;

  return incomplete
    ? $tChoice('meetings.completion.items_missing', incomplete, { count: String(incomplete) })
    : $t('meetings.completion.agenda_incomplete');
});

const soleInstitution = computed(() =>
  props.meeting.institutions.length === 1 ? props.meeting.institutions[0] : undefined,
);
const institutionIcon = getEntityTypeDefinition(ModelEnum.INSTITUTION)?.icon;

const recordFacts = computed<RecordFact[]>(() => [
  ...(timeFact.value
    ? [
        {
          key: 'time',
          size: 'short' as const,
          label: $t('Laikas'),
          icon: CalendarClock,
          value: timeFact.value,
        },
      ]
    : []),
  ...(props.representatives.length ? [{ key: 'people', label: $t('Atstovai') }] : []),
  // The title names and links a sole institution.
  ...(soleInstitution.value ? [] : [{ key: 'institution', label: $t('Institucija') }]),
  {
    key: 'visibility',
    label: $t('Matomumas'),
    plain: true,
    value: meetingVisibilityLabel(props.publicVisibility),
  },
]);

const unconfirmedActions = computed(() =>
  props.completion.missingActions.filter(isAgendaItemAction).filter(isConfirmationAction),
);
const unconfirmedCount = computed(() => unconfirmedActions.value.length);
const showConfirmItems = ref(false);
const onlyConfirmationsLeft = computed(
  () =>
    unconfirmedCount.value > 0 && unconfirmedCount.value === props.completion.missingActions.length,
);
const confirmLabel = computed(() => {
  return unconfirmedCount.value === 1
    ? $t('agenda_confirmation.confirm')
    : $t('agenda_confirmation.confirm_all', { count: String(unconfirmedCount.value) });
});

const confirming = ref(false);
const confirmItems = () => {
  if (confirming.value) return;
  confirming.value = true;
  router.post(
    route('meetings.agendaConfirmation.store', props.meeting.id),
    {},
    {
      preserveScroll: true,
      except: ['documents', 'pendingDocuments'],
      onFinish: () => {
        confirming.value = false;
      },
    },
  );
};

const primaryAction = computed<RecordAction | undefined>(() => {
  // The alert leads then, and editing stays the icon button.
  if (onlyConfirmationsLeft.value) return undefined;

  // The server lists only what this viewer may fill in.
  if (props.completion.missingActions.length) {
    return { key: 'complete', label: $t('Papildyti'), icon: Plus };
  }

  if (props.abilities.update) {
    return { key: 'edit', label: entityText('edit', 'meeting'), icon: Edit };
  }

  return undefined;
});

// Without comments the thread waits behind „Pridėti komentarą“, as on an agenda item.
const { showComments, revealComments, hideComments } = useRevealedComments(
  () => props.commentsCount,
);
const showActivity = computed(() => !props.readOnly && showComments.value);

watch(
  () => props.meeting.id,
  () => {
    hideComments();
  },
);

const fillActions = computed<RecordNextAction[]>(() => [
  ...(props.abilities.createAgendaItems && props.pendingAgendaItems?.items.length
    ? [
        {
          key: 'pending-agenda',
          label: `${$t('pending_agenda.choice')} · ${props.pendingAgendaItems.items.length}`,
          icon: Inbox,
          run: () => openAgendaSheet('lines'),
        },
      ]
    : []),
  ...(!props.readOnly && !showActivity.value
    ? [
        {
          key: 'comment',
          label: entityText('add', 'comment'),
          icon: getEntityTypeDefinition(ModelEnum.COMMENT)?.icon ?? MessageSquare,
          run: revealComments,
        },
      ]
    : []),
]);

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [];

  if (props.abilities.attachInstitution) {
    actions.push({
      key: 'attach-institution',
      group: 'work',
      label: entityText('add', 'institution'),
      icon: Link2,
    });
  }

  if (props.abilities.update && (props.meeting.institutions?.length ?? 0) > 1) {
    props.meeting.institutions?.forEach((institution) => {
      actions.push({
        key: `detach-institution:${institution.id}`,
        group: 'change',
        label: `${entityText('remove', 'institution')}: ${institution.name}`,
        icon: Link2,
        destructive: true,
      });
    });
  }

  if (props.abilities.update && isInternalBody.value && !calendarEvent.value) {
    actions.push({
      key: 'announce',
      group: 'work',
      label: $t('Paskelbti kalendoriuje'),
      icon: CalendarPlus,
    });
  } else if (props.abilities.update && calendarEvent.value) {
    actions.push({
      key: 'unlink-calendar',
      group: 'change',
      label: $t('Atsieti nuo kalendoriaus'),
      icon: CalendarX,
    });
  }

  actions.push({ key: 'copy-link', group: 'view', label: $t('common.copy_link'), icon: Copy });

  if (props.abilities.delete) {
    actions.push({
      key: 'delete',
      group: 'delete',
      role: 'delete',
      label: entityText('delete', 'meeting'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

onMounted(() => {
  const lastVisitedMeetingId = useStorage('last-visited-meeting-id', '');
  const params = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : null;
  const urlTab = params?.get('tab');
  const urlAction = params?.get('action');

  if (urlAction === 'edit' && props.abilities.update) {
    showMeetingModal.value = true;
    const url = new URL(window.location.href);
    url.searchParams.delete('action');
    window.history.replaceState(window.history.state, '', url.toString());
  }

  // Reset to the agenda tab for a freshly visited meeting (unless URL pins a tab)
  if (!urlTab && lastVisitedMeetingId.value !== props.meeting.id) {
    currentTab.value = 'agenda';
  }
  lastVisitedMeetingId.value = props.meeting.id;

  // Auto-open an agenda dialog when the caller asked for one (`?action=add`, or
  // `?action=add-bulk` from the action window's "paste the whole agenda" choice).
  if (urlAction === 'add' || urlAction === 'add-bulk') {
    currentTab.value = 'agenda';
    requestedPendingId.value = params?.get('pending') ?? null;
    setTimeout(() => {
      openAgendaSheet(urlAction === 'add-bulk' ? 'paste' : 'lines');
      if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        url.searchParams.delete('action');
        url.searchParams.delete('pending');
        window.history.replaceState({}, '', url.toString());
      }
    }, 100);
  }
});

// Computed values
const mainInstitution: MeetingInstitution | string =
  props.meeting.institutions?.[0] ?? 'Be institucijos';

const titleParts = computed(() => {
  const { before, institution, after } = meetingRecordTitleParts({
    ...props.meeting,
    noun: props.meeting.title_noun ?? $t('posėdis'),
    institution: soleInstitution.value?.name,
  });

  return {
    before,
    institution:
      soleInstitution.value && institution
        ? { id: soleInstitution.value.id, name: institution }
        : null,
    after,
  };
});

const meetingTitle = computed(() =>
  [titleParts.value.before, titleParts.value.institution?.name, titleParts.value.after]
    .filter(Boolean)
    .join(' '),
);

/** Underlined only: brand in a headline would compete with the primary action. */
const INSTITUTION_LINK_CLASS =
  'underline decoration-foreground/40 decoration-1 underline-offset-4 hover:decoration-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';

watch(
  () => props.meeting.id,
  () =>
    enterMeeting({
      ...props.meeting,
      institutions: props.meeting.institutions.map((institution) => ({
        id: institution.id,
        name: institution.name ?? '',
      })),
    }),
  { immediate: true },
);

// Joint meeting — institution management
const showAddInstitutionDialog = ref(false);
watch(showAddInstitutionDialog, (open) => {
  if (open) loadOptionalProps(['availableInstitutionsForAttach']);
});

const handleDetachInstitution = (institutionId: string) => {
  router.delete(
    route('meetings.institutions.detach', {
      meeting: props.meeting.id,
      institution: institutionId,
    }),
    {
      preserveScroll: true,
      except: ['documents'],
    },
  );
};

const handleMissingAction = (action: MeetingMissingAction) => {
  if (action.type === 'agenda_missing') {
    currentTab.value = 'agenda';
    openAgendaSheet('paste');
    return;
  }

  router.visit(
    route('agendaItems.edit', {
      agendaItem: action.agenda_item_id,
      mode: 'edit',
      focus: {
        agenda_item_type_missing: 'type',
        agenda_item_details_missing: 'details',
        agenda_item_vote_missing: 'votes',
        agenda_item_confirmation_missing: 'confirm',
      }[action.type],
    }),
  );
};

const toasts = useToasts();
const { copy: copyUrl } = useClipboard({ legacy: true });

const handleRecordAction = (action: string) => {
  if (action === 'complete') {
    const next = props.completion.missingActions.find((missing) => !isConfirmationAction(missing));
    if (next) handleMissingAction(next);
    return;
  }
  if (action === 'edit') {
    showMeetingModal.value = true;
    return;
  }
  if (action === 'attach-institution') {
    showAddInstitutionDialog.value = true;
    return;
  }
  if (action === 'announce') {
    openAnnounceDialog();
    return;
  }
  if (action === 'unlink-calendar') {
    handleUnlinkCalendarEvent();
    return;
  }
  if (action === 'copy-link') {
    void copyUrl(window.location.href).then(() => {
      toasts.success($t('common.link_copied'));
    });
    return;
  }
  if (action === 'delete') {
    showDeleteDialog.value = true;
    return;
  }
  if (action.startsWith('detach-institution:')) {
    handleDetachInstitution(action.slice('detach-institution:'.length));
  }
};

const deletingMeeting = ref(false);

const handleMeetingDelete = () => {
  if (deletingMeeting.value) return;
  deletingMeeting.value = true;

  const redirectTo =
    typeof mainInstitution === 'string'
      ? route('admin.dashboard')
      : route('institutions.show', mainInstitution.id);

  router.delete(route('meetings.destroy', props.meeting.id), {
    data: { redirect_to: redirectTo },
    onFinish: () => {
      deletingMeeting.value = false;
    },
  });
};
</script>
