<template>
  <RecordPage
    :history-subject="isRedacted ? undefined : { type: 'agendaItem', id: agendaItem.id }"
    :title="displayTitle"
    title-voice="sentence"
    :entity-type="ModelEnum.AGENDA_ITEM"
    :eyebrow="eyebrowLabel"
    :eyebrow-icon
    :eyebrow-class
    :status="statusShown ? status : undefined"
    facts-density="compact"
    :sections
    :next-actions
    :fill-actions
    actions-placement="content"
    :overflow-actions
    @action="handleRecordAction"
  >
    <template #identity>
      <AgendaItemPlate
        :position="currentPosition"
        :siblings="siblingAgendaItems"
        :current-id="agendaItem.id"
        :start-time="isRedacted ? null : form.start_time"
        :end-time="isRedacted ? null : form.end_time"
      />
    </template>

    <template v-if="!readOnly && !isRedacted" #eyebrow-action>
      <button
        v-if="canUpdate && form.type"
        type="button"
        :class="inlineIconButtonClass"
        :aria-label="$t('meetings.item.change_type')"
        :title="$t('meetings.item.change_type')"
        data-testid="agenda-item-change-type"
        @click="openTypeDialog"
      >
        <PenLine class="size-3.5" aria-hidden="true" />
      </button>
      <!-- Beside the eyebrow, where coming and going moves nothing under the reader's finger. -->
      <AgendaItemSaveStatus v-if="canUpdate" :status="saveStatus" @retry="saveThen(() => {})" />
      <LiveUpdateMark :change :waiting />
    </template>

    <template #subtitle>
      <span
        class="flex flex-wrap items-center gap-y-1 text-sm text-muted-foreground *:inline-flex *:items-center *:not-last:after:mx-2 *:not-last:after:content-['·']"
      >
        <span v-if="institutions.length" class="inline!" data-slot="agenda-item-institutions">
          <template v-for="(institution, index) in institutions" :key="institution.id">
            <span v-if="index > 0">, </span>
            <span v-if="readOnly" class="text-foreground">{{ institution.name }}</span>
            <Link
              v-else
              :href="route('institutions.show', institution.id)"
              :class="SUBTLE_LINK_CLASS"
            >
              {{ institution.name }}
            </Link>
          </template>
        </span>
        <span data-slot="agenda-item-meeting">
          <Link
            :href="route('meetings.show', meeting?.id ?? agendaItem.meeting_id)"
            :class="SUBTLE_LINK_CLASS"
          >
            {{ meetingLabel || $t('Posėdis') }}
          </Link>
        </span>
        <span v-if="!canUpdate">{{ $t('meetings.item.view_only') }}</span>
      </span>
    </template>

    <!-- Neutral on purpose: recording and confirming happen on the page, this opens the rest. -->
    <template v-if="canUpdate" #actions>
      <Button
        variant="outline"
        voice="sentence"
        data-testid="agenda-item-edit"
        @click="handleRecordAction('edit')"
      >
        <PenLine class="size-4" aria-hidden="true" />
        {{ $t('common.edit') }}
      </Button>
      <Button
        v-if="!isDesktop && !isRedacted"
        variant="outline"
        voice="sentence"
        @click="notesOpen = true"
      >
        <NotebookPen class="size-4" aria-hidden="true" />
        {{ $t('meetings.item.notes') }}
      </Button>
    </template>

    <template #item>
      <p
        v-if="isRedacted"
        class="text-sm text-muted-foreground"
        data-testid="agenda-item-private-placeholder"
      >
        {{ $t('meetings.privacy.placeholder') }}
      </p>
      <div v-else ref="itemContent" class="space-y-8 sm:space-y-10">
        <OverviewSection
          v-if="canUpdate && !form.type"
          id="agenda-item-type"
          variant="home"
          content-ruled
          :title="$t('meetings.item.type')"
          :icon="Shapes"
        >
          <AgendaItemTypeChoices
            :form
            :allowed-types="templateSchema?.types"
            @chosen="playTypeChoice"
          />
        </OverviewSection>

        <AgendaItemJourney
          v-if="hasJourney"
          :here="journeyHere"
          :handoff
          :confirmation
          :checks="confirmationChecks"
          :editable="canUpdate"
          :refused
          :shares-position
          :open-thread="requestedThread"
          :processing="confirming || (confirmationQueued && form.processing)"
          @confirm="confirmItem"
          @undo="undoConfirmation"
        />

        <AgendaItemBody
          :guard="reopen"
          :form
          :editable="canUpdate"
          :requires-student-perspective
          @manage-votes="votesSheetOpen = true"
          @unexpected-benefit="askForReason"
        />

        <AgendaItemPosition
          v-for="part in writtenParts"
          :id="`agenda-item-${part.key}`"
          :ref="(element) => setPart(part.key, element)"
          :key="part.key"
          :title="part.label"
          :icon="part.icon"
          :fields="part.fields"
          :values="part.values"
          :errors="part.errors"
          :audience="part.audience"
          :add-label="part.addLabel"
          :editable="canUpdate"
          :save-status
          :counted="part.counted"
          :guard="reopen"
          :data-testid="`agenda-item-part-${part.key}`"
          @change="part.write"
          @writing="writing = $event"
          @save="saveWritten"
        />

        <OverviewSection
          v-for="former in formerTexts"
          :id="`agenda-item-former-${former.key}`"
          :key="former.key"
          variant="home"
          :title="former.label"
          :icon="former.icon"
          data-related
          :data-testid="`agenda-item-former-${former.key}`"
        >
          <p class="max-w-prose text-sm leading-relaxed whitespace-pre-line text-foreground">
            {{ former.text }}
          </p>
        </OverviewSection>

        <OverviewSection
          v-if="problems.length"
          id="agenda-item-problems"
          variant="home"
          content-ruled
          :title="$t('Susijusios problemos')"
          :icon="problemIcon"
          data-related
          data-testid="agenda-item-problems"
        >
          <template v-if="canUpdate" #actions>
            <SectionHeaderAction
              :icon="Link2"
              :label="$t('Susieti problemą')"
              data-testid="agenda-item-link-problem"
              @click="problemSheetOpen = true"
            />
          </template>
          <ProblemSummaryList
            :problems
            :removable="canUpdate"
            frame="panel"
            @remove="unlinkProblem"
          />
        </OverviewSection>

        <AgendaItemGoalsPanel
          v-if="goalsExperiment && goalLinks?.goals.length"
          v-model:sheet-open="goalSheetOpen"
          data-related
          :agenda-item-id="agendaItem.id"
          :goal-links
        />

        <!-- What is missing is offered after what is there. -->
        <RecordNextActions layout="strip" only="additions" :fill="fillActions" />
      </div>
    </template>

    <template v-if="isDesktop" #aside>
      <div class="space-y-6">
        <AgendaItemAbout
          v-bind="about"
          @edit-visibility="openPrivacyEditor"
          @explain="showVisibilityDialog = true"
        />
        <div v-if="canUpdate" ref="desktopNotesTarget" />
      </div>
    </template>

    <template v-if="showActivity" #activity>
      <RecordActivity
        commentable-type="agendaItem"
        :commentable-id="agendaItem.id"
        @cancel-empty="hideComments"
      />
    </template>

    <div v-if="!isDesktop" class="mt-12">
      <AgendaItemAbout
        v-bind="about"
        @edit-visibility="openPrivacyEditor"
        @explain="showVisibilityDialog = true"
      />
    </div>

    <AgendaItemPublicVisibilityDialog
      v-if="!isRedacted"
      v-model:open="showVisibilityDialog"
      :mode="publicVisibility.mode"
      :is-private
    />

    <AgendaItemSheetForm
      v-if="canUpdate"
      v-model:open="sheetOpen"
      :created-at="agendaItem.created_at"
      :updated-at="agendaItem.updated_at"
      :focus-field="sheetFocusField"
      :form
      :save-then
      :guard="reopen"
      :default-start-time="defaultStartTimeFromPreviousItem()"
      :meeting-start-time
      :requires-student-perspective
      :is-public="meetingIsPublic"
      :can-delete="abilities.delete"
      :order="agendaItem.order"
      :template-schema="convertingSchema ?? templateSchema"
      @delete="deleteOpen = true"
    />

    <ProblemLinkSheet
      v-if="canUpdate"
      v-model:open="problemSheetOpen"
      :agenda-item-id="agendaItem.id"
      :linked-ids="problems.map((problem) => problem.id)"
      :except="['goalLinks']"
    />

    <!-- Goals pilot: the deferred fetch stays mounted while no goal is linked. -->
    <Deferred v-if="goalsExperiment && !isRedacted" data="goalLinks">
      <template #fallback>
        <span class="sr-only" />
      </template>
      <AgendaItemGoalsPanel
        v-if="goalLinks && !goalLinks.goals.length && goalLinks.options.length"
        v-model:sheet-open="goalSheetOpen"
        sheet-only
        :agenda-item-id="agendaItem.id"
        :goal-links
      />
    </Deferred>

    <AgendaItemTemplateDialog
      v-if="canUpdate"
      v-model:open="templateDialogOpen"
      :schemas="offeredSchemas"
      :selected="form.template"
      @change="changeTemplate"
    />

    <AgendaItemTypeDialog
      v-if="canUpdate"
      v-model:open="typeDialogOpen"
      :form
      :meeting
      :allowed-types="templateSchema?.types"
      @chosen="playTypeMotion(null)"
    />

    <AgendaItemVotesSheetForm
      v-if="canUpdate"
      v-model:open="votesSheetOpen"
      :created-at="agendaItem.created_at"
      :updated-at="agendaItem.updated_at"
      :form
      :save-then
      :guard="reopen"
    />

    <Sheet v-if="canUpdate && !isDesktop" v-model:open="notesOpen">
      <SheetContent side="bottom" class="h-[92dvh] max-h-[92dvh] overflow-y-auto p-0">
        <SheetHeader class="border-b border-border px-6 py-4">
          <SheetTitle>{{ $t('meetings.item.notes') }}</SheetTitle>
        </SheetHeader>
        <div ref="mobileNotesTarget" class="px-4 py-4" />
      </SheetContent>
    </Sheet>

    <div v-if="canUpdate && notesMounted" hidden>
      <Teleport :to="notesTarget ?? 'body'" :disabled="!notesTarget">
        <AgendaItemNotesSidebar :key="agendaItem.id" :agenda-item-id="agendaItem.id" />
      </Teleport>
    </div>

    <ConfirmDialog
      v-model:open="leaveTemplateOpen"
      :title="$t('agenda_templates.ui.change_title')"
      :description="
        $t(
          nextTemplate === null
            ? isPrivate
              ? 'agenda_templates.ui.to_plain_body'
              : 'agenda_templates.ui.to_plain_open_body'
            : isPrivate
              ? 'agenda_templates.ui.to_other_body'
              : 'agenda_templates.ui.to_other_open_body',
        )
      "
      :confirm-label="$t('agenda_templates.ui.change')"
      destructive
      @confirm="leaveTemplate"
    />

    <ConfirmDialog
      :open="reopening !== null"
      :title="$t('agenda_confirmation.reopen_title')"
      :description="$t('agenda_confirmation.reopen_body')"
      :confirm-label="$t('agenda_confirmation.reopen')"
      @update:open="
        (value) => {
          if (!value) reopening = null;
        }
      "
      @confirm="confirmReopening"
    />

    <UnsavedLeaveDialog :open="leaveBlocked" @stay="stay" @leave="leave" />

    <ConfirmDialog
      v-model:open="deleteOpen"
      v-bind="
        deleteDialog(displayTitle, {
          irreversible: true,
          note: $t('meetings.item.delete_description'),
        })
      "
      @confirm="deleteItem"
    />
  </RecordPage>
</template>

<script setup lang="ts">
import { Deferred, Link, router, useForm } from '@inertiajs/vue3';
import {
  CircleHelp,
  ClipboardList,
  Copy,
  FileText,
  Link2,
  ListChecks,
  MessageSquare,
  MessageSquareQuote,
  NotebookPen,
  PenLine,
  Shapes,
  Trash2,
} from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import {
  computed,
  defineAsyncComponent,
  nextTick,
  onMounted,
  provide,
  ref,
  useTemplateRef,
  watch,
  type Component,
  type ComponentPublicInstance,
} from 'vue';

import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import AgendaItemAbout from '@/Components/AgendaItems/AgendaItemAbout.vue';
import AgendaItemBody from '@/Components/AgendaItems/AgendaItemBody.vue';
import AgendaItemJourney, {
  type JourneyCheck,
} from '@/Components/AgendaItems/AgendaItemJourney.vue';
import AgendaItemPlate from '@/Components/AgendaItems/AgendaItemPlate.vue';
import AgendaItemPosition from '@/Components/AgendaItems/AgendaItemPosition.vue';
import AgendaItemSaveStatus from '@/Components/AgendaItems/AgendaItemSaveStatus.vue';
import AgendaItemSheetForm from '@/Components/AgendaItems/AgendaItemSheetForm.vue';
import AgendaItemTemplateDialog from '@/Components/AgendaItems/AgendaItemTemplateDialog.vue';
import {
  discussionField,
  positionField,
  type WrittenField,
} from '@/Components/AgendaItems/agendaItemTexts';
import AgendaItemTypeChoices from '@/Components/AgendaItems/AgendaItemTypeChoices.vue';
import AgendaItemTypeDialog from '@/Components/AgendaItems/AgendaItemTypeDialog.vue';
import { agendaItemTypeOptions } from '@/Components/AgendaItems/agendaItemTypes';
import AgendaItemVotesSheetForm from '@/Components/AgendaItems/AgendaItemVotesSheetForm.vue';
import {
  isTemplateFilled,
  suggestedTemplate,
  templateFieldGroups,
  type AgendaTemplateData,
  type AgendaTemplateSchema,
} from '@/Components/AgendaItems/agendaTemplates';
import { useJourneyDate } from '@/Components/AgendaItems/journey';
import UnsavedLeaveDialog from '@/Components/AgendaItems/UnsavedLeaveDialog.vue';
import LiveUpdateMark from '@/Components/Layouts/LiveUpdateMark.vue';
import RecordPage, {
  type RecordAction,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import AgendaItemPublicVisibilityDialog from '@/Components/Meetings/AgendaItemPublicVisibilityDialog.vue';
import type { AgendaItemMissingAction } from '@/Components/Meetings/meetingCompletion';
import {
  isShownPublicly,
  type MeetingPublicVisibility,
} from '@/Components/Meetings/meetingPublicVisibility';
import {
  ConfirmDialog,
  OverviewSection,
  RecordNextActions,
  SectionHeaderAction,
  type RecordNextAction,
} from '@/Components/Patterns';
import {
  createOverviewStatusRegistry,
  OVERVIEW_STATUS_KEY,
} from '@/Components/Patterns/overviewStatus';
import ProblemLinkSheet from '@/Components/Problems/ProblemLinkSheet.vue';
import ProblemSummaryList, {
  type ProblemSummary,
} from '@/Components/Problems/ProblemSummaryList.vue';
import { Button } from '@/Components/ui/button';
import { inlineIconButtonClass } from '@/Components/ui/control';
import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import {
  agendaItemFormData,
  createVote,
  useAgendaItemAutosave,
  type AgendaItemFormData,
} from '@/Composables/useAgendaItemAutosave';
import {
  getAgendaItemStatus,
  getOutcomeVotes,
  isVoteComplete,
} from '@/Composables/useAgendaItemStyling';
import { useAgendaItemTypeMotion } from '@/Composables/useAgendaItemTypeMotion';
import { useAtLeast } from '@/Composables/useAtLeast';
import { useLiveChanges } from '@/Composables/useLiveChanges';
import { enterAgendaItem } from '@/Composables/useRecordTrail';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { useSaveBeforeLeaving } from '@/Composables/useSaveBeforeLeaving';
import { useToasts } from '@/Composables/useToasts';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import {
  agendaHandoffStatuses,
  agendaItemStatuses,
  statusRoleParts,
} from '@/Constants/statusIcons';
import AgendaItemGoalsPanel from '@/Features/Admin/Goals/AgendaItemGoalsPanel.vue';
import type { LinkedGoal } from '@/Features/Admin/Goals/types';
import { ModelEnum } from '@/Types/enums';
import type { MeetingRepresentative } from '@/Types/MeetingPage';
import type { AgendaItemConfirmation, AgendaItemHandoff } from '@/Types/PendingAgendaItem';
import { formatDate, formatTime } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';
import { isEmailMeeting } from '@/Utils/MeetingDisplay';

// Yjs and the Reverb provider load with the notes, not with the page.
const AgendaItemNotesSidebar = defineAsyncComponent(
  () => import('@/Components/AgendaItems/AgendaItemNotesSidebar.vue'),
);

/**
 * `AgendaItemController::show()` sends `toFullArray()`, so the translatable fields arrive as
 * `{lt, en}` maps rather than the localized strings every other surface receives.
 */
type EditableAgendaItem = Omit<
  App.Entities.AgendaItem,
  | 'title'
  | 'description'
  | 'student_position'
  | 'public_title'
  | 'votes'
  | 'template'
  | 'template_data'
> & {
  template?: string | null;
  template_data?: AgendaTemplateData | null;
  template_schema?: AgendaTemplateSchema | null;
  title: unknown;
  description: unknown;
  student_position: unknown;
  public_title?: unknown;
  votes?: Array<Omit<App.Entities.Vote, 'title' | 'note'> & { title: unknown; note: unknown }>;
};

interface SiblingAgendaItem {
  id: string;
  title: string;
  type?: string | null;
  order: number;
  brought_by_students: boolean;
  main_vote?: unknown;
  comments_count?: number;
  has_notes?: boolean;
  start_time?: string | null;
  end_time?: string | null;
  /** What the item still lacks (MeetingCompletionService), or null when complete. */
  missing?: AgendaItemMissingAction | null;
}

const props = withDefaults(
  defineProps<{
    agendaItem: EditableAgendaItem;
    siblingAgendaItems: SiblingAgendaItem[];
    representatives?: MeetingRepresentative[];
    commentsCount?: number;
    publicVisibility?: MeetingPublicVisibility;
    abilities?: { update: boolean; delete: boolean };
    requiresStudentPerspective?: boolean;
    problems?: ProblemSummary[];
    /** A public meeting's item outside the user's reach: no notes or discussion (AgendaItemPolicy::viewSummary). */
    readOnly?: boolean;
    isRedacted?: boolean;
    meetingContext?: App.Entities.Meeting;
    /** Goals pilot: set only inside it, with `goalLinks` deferred. */
    goalsExperiment?: boolean;
    goalLinks?: { goals: LinkedGoal[]; options: LinkedGoal[] };
    /** The body's template, offered to turn a plain item into a templated one. */
    meetingAgendaTemplateSchemas?: AgendaTemplateSchema[];
    handoff?: AgendaItemHandoff | null;
    confirmation?: AgendaItemConfirmation | null;
  }>(),
  {
    representatives: () => [],
    commentsCount: undefined,
    abilities: () => ({ update: false, delete: false }),
    problems: () => [],
    publicVisibility: () => ({ mode: 'internal', url: null }),
    meetingContext: undefined,
    requiresStudentPerspective: true,
    meetingAgendaTemplateSchemas: () => [],
    handoff: null,
    confirmation: null,
  },
);

// Empty parts leave the content and offer themselves in the row under the facts.
provide(OVERVIEW_STATUS_KEY, createOverviewStatusRegistry());

/** Underlined only: brand in header context would compete with the primary action. */
const SUBTLE_LINK_CLASS =
  'relative u-link text-foreground before:absolute before:-inset-y-3 before:inset-x-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';
const isDesktop = useAtLeast('lg');
const canUpdate = computed(() => props.abilities.update);

const sheetOpen = ref(false);
const votesSheetOpen = ref(false);
const notesOpen = ref(false);
const desktopNotesTarget = useTemplateRef<HTMLElement>('desktopNotesTarget');
const mobileNotesTarget = useTemplateRef<HTMLElement>('mobileNotesTarget');
const notesTarget = computed(() =>
  isDesktop.value ? desktopNotesTarget.value : mobileNotesTarget.value,
);
const notesMounted = ref(false);
// Keep the Yjs document alive when the notes move between the sheet and sidebar.
watch(notesTarget, (target) => {
  if (target) notesMounted.value = true;
});
watch(isDesktop, (desktop) => {
  if (desktop) notesOpen.value = false;
});
const deleteOpen = ref(false);
const problemSheetOpen = ref(false);
const goalSheetOpen = ref(false);
const sheetFocusField = ref<
  'description' | 'student_position' | 'time' | 'privacy' | 'details' | null
>(null);
const problemIcon = getEntityTypeDefinition(ModelEnum.PROBLEM)?.icon;
const goalIcon = getEntityTypeDefinition(ModelEnum.GOAL)?.icon;
const commentIcon = getEntityTypeDefinition(ModelEnum.COMMENT)?.icon ?? MessageSquare;

const openPrivacyEditor = () => openSheet('privacy');
const openSheet = (field: typeof sheetFocusField.value = null) => {
  sheetFocusField.value = field;
  sheetOpen.value = true;
};
const convertingSchema = ref<AgendaTemplateSchema | null>(null);
let beforeConversion: Partial<AgendaItemFormData> = {};

watch(sheetOpen, (open) => {
  if (!open) {
    sheetFocusField.value = null;
    // The sheet writes into the live form before the server answers, so a refused conversion is undone here.
    if (convertingSchema.value && convertingSchema.value.key !== props.agendaItem.template) {
      Object.assign(form, beforeConversion);
      form.clearErrors();
    }
    convertingSchema.value = null;
  }
});

function unlinkProblem(problem: ProblemSummary): void {
  router.delete(route('agendaItems.problems.destroy', [props.agendaItem.id, problem.id]), {
    preserveScroll: true,
    except: ['goalLinks'],
  });
}

/**
 * Offered in the sheet while this item has no start time: the nearest preceding item's end
 * time. Only a suggestion — the plate keeps showing what is saved.
 */
const defaultStartTimeFromPreviousItem = (): string | null => {
  const previous = props.siblingAgendaItems
    .filter((item) => item.order < props.agendaItem.order && item.end_time)
    .sort((a, b) => b.order - a.order)[0];

  return previous?.end_time ? String(previous.end_time).slice(0, 5) : null;
};

const initialForm = agendaItemFormData(props.agendaItem);
// A template sets the type on creation, so the first vote is opened here as choosing the type would.
if (
  initialForm.template &&
  initialForm.type === 'voting' &&
  initialForm.votes.length === 0 &&
  props.abilities.update
) {
  initialForm.votes.push(createVote());
}
const form = useForm<AgendaItemFormData>(initialForm);

/** A text is still being written: a save at every short pause would fill the history. */
const writing = ref(false);
// A tap is a whole answer, so it saves quickly; the sheet saves on its own button.
const { saveStatus, saveThen, sendNow, hasPending, adoptServer } = useAgendaItemAutosave(
  form,
  props.agendaItem.id,
  () => (writing.value ? 2000 : 700),
  ['goalLinks'],
);

const { change, waiting } = useLiveChanges(() => `records.agendaItem.${props.agendaItem.id}`);
// A save in flight brings the newest item back itself.
watch([() => props.agendaItem, () => form.processing], ([item, processing]) => {
  if (!processing) adoptServer(item);
});

/** What the item may use: the body's templates, and its own even after the body's type drops it. */
const offeredSchemas = computed<AgendaTemplateSchema[]>(() => {
  const own = props.agendaItem.template_schema;
  return own && !props.meetingAgendaTemplateSchemas.some((schema) => schema.key === own.key)
    ? [own, ...props.meetingAgendaTemplateSchemas]
    : props.meetingAgendaTemplateSchemas;
});
const templateSchema = computed<AgendaTemplateSchema | null>(
  () => offeredSchemas.value.find((schema) => schema.key === form.template) ?? null,
);
const alwaysPrivate = computed(() => templateSchema.value?.always_private ?? false);
const isTemplated = computed(() => templateSchema.value !== null);
const isPrivate = computed(() => alwaysPrivate.value || form.is_private);
const templateFilled = computed(
  () => !templateSchema.value || isTemplateFilled(templateSchema.value, form.template_data),
);
const templateGroups = computed(() =>
  templateSchema.value ? templateFieldGroups(templateSchema.value) : null,
);
const replacesField = (field: string) => templateSchema.value?.replaces.includes(field) ?? false;
const missingDetails = computed(() =>
  (templateGroups.value?.identity ?? [])
    .filter((field) => field.required && !form.template_data?.[field.key]?.trim())
    .map((field) => field.label)
    .join(', '),
);
// Voting against or abstaining is what the coordinator most needs explained.
const reasoningExpected = computed(() => {
  const vote = form.votes.find((candidate) => candidate.is_main) ?? form.votes[0];
  return vote?.student_vote === 'negative' || vote?.student_vote === 'neutral';
});

const audience = computed(() =>
  $t(shownPublicly.value ? 'meetings.record.visible_public' : 'meetings.privacy.internal_only'),
);
const formErrors = computed(() => form.errors as Partial<Record<string, string>>);

interface WrittenPart {
  key: string;
  label: string;
  icon: Component;
  fields: WrittenField[];
  addLabel: string;
  counted?: boolean;
  /** The item's own text, not one of its template's. */
  ordinary?: boolean;
  values: AgendaTemplateData;
  errors: Partial<Record<string, string>>;
  audience?: string;
  write: (key: string, value: string | null) => void;
}

/** The language each text is written in here: English only where that is all there is. Fixed, or clearing the text would switch it. */
const writtenLocale = {
  description: !form.description.lt && form.description.en ? 'en' : 'lt',
  student_position: !form.student_position.lt && form.student_position.en ? 'en' : 'lt',
} as const;
const ordinaryPart = (
  key: string,
  field: 'description' | 'student_position',
  icon: Component,
  addLabel: string,
  definition: WrittenField,
): WrittenPart => {
  const locale = writtenLocale[field];

  return {
    key,
    label: definition.label,
    icon,
    addLabel,
    ordinary: true,
    fields: [definition],
    values: { [field]: canUpdate.value ? form[field][locale] : form[field].lt || form[field].en },
    errors: { [field]: formErrors.value[`${field}.${locale}`] },
    audience: audience.value,
    write: (_, value) => {
      form[field] = { ...form[field], [locale]: value ?? '' };
    },
  };
};

/** What is written on the page itself: how it was discussed, then the students' position or the template's texts. */
const writtenParts = computed<WrittenPart[]>(() => {
  const values = form.template_data ?? {};
  const context = {
    meeting: meeting.value,
    shownPublicly: shownPublicly.value,
    requiresStudentPerspective: props.requiresStudentPerspective,
  };
  const parts: WrittenPart[] = (templateGroups.value?.groups ?? []).map(({ key, fields }) => ({
    key,
    addLabel: $t('agenda_templates.ui.write'),
    label: $t(`agenda_templates.groups.${key}`),
    icon: key === 'student_position' ? MessageSquareQuote : FileText,
    fields:
      key === 'student_position' &&
      reasoningExpected.value &&
      !fields.some((field) => values[field.key]?.trim())
        ? fields.map((field, index): WrittenField =>
            index === 0 ? { ...field, reminder: $t('agenda_templates.ui.reasoning_hint') } : field,
          )
        : fields,
    counted: fields.length > 1,
    values,
    audience: audience.value,
    errors: Object.fromEntries(
      fields.map((field) => [field.key, formErrors.value[`template_data.${field.key}`]]),
    ),
    write: (field, value) => {
      form.template_data = { ...form.template_data, [field]: value };
    },
  }));

  if (props.requiresStudentPerspective && !replacesField('student_position')) {
    parts.unshift(
      ordinaryPart(
        'student_position',
        'student_position',
        MessageSquareQuote,
        $t('meetings.item.student_position_add'),
        positionField({
          ...context,
          voted: isVoting.value && form.votes.some((vote) => vote.student_vote),
          reasoningExpected: reasoningExpected.value,
        }),
      ),
    );
  }
  if (!replacesField('description')) {
    parts.unshift(
      ordinaryPart(
        'discussion',
        'description',
        FileText,
        $t('meetings.item.description_add'),
        discussionField(context),
      ),
    );
  }

  const isWritten = (part: WrittenPart) =>
    part.fields.some((field) => part.values[field.key]?.trim());
  // Until the type is chosen there is one thing to do, and a break has nothing to write about.
  const invites = canUpdate.value && form.type !== null && form.type !== 'break';
  // A reader is not told a text is missing: they may just not be given it.
  const shown = invites ? parts : parts.filter(isWritten);
  const [discussion, position] = ['discussion', 'student_position'].map((key) =>
    shown.find((part) => part.key === key && part.ordinary),
  );
  if (!discussion || !position) return shown;

  // Two short texts about one discussion read as one section.
  return [
    {
      ...discussion,
      label: $t('meetings.item.discussion'),
      fields: [...discussion.fields, ...position.fields],
      values: { ...discussion.values, ...position.values },
      errors: { ...discussion.errors, ...position.errors },
      write: (key, value) => (key === 'student_position' ? position : discussion).write(key, value),
    },
    ...shown.filter((part) => part !== discussion && part !== position),
  ];
});
/** Where the students' view is written: a template's own section, or one row beside the discussion. */
const position = computed(() => {
  const part = writtenParts.value.find(
    ({ key, fields }) =>
      key === 'student_position' || fields.some((field) => field.key === 'student_position'),
  );
  if (!part) return null;
  const fields =
    part.key === 'student_position'
      ? part.fields
      : part.fields.filter((field) => field.key === 'student_position');

  return { part, written: fields.filter((field) => part.values[field.key]?.trim()) };
});

const partSections = new Map<string, InstanceType<typeof AgendaItemPosition>>();
const setPart = (key: string, element: Element | ComponentPublicInstance | null) => {
  if (element) partSections.set(key, element as InstanceType<typeof AgendaItemPosition>);
  else partSections.delete(key);
};
const writePart = (key: string, field?: string) => partSections.get(key)?.write(field);
const saveWritten = async () => {
  // Inertia notices the change through a watcher.
  await nextTick();
  saveThen(() => {});
};

/** The read view is Lithuanian, falling back to English; a templated title is built by the server on save. */
const displayTitle = computed(() => {
  const saved = props.agendaItem.title as { lt?: string; en?: string };

  return isTemplated.value && props.agendaItem.template
    ? saved.lt || saved.en || ''
    : form.title.lt || form.title.en;
});
const descriptionText = computed(() => form.description.lt || form.description.en);
const studentPositionText = computed(() => form.student_position.lt || form.student_position.en);

/** Text written before the item took a template that has its own fields for it; only its editors are shown it. */
const formerTexts = computed(() =>
  canUpdate.value
    ? [
        {
          key: 'description',
          label: $t('agenda_templates.ui.former_description'),
          icon: FileText,
          text: descriptionText.value,
        },
        {
          key: 'student_position',
          label: $t('agenda_templates.ui.former_student_position'),
          icon: MessageSquareQuote,
          text: studentPositionText.value,
        },
      ].filter(({ key, text }) => replacesField(key) && text)
    : [],
);

const sections: RecordPageSection[] = [
  { value: 'item', label: $t('meetings.item.tab_item'), hideHeading: true },
];

const isVoting = computed(() => form.type === 'voting');

const status = computed(
  () =>
    agendaItemStatuses[
      getAgendaItemStatus(
        {
          id: props.agendaItem.id,
          type: form.type,
          votes: form.votes.map((vote) => ({ ...vote, id: vote.id ?? undefined })),
        },
        props.requiresStudentPerspective,
      )
    ],
);

/** The journey already names the missing result, so an editor is not told twice. */
const statusShown = computed(
  () =>
    !props.isRedacted &&
    isVoting.value &&
    !(
      canUpdate.value &&
      hasJourney.value &&
      !props.confirmation?.confirmed_at &&
      status.value === agendaItemStatuses.no_vote &&
      templateSchema.value
    ),
);

const eyebrowLabel = computed(() => {
  if (props.isRedacted) return undefined;

  return isVoting.value ? $t('Klausimas su balsavimu') : $t(status.value.label);
});

const typeOptions = agendaItemTypeOptions();
const eyebrowIcon = computed<Component | undefined>(() => {
  if (props.isRedacted) return undefined;

  return typeOptions.find((option) => option.value === form.type)?.icon ?? CircleHelp;
});

const eyebrowClass = computed(() => {
  if (props.isRedacted) return 'text-muted-foreground';
  if (isVoting.value) return 'text-brand';

  return statusRoleParts[status.value.role].text;
});

const meeting = computed(
  () => (props.meetingContext ?? props.agendaItem.meeting) as App.Entities.Meeting | undefined,
);
const showVisibilityDialog = ref(false);
const meetingIsPublic = computed(() => isShownPublicly(props.publicVisibility));
const shownPublicly = computed(
  () => !props.isRedacted && !isPrivate.value && meetingIsPublic.value,
);
// An email meeting's time is only a placeholder, so it would anchor the time suggestions nowhere useful.
const meetingStartTime = computed(() => {
  if (!meeting.value?.start_time || isEmailMeeting(meeting.value)) {
    return null;
  }

  return formatTime(meeting.value.start_time) || null;
});
const institutions = computed(() => meeting.value?.institutions ?? []);

const meetingLabel = computed(() =>
  meeting.value?.start_time
    ? formatDate(meeting.value.start_time, { format: 'full', locale: getActiveLanguage() })
    : (meeting.value?.title ?? ''),
);

const currentIndex = computed(() =>
  props.siblingAgendaItems.findIndex((item) => item.id === props.agendaItem.id),
);
const currentPosition = computed(() =>
  currentIndex.value >= 0 ? currentIndex.value + 1 : props.agendaItem.order,
);

const resolvedCommentsCount = computed(
  () =>
    props.commentsCount ??
    props.siblingAgendaItems.find((item) => item.id === props.agendaItem.id)?.comments_count ??
    0,
);
const { showComments, revealComments, hideComments } = useRevealedComments(resolvedCommentsCount);
const showActivity = computed(() => !props.readOnly && !props.isRedacted && showComments.value);

watch(
  () => props.agendaItem.id,
  () => {
    hideComments();
    enterAgendaItem(
      { id: props.agendaItem.id, title: displayTitle.value },
      currentPosition.value,
      meeting.value,
    );
  },
  { immediate: true },
);

const about = computed(() => ({
  representatives: props.isRedacted ? [] : props.representatives,
  raisedByStudents: !props.isRedacted && form.brought_by_students,
  visibility: props.publicVisibility,
  shownPublicly: shownPublicly.value,
  internalOnly: Boolean(props.isRedacted) || isPrivate.value,
  editable: canUpdate.value && !alwaysPrivate.value,
  explained: !props.isRedacted,
}));

const requestedFocus =
  typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('focus') : null;

/** The conversation with another institution a notification points at. */
const requestedThread =
  typeof window !== 'undefined'
    ? Number(new URLSearchParams(window.location.search).get('thread')) || null
    : null;

// The meeting's completion checklist links here with `?focus=type` to ask for a missing type.
const typeDialogOpen = ref(canUpdate.value && requestedFocus === 'type');

const reopening = ref<(() => void) | null>(null);
/** An edit that takes the confirmation back hides the item from the next institution, so it is asked first. */
const reopen = (change: () => void) => {
  if (props.confirmation?.confirmed_at) reopening.value = change;
  else change();
};
const confirmReopening = () => {
  const change = reopening.value;
  reopening.value = null;
  change?.();
};

const itemContent = useTemplateRef<HTMLElement>('itemContent');
const eyebrow = () => document.querySelector<HTMLElement>('[data-slot="record-eyebrow"]');
const firstVoteButton = () =>
  document.querySelector<HTMLElement>('#agenda-item-votes [data-row] [aria-pressed]');
const playTypeMotion = useAgendaItemTypeMotion(() => itemContent.value, eyebrow);
/** The tapped button is gone afterwards, so focus goes to the next thing to do. */
const playTypeChoice = (button: HTMLElement) =>
  playTypeMotion(
    button,
    () => firstVoteButton() ?? eyebrow()?.querySelector<HTMLElement>('button'),
  );

const openTypeDialog = () =>
  reopen(() => {
    typeDialogOpen.value = true;
  });

const confirming = ref(false);
const confirmationQueued = ref(false);
watch(
  () => form.processing,
  (processing) => {
    if (!processing) {
      confirmationQueued.value = false;
    }
  },
);
const confirmationVisit = {
  preserveScroll: true,
  except: ['goalLinks'],
  onFinish: () => {
    confirming.value = false;
  },
};

// A late autosave would remove the confirmation, so a pending tap is saved first.
const saveThenVisit = (visit: () => void) => {
  confirmationQueued.value = true;
  saveThen(() => {
    confirming.value = true;
    visit();
  });
};
const confirmItem = () =>
  saveThenVisit(() =>
    router.post(
      route('agendaItems.confirmation.store', props.agendaItem.id),
      {},
      confirmationVisit,
    ),
  );
const undoConfirmation = () =>
  saveThenVisit(() =>
    router.delete(
      route('agendaItems.confirmation.destroy', props.agendaItem.id),
      confirmationVisit,
    ),
  );

const scrollTo = (id: string) =>
  document.getElementById(id)?.scrollIntoView?.({ behavior: 'smooth', block: 'center' });
const goToVotes = () => {
  scrollTo('agenda-item-votes');
  firstVoteButton()?.focus({ preventScroll: true });
};
const confirmationChecks = computed<JourneyCheck[]>(() => {
  if (!templateSchema.value) return [];
  const outcomeVotes = getOutcomeVotes({
    id: props.agendaItem.id,
    votes: form.votes.map(({ is_main, decision, student_vote, student_benefit }) => ({
      is_main,
      decision,
      student_vote,
      student_benefit,
    })),
  });

  return [
    {
      key: 'details',
      label: missingDetails.value,
      done: templateFilled.value,
      run: () => openSheet('details'),
    },
    ...(form.type
      ? []
      : [
          {
            key: 'type',
            label: $t('agenda_confirmation.check_type'),
            done: false,
            run: () => scrollTo('agenda-item-type'),
          },
        ]),
    ...(isVoting.value
      ? [
          {
            key: 'votes',
            label: $t('agenda_confirmation.check_votes'),
            done:
              outcomeVotes.length > 0 &&
              outcomeVotes.every((vote) => isVoteComplete(vote, props.requiresStudentPerspective)),
            run: goToVotes,
          },
        ]
      : []),
    ...writtenParts.value.map(({ key, label, fields, values }) => {
      const written = fields.filter((field) => values[field.key]?.trim()).length;

      return {
        key,
        label: fields.length > 1 ? `${label} ${written} / ${fields.length}` : label,
        done: written === fields.length,
        optional: true,
        run: () => writePart(key),
      };
    }),
  ];
});

const readyToConfirm = computed(
  () =>
    !props.isRedacted &&
    canUpdate.value &&
    Boolean(props.confirmation?.ready && !props.confirmation.confirmed_at),
);
/** Read from the form, so a tap answers before it is saved. */
const refused = computed(() =>
  getOutcomeVotes({
    id: props.agendaItem.id,
    votes: form.votes.map(({ is_main, decision }) => ({ is_main, decision })),
  }).some(({ decision }) => decision && decision !== 'positive'),
);
const sharesPosition = computed(() =>
  Boolean(position.value?.written.some((field) => field.shared || !form.template)),
);

const hasJourney = computed(
  () =>
    Boolean(props.confirmation && (props.confirmation.confirmed_at || canUpdate.value)) ||
    Boolean(props.handoff?.from || props.handoff?.to.length),
);
const journeyDate = useJourneyDate();
const journeyHere = computed(() => {
  const { confirmation } = props;
  const institution = institutions.value.map(({ name }) => name).join(', ');
  const members = props.handoff?.here ?? [];
  if (confirmation && !confirmation.confirmed_at)
    return { institution, members, status: agendaHandoffStatuses.unconfirmed };

  const decisions = getOutcomeVotes({
    id: props.agendaItem.id,
    votes: form.votes.map(({ is_main, decision }) => ({ is_main, decision })),
  }).map(({ decision }) => decision);
  const [first] = decisions;
  const decided =
    decisions.every((decision) => decision === first) && first
      ? {
          positive: agendaItemStatuses.decision_positive,
          negative: agendaItemStatuses.decision_negative,
          neutral: agendaItemStatuses.neutral_decided,
        }[first]
      : agendaItemStatuses.mixed;

  return {
    institution,
    members,
    status: decisions.length && decisions.every(Boolean) ? decided : undefined,
    detail: confirmation?.confirmed_at
      ? $t('agenda_confirmation.confirmed_by', {
          name: confirmation.confirmed_by ?? '',
          date: journeyDate(confirmation.confirmed_at),
        })
      : null,
  };
});

const suggestedSchema = computed(() =>
  canUpdate.value && !form.template && form.type !== 'break'
    ? suggestedTemplate(offeredSchemas.value, form.title.lt ?? '')
    : null,
);

const nextActions = computed<RecordNextAction[]>(() => [
  ...(suggestedSchema.value
    ? [
        {
          key: 'use-template',
          label: $t('agenda_templates.ui.use', { template: suggestedSchema.value.label }),
          icon: ClipboardList,
          run: () => {
            if (suggestedSchema.value) startConversion(suggestedSchema.value.key);
          },
        },
      ]
    : []),
  ...(canUpdate.value && !templateFilled.value && !hasJourney.value
    ? [
        {
          key: 'fill-details',
          label: $t('agenda_confirmation.fill_details', { fields: missingDetails.value }),
          icon: ListChecks,
          attention: true,
          run: () => openSheet('details'),
        },
      ]
    : []),
]);

const fillActions = computed<RecordNextAction[]>(() => {
  if (props.isRedacted) return [];

  return [
    ...(canUpdate.value && !props.problems.length
      ? [
          {
            key: 'problem',
            label: $t('Susieti problemą'),
            icon: problemIcon,
            run: () => {
              problemSheetOpen.value = true;
            },
          },
        ]
      : []),
    ...(props.goalsExperiment &&
    props.goalLinks &&
    !props.goalLinks.goals.length &&
    props.goalLinks.options.length
      ? [
          {
            key: 'goal',
            label: $t('goals.agenda_item.link'),
            icon: goalIcon,
            run: () => {
              goalSheetOpen.value = true;
            },
          },
        ]
      : []),
    ...(!props.readOnly && !showActivity.value
      ? [
          {
            key: 'comment',
            label: entityText('add', 'comment'),
            icon: commentIcon,
            run: revealComments,
          },
        ]
      : []),
  ];
});

const overflowActions = computed<RecordAction[]>(() => [
  ...(canUpdate.value && offeredSchemas.value.length > 0
    ? [
        {
          key: 'change-template',
          group: 'change' as const,
          label: $t('agenda_templates.ui.change'),
          icon: ClipboardList,
        },
      ]
    : []),
  { key: 'copy-link', group: 'view' as const, label: $t('common.copy_link'), icon: Copy },
  ...(props.abilities.delete
    ? [
        {
          key: 'delete',
          group: 'delete' as const,
          role: 'delete' as const,
          label: $t('meetings.item.delete'),
          icon: Trash2,
          destructive: true,
        },
      ]
    : []),
]);

const toasts = useToasts();
const { copy: copyUrl } = useClipboard({ legacy: true });

const askForReason = () => {
  const target = position.value;
  if (!target || target.written.length) return;

  toasts.showToast('info', $t('voting.unexpected_benefit.saved'), {
    description: $t('voting.unexpected_benefit.explain'),
    duration: 10_000,
    action: {
      label: $t('voting.unexpected_benefit.write'),
      onClick: () => writePart(target.part.key, 'student_position'),
    },
  });
};

const handleRecordAction = (action: string) => {
  if (action === 'edit') {
    sheetOpen.value = true;
  } else if (action === 'copy-link') {
    void copyUrl(window.location.href).then(() => {
      toasts.success($t('common.link_copied'));
    });
  } else if (action === 'delete') {
    deleteOpen.value = true;
  } else if (action === 'change-template') {
    templateDialogOpen.value = true;
  }
};

const templateDialogOpen = ref(false);
const leaveTemplateOpen = ref(false);
const nextTemplate = ref<string | null>(null);

const startConversion = (template: string) => {
  // The sheet commits the template with its first save; cancelling leaves the item as it was.
  beforeConversion = JSON.parse(JSON.stringify(form.data())) as AgendaItemFormData;
  convertingSchema.value = offeredSchemas.value.find((schema) => schema.key === template) ?? null;
  openSheet('details');
};

const changeTemplate = (template: string | null) => {
  if (form.template) {
    nextTemplate.value = template;
    leaveTemplateOpen.value = true;
  } else if (template) {
    startConversion(template);
  }
};

const leaveTemplate = async () => {
  if (nextTemplate.value) {
    leaveTemplateOpen.value = false;
    startConversion(nextTemplate.value);
    return;
  }

  form.template = null;
  form.template_data = null;
  // Inertia recalculates isDirty through a watcher before saveThen decides whether to submit.
  await nextTick();
  saveThen(() => {
    leaveTemplateOpen.value = false;
  });
};

const deleteItem = () => {
  router.delete(route('agendaItems.destroy', props.agendaItem.id));
};

const {
  blocked: leaveBlocked,
  leave,
  stay,
} = useSaveBeforeLeaving(() => (canUpdate.value ? [{ hasPending, saveThen, sendNow }] : []));

/** Parts that used to sit under a Kontekstas tab; sent links still name it. */
const RELATED_TARGETS: Record<string, string> = {
  problems: 'agenda-item-problems',
  goals: 'agenda-item-goals',
};
const RELATED_IDS = ['agenda-item-former-', 'agenda-item-problems', 'agenda-item-goals'];
const pendingTarget = ref<string | null>(null);
const showPendingTarget = async () => {
  await nextTick();
  const element = pendingTarget.value && document.querySelector(pendingTarget.value);
  if (element) {
    element.scrollIntoView?.({ block: 'center' });
    pendingTarget.value = null;
  }
};
// Goals arrive after the page.
watch(() => props.goalLinks, showPendingTarget);

onMounted(() => {
  const url = new URL(window.location.href);
  if (url.searchParams.get('action') === 'edit' && canUpdate.value) {
    handleRecordAction('edit');
    url.searchParams.delete('action');
    window.history.replaceState(window.history.state, '', url.toString());
  }

  if (requestedFocus === 'details' && canUpdate.value && !templateFilled.value) {
    openSheet('details');
    return;
  }

  const itemFocusTarget = {
    votes: 'agenda-item-votes',
    confirm: 'agenda-item-journey',
    handoff: 'agenda-item-journey',
  }[requestedFocus ?? ''];
  if (itemFocusTarget) {
    pendingTarget.value = `#${itemFocusTarget}`;
  } else {
    const hashId = url.hash.replace(/^#/, '');
    const related =
      RELATED_TARGETS[requestedFocus ?? ''] ??
      (RELATED_IDS.some((prefix) => hashId.startsWith(prefix)) ? hashId : null);
    if (related) pendingTarget.value = `#${CSS.escape(related)}`;
    else if (requestedFocus === 'context' || url.searchParams.get('tab') === 'context')
      pendingTarget.value = '[data-related]';
  }
  void showPendingTarget();
});
</script>
