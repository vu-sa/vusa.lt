<template>
  <RecordPage
    v-model:section="section"
    section-query-key="tab"
    :history-subject="isRedacted ? undefined : { type: 'agendaItem', id: agendaItem.id }"
    :title="displayTitle"
    title-voice="sentence"
    :entity-type="ModelEnum.AGENDA_ITEM"
    :eyebrow="eyebrowLabel"
    :eyebrow-icon
    :eyebrow-class
    :status="!isRedacted && isVoting ? status : undefined"
    :facts="recordFacts"
    facts-density="compact"
    :sections
    :primary-action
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
      <LiveUpdateMark :change :waiting />
    </template>

    <template #subtitle>
      <span class="flex flex-wrap items-center gap-y-1 text-sm text-muted-foreground *:inline-flex *:items-center *:not-last:after:mx-2 *:not-last:after:content-['·']">
        <span v-if="institutions.length" class="flex-wrap gap-x-1.5 gap-y-1" data-slot="agenda-item-institutions">
          <template v-for="(institution, index) in institutions" :key="institution.id">
            <span v-if="index > 0" aria-hidden="true">,</span>
            <span v-if="readOnly" class="text-foreground">{{ institution.name }}</span>
            <Link v-else :href="route('institutions.show', institution.id)" :class="SUBTLE_LINK_CLASS">
              {{ institution.name }}
            </Link>
          </template>
        </span>
        <span data-slot="agenda-item-meeting">
          <Link :href="route('meetings.show', meeting?.id ?? agendaItem.meeting_id)" :class="SUBTLE_LINK_CLASS">
            {{ meetingLabel || $t('Posėdis') }}
          </Link>
        </span>
        <span v-if="canUpdate && saveStatus !== 'idle'" aria-live="polite" data-slot="save-status">
          <span v-if="saveStatus === 'saving'" class="inline-flex items-center gap-1.5">
            <Loader2 class="size-3.5 animate-spin" />{{ $t('common.saving') }}
          </span>
          <span v-else-if="saveStatus === 'dirty'" class="inline-flex items-center gap-1.5 text-status-attention">
            <span class="size-1.5 bg-status-attention" />{{ $t('Neišsaugota') }}
          </span>
          <span v-else-if="saveStatus === 'saved'" class="inline-flex items-center gap-1.5 text-status-success">
            <Check class="size-3.5" />{{ $t('Įrašyta') }}
          </span>
        </span>
        <span v-else-if="!canUpdate">{{ $t('meetings.item.view_only') }}</span>
      </span>
    </template>

    <template v-if="canUpdate && readyToConfirm" #actions>
      <Button
        variant="outline"
        voice="sentence"
        data-testid="agenda-item-edit"
        @click="handleRecordAction('edit')"
      >
        <PenLine class="size-4" aria-hidden="true" />
        {{ $t('meetings.item.edit') }}
      </Button>
    </template>

    <template v-if="canUpdate && !isDesktop && !isRedacted" #next-actions>
      <Button v-bind="NOTES_BUTTON" @click="notesOpen = true">
        <NotebookPen class="size-4" />
        {{ $t('meetings.item.notes') }}
      </Button>
    </template>

    <template v-if="readyToConfirm" #alert>
      <RecordAlert
        :icon="BadgeCheck"
        :title="$t(confirmation?.passes_to.length ? 'agenda_confirmation.item_alert_pass_title' : 'agenda_confirmation.item_alert_title')"
        data-testid="agenda-item-confirm-alert"
      >
        <template v-if="confirmAlertBody" #default>
          {{ confirmAlertBody }} {{ confirmAlertPeople }}
        </template>
        <template #actions>
          <Button
            variant="brand"
            class="max-sm:w-full"
            :disabled="confirming || (confirmationQueued && form.processing)"
            data-testid="agenda-item-confirm-top"
            @click="confirmItem"
          >
            <Loader2 v-if="confirming || (confirmationQueued && form.processing)" class="size-4 animate-spin" aria-hidden="true" />
            <BadgeCheck v-else class="size-4" aria-hidden="true" />
            {{ $t(confirmation?.passes_to.length ? 'agenda_confirmation.confirm_and_pass' : 'common.confirm') }}
          </Button>
        </template>
      </RecordAlert>
    </template>

    <template #fact-people>
      <LabelledUsersFact :label="$t('Atstovauja')" :popover-title="$t('Atstovai')" :users="representatives" />
    </template>

    <template #fact-visibility>
      <div class="flex items-center gap-2">
        <component :is="shownPublicly ? Eye : EyeOff" :class="['size-4 shrink-0', shownPublicly ? 'text-status-success' : 'text-muted-foreground']" aria-hidden="true" />
        <a
          v-if="shownPublicly && publicVisibility.url"
          :href="publicVisibility.url"
          target="_blank"
          rel="noopener noreferrer"
          class="relative inline-flex min-w-0 items-center gap-1.5 underline decoration-foreground/40 underline-offset-4 before:absolute before:-inset-y-3 before:inset-x-0 hover:decoration-foreground"
        >
          {{ meetingVisibilityLabel(publicVisibility) }}
          <ExternalLink class="size-3.5 shrink-0" aria-hidden="true" />
        </a>
        <span v-else-if="isRedacted || isPrivate" class="min-w-0 text-muted-foreground">{{ $t('meetings.privacy.internal_only') }}</span>
        <span v-else class="min-w-0 text-muted-foreground">{{ meetingVisibilityLabel(publicVisibility) }}</span>
        <div v-if="(canUpdate && !alwaysPrivate) || !isRedacted" class="-my-1 flex shrink-0 items-center gap-0.5">
          <SpotlightPopover
            v-if="canUpdate && !alwaysPrivate"
            :title="$t('meetings.privacy.spotlight_title')"
            :description="$t('meetings.privacy.spotlight_body')"
            :is-dismissed="privacySpotlight.isDismissed.value"
            @dismiss="privacySpotlight.dismiss"
          >
            <button
              type="button"
              :class="inlineIconButtonClass"
              :aria-label="$t('meetings.item.edit_visibility')"
              :title="$t('meetings.item.edit_visibility')"
              data-testid="agenda-item-edit-visibility"
              @click="openPrivacyEditor"
            >
              <PenLine class="size-3.5" aria-hidden="true" />
            </button>
          </SpotlightPopover>
          <button
            v-if="!isRedacted"
            type="button"
            :class="inlineIconButtonClass"
            :aria-label="$t('meetings.visibility.trigger')"
            :title="$t('meetings.visibility.trigger')"
            data-testid="agenda-item-visibility-explain"
            @click="showVisibilityDialog = true"
          >
            <CircleHelp class="size-4" aria-hidden="true" />
          </button>
        </div>
      </div>
      <AgendaItemPublicVisibilityDialog v-if="!isRedacted" v-model:open="showVisibilityDialog" :mode="publicVisibility.mode" :is-private />
    </template>

    <template #item>
      <p v-if="isRedacted" class="text-sm text-muted-foreground" data-testid="agenda-item-private-placeholder">
        {{ $t('meetings.privacy.placeholder') }}
      </p>
      <div v-else class="space-y-10">
        <AgendaItemBody
          :form
          :editable="canUpdate"
          :requires-student-perspective
          :next-if-adopted
          @manage-votes="votesSheetOpen = true"
          @unexpected-benefit="askForReason"
        />

        <OverviewSection
          v-if="requiresStudentPerspective && !replacesField('student_position')"
          :empty="!studentPositionText"
          :empty-text="$t('meetings.item.student_position_empty')"
          :empty-action="fillAction('student_position', $t('meetings.item.student_position_add'), MessageSquareQuote)"
          variant="home"
          :title="$t('meetings.item.student_position')"
          :icon="MessageSquareQuote"
        >
          <p v-if="studentPositionText" class="max-w-prose whitespace-pre-line text-sm leading-relaxed text-foreground">
            {{ studentPositionText }}
          </p>
        </OverviewSection>

        <OverviewSection
          v-for="group in templateGroups"
          :key="group.key"
          :empty="!group.fields.length"
          :empty-text="group.expected ? $t('agenda_templates.ui.reasoning_hint') : $t('agenda_templates.ui.group_empty')"
          :empty-action="templateFillAction('reasoning', group.fillLabel, group.icon)"
          variant="home"
          :title="group.label"
          :icon="group.icon"
          :data-testid="`agenda-item-template-group-${group.key}`"
        >
          <dl class="max-w-prose space-y-4">
            <div v-for="field in group.fields" :key="field.key">
              <dt class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                {{ field.label }}
              </dt>
              <dd class="mt-1 whitespace-pre-line text-sm leading-relaxed text-foreground">
                {{ field.value }}
              </dd>
            </div>
          </dl>
        </OverviewSection>

        <OverviewSection
          v-if="templateSchema && templateFacts.some(fact => fact.value)"
          variant="home"
          :title="templateSchema.label"
          :icon="ClipboardList"
          data-testid="agenda-item-template-facts"
        >
          <template v-if="canUpdate" #actions>
            <SectionHeaderAction :icon="PenLine" :label="$t('common.edit')" @click="editTemplateFacts" />
          </template>
          <dl class="divide-y divide-border text-sm">
            <div v-for="fact in templateFacts" :key="fact.key" class="grid grid-cols-[8rem_1fr] gap-x-4 py-3 sm:grid-cols-[10rem_1fr]">
              <dt class="text-muted-foreground">
                {{ fact.label }}
              </dt>
              <dd class="min-w-0 break-words font-medium text-foreground">
                {{ fact.value ?? '—' }}
              </dd>
            </div>
          </dl>
        </OverviewSection>

        <OverviewSection
          v-if="!replacesField('description')"
          :empty="!descriptionText"
          :empty-text="$t('meetings.item.description_empty')"
          :empty-action="fillAction('description', $t('meetings.item.description_add'), FileText)"
          variant="home"
          :title="$t('meetings.item.description')"
          :icon="FileText"
          data-testid="agenda-item-description"
        >
          <p v-if="descriptionText" class="max-w-prose whitespace-pre-line text-sm leading-relaxed text-foreground">
            {{ descriptionText }}
          </p>
        </OverviewSection>

        <!-- After everything it asks to look over. -->
        <AgendaItemConfirmationRow
          v-if="confirmation && (confirmation.confirmed_at || canUpdate)"
          :confirmation
          :checks="confirmationChecks"
          :editable="canUpdate"
          :quiet="readyToConfirm"
          :processing="confirming || (confirmationQueued && form.processing)"
          @confirm="confirmItem"
          @undo="undoConfirmation"
        />

        <!-- What is missing is offered after what is there; the steps stay above the tabs. -->
        <RecordNextActions layout="strip" only="additions" :fill="fillActions" />
      </div>
    </template>

    <template v-if="hasContextTab" #context>
      <div class="space-y-10" data-slot="agenda-item-context">
        <AgendaItemHandoffSections v-if="handoff?.from" :handoff part="from" />
        <AgendaItemHandoffSections v-if="handoff?.to.length" :handoff part="to" />

        <OverviewSection
          v-for="former in formerTexts"
          :id="`agenda-item-former-${former.key}`"
          :key="former.key"
          variant="home"
          :title="former.label"
          :icon="former.icon"
          :data-testid="`agenda-item-former-${former.key}`"
        >
          <p class="max-w-prose whitespace-pre-line text-sm leading-relaxed text-foreground">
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
          data-testid="agenda-item-problems"
        >
          <template v-if="canUpdate" #actions>
            <SectionHeaderAction :icon="Link2" :label="$t('Susieti problemą')" data-testid="agenda-item-link-problem" @click="problemSheetOpen = true" />
          </template>
          <ProblemSummaryList :problems :removable="canUpdate" frame="panel" @remove="unlinkProblem" />
        </OverviewSection>

        <AgendaItemGoalsPanel
          v-if="goalsExperiment && goalLinks?.goals.length"
          v-model:sheet-open="goalSheetOpen"
          :agenda-item-id="agendaItem.id"
          :goal-links
        />
      </div>
    </template>

    <template v-if="canUpdate && isDesktop" #aside>
      <div ref="desktopNotesTarget" />
    </template>

    <template v-if="showActivity" #activity>
      <RecordActivity commentable-type="agendaItem" :commentable-id="agendaItem.id" @cancel-empty="hideComments" />
    </template>

    <AgendaItemSheetForm
      v-if="canUpdate"
      v-model:open="sheetOpen"
      :created-at="agendaItem.created_at"
      :updated-at="agendaItem.updated_at"
      :focus-field="sheetFocusField"
      :form
      :save-then
      :default-start-time="defaultStartTimeFromPreviousItem()"
      :meeting-start-time
      :requires-student-perspective
      :is-public="meetingIsPublic"
      :can-delete="abilities.delete"
      :order="agendaItem.order"
      :template-schema="convertingSchema ?? templateSchema"
      :reasoning-expected
      @delete="deleteOpen = true"
    />

    <ProblemLinkSheet
      v-if="canUpdate"
      v-model:open="problemSheetOpen"
      :agenda-item-id="agendaItem.id"
      :linked-ids="problems.map(problem => problem.id)"
      :except="['goalLinks']"
    />

    <!-- Goals pilot: deferred fetch stays mounted even before Kontekstas exists. -->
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

    <AgendaItemTypeDialog v-if="canUpdate" v-model:open="typeDialogOpen" :form :meeting :allowed-types="templateSchema?.types" />

    <AgendaItemVotesSheetForm
      v-if="canUpdate"
      v-model:open="votesSheetOpen"
      :created-at="agendaItem.created_at"
      :updated-at="agendaItem.updated_at"
      :form
      :save-then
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
      :description="$t(nextTemplate === null ? 'agenda_templates.ui.to_plain_body' : 'agenda_templates.ui.to_other_body')"
      :confirm-label="$t('agenda_templates.ui.change')"
      destructive
      @confirm="leaveTemplate"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      v-bind="deleteDialog(displayTitle, { irreversible: true, note: $t('meetings.item.delete_description') })"
      @confirm="deleteItem"
    />
  </RecordPage>
</template>

<script setup lang="ts">
import { computed, defineAsyncComponent, nextTick, onMounted, onUnmounted, provide, ref, useTemplateRef, watch, type Component } from 'vue';
import { Deferred, Link, router, useForm } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { BadgeCheck, Check, CircleHelp, ClipboardList, Copy, ExternalLink, Eye, EyeOff, FileText, Link2, ListChecks, Loader2, MessageSquare, MessageSquareQuote, NotebookPen, PenLine, Shapes, Trash2, Users } from '@lucide/vue';

import LiveUpdateMark from '@/Components/Layouts/LiveUpdateMark.vue';
import { useLiveChanges } from '@/Composables/useLiveChanges';
import { useRevealedComments } from '@/Composables/useRevealedComments';
import { useAtLeast } from '@/Composables/useAtLeast';
import { useToasts } from '@/Composables/useToasts';
import AgendaItemBody from '@/Components/AgendaItems/AgendaItemBody.vue';
import { inlineIconButtonClass } from '@/Components/ui/control';
import AgendaItemConfirmationRow, { type ConfirmationCheck } from '@/Components/AgendaItems/AgendaItemConfirmation.vue';
import AgendaItemHandoffSections from '@/Components/AgendaItems/AgendaItemHandoffSections.vue';
import AgendaItemPlate from '@/Components/AgendaItems/AgendaItemPlate.vue';
import AgendaItemTemplateDialog from '@/Components/AgendaItems/AgendaItemTemplateDialog.vue';
import AgendaItemTypeDialog from '@/Components/AgendaItems/AgendaItemTypeDialog.vue';
import AgendaItemSheetForm from '@/Components/AgendaItems/AgendaItemSheetForm.vue';
import { isTemplateFilled, optionLabel, templateFieldGroups, type AgendaTemplateData, type AgendaTemplateField, type AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import { agendaItemTypeOptions } from '@/Components/AgendaItems/agendaItemTypes';
import LabelledUsersFact from '@/Components/Avatars/LabelledUsersFact.vue';
import SpotlightPopover from '@/Components/Patterns/SpotlightPopover.vue';
import { useFeatureSpotlight } from '@/Composables/useFeatureSpotlight';
import AgendaItemVotesSheetForm from '@/Components/AgendaItems/AgendaItemVotesSheetForm.vue';
import RecordPage, { type RecordAction, type RecordFact, type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import type { AgendaItemMissingAction } from '@/Components/Meetings/meetingCompletion';
import AgendaItemPublicVisibilityDialog from '@/Components/Meetings/AgendaItemPublicVisibilityDialog.vue';
import { isShownPublicly, meetingVisibilityLabel, type MeetingPublicVisibility } from '@/Components/Meetings/meetingPublicVisibility';
import { ConfirmDialog, OverviewSection, RecordAlert, RecordNextActions, SectionHeaderAction, type RecordNextAction } from '@/Components/Patterns';
import { createOverviewStatusRegistry, OVERVIEW_STATUS_KEY } from '@/Components/Patterns/overviewStatus';
import ProblemLinkSheet from '@/Components/Problems/ProblemLinkSheet.vue';
import AgendaItemGoalsPanel from '@/Features/Admin/Goals/AgendaItemGoalsPanel.vue';
import type { LinkedGoal } from '@/Features/Admin/Goals/types';
import ProblemSummaryList, { type ProblemSummary } from '@/Components/Problems/ProblemSummaryList.vue';
import { Button } from '@/Components/ui/button';
import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/Components/ui/sheet';
import { getEntityTypeDefinition } from '@/Constants/entityTypes';
import { agendaItemStatuses, statusRoleParts } from '@/Constants/statusIcons';
import { getAgendaItemStatus, getOutcomeVotes, isVoteComplete } from '@/Composables/useAgendaItemStyling';
import { enterAgendaItem } from '@/Composables/useRecordTrail';
import { agendaItemFormData, createVote, useAgendaItemAutosave, type AgendaItemFormData } from '@/Composables/useAgendaItemAutosave';
import RecordActivity from '@/Components/ActivityLog/RecordActivity.vue';
import { ModelEnum } from '@/Types/enums';
import type { AgendaItemConfirmation, AgendaItemHandoff } from '@/Types/PendingAgendaItem';
import type { MeetingRepresentative } from '@/Types/MeetingPage';
import { formatDate, formatTime } from '@/Utils/dateTime';
import { isEmailMeeting } from '@/Utils/MeetingDisplay';
import { entityText } from '@/Utils/entityText';
import { deleteDialog } from '@/Utils/deleteDialog';

// Yjs and the Reverb provider load with the notes, not with the page.
const AgendaItemNotesSidebar = defineAsyncComponent(() => import('@/Components/AgendaItems/AgendaItemNotesSidebar.vue'));

/**
 * `AgendaItemController::show()` sends `toFullArray()`, so the translatable fields arrive as
 * `{lt, en}` maps rather than the localized strings every other surface receives.
 */
type EditableAgendaItem = Omit<App.Entities.AgendaItem, 'title' | 'description' | 'student_position' | 'public_title' | 'votes' | 'template' | 'template_data'> & {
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

const props = withDefaults(defineProps<{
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
}>(), {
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
});

// Empty parts leave the content and offer themselves in the row under the facts.
provide(OVERVIEW_STATUS_KEY, createOverviewStatusRegistry());

/** Underlined only: brand in header context would compete with the primary action. */
const SUBTLE_LINK_CLASS = 'relative text-foreground underline decoration-foreground/40 decoration-1 underline-offset-4 before:absolute before:-inset-y-3 before:inset-x-0 hover:decoration-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring';
const NOTES_BUTTON = {
  variant: 'outline',
  size: 'sm',
  voice: 'sentence',
  class: 'pointer-coarse:h-11',
} as const;

const isDesktop = useAtLeast('lg');
const canUpdate = computed(() => props.abilities.update);
const privacySpotlight = useFeatureSpotlight('agenda-item-privacy-v1');

const openPrivacyEditor = () => {
  void privacySpotlight.dismiss();
  sheetFocusField.value = 'privacy';
  sheetOpen.value = true;
};

const section = ref('item');
const sheetOpen = ref(false);
const votesSheetOpen = ref(false);
const notesOpen = ref(false);
const desktopNotesTarget = useTemplateRef<HTMLElement>('desktopNotesTarget');
const mobileNotesTarget = useTemplateRef<HTMLElement>('mobileNotesTarget');
const notesTarget = computed(() => isDesktop.value ? desktopNotesTarget.value : mobileNotesTarget.value);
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
/** Adding the first problem or goal opens Kontekstas once the reload lands. */
const revealContext = ref(false);
const sheetFocusField = ref<'description' | 'student_position' | 'time' | 'privacy' | 'details' | 'reasoning' | null>(null);
const problemIcon = getEntityTypeDefinition(ModelEnum.PROBLEM)?.icon;
const goalIcon = getEntityTypeDefinition(ModelEnum.GOAL)?.icon;
const commentIcon = getEntityTypeDefinition(ModelEnum.COMMENT)?.icon ?? MessageSquare;

const fillAction = (field: 'description' | 'student_position', label: string, icon: Component) => (canUpdate.value
  ? {
      label,
      icon,
      run: () => {
        sheetFocusField.value = field;
        sheetOpen.value = true;
      },
    }
  : undefined);

const templateFillAction = (field: 'details' | 'reasoning', label: string, icon: Component) => (canUpdate.value
  ? {
      label,
      icon,
      run: () => {
        sheetFocusField.value = field;
        sheetOpen.value = true;
      },
    }
  : undefined);

const convertingSchema = ref<AgendaTemplateSchema | null>(null);

watch(sheetOpen, (open) => {
  if (!open) {
    sheetFocusField.value = null;
    // The sheet writes into the live form before the server answers, so a refused conversion is undone here.
    if (convertingSchema.value && convertingSchema.value.key !== props.agendaItem.template) {
      form.template = props.agendaItem.template ?? null;
      form.template_data = props.agendaItem.template_data ?? null;
      form.clearErrors();
    }
    convertingSchema.value = null;
  }
});

function unlinkProblem(problem: ProblemSummary): void {
  router.delete(route('agendaItems.problems.destroy', [props.agendaItem.id, problem.id]), { preserveScroll: true, except: ['goalLinks'] });
}

/**
 * Offered in the sheet while this item has no start time: the nearest preceding item's end
 * time. Only a suggestion — the plate keeps showing what is saved.
 */
const defaultStartTimeFromPreviousItem = (): string | null => {
  const previous = props.siblingAgendaItems
    .filter(item => item.order < props.agendaItem.order && item.end_time)
    .sort((a, b) => b.order - a.order)[0];

  return previous?.end_time ? String(previous.end_time).slice(0, 5) : null;
};

const initialForm = agendaItemFormData(props.agendaItem);
// A template sets the type on creation, so the first vote is opened here as choosing the type would.
if (initialForm.template && initialForm.type === 'voting' && initialForm.votes.length === 0 && props.abilities.update) {
  initialForm.votes.push(createVote());
}
const form = useForm<AgendaItemFormData>(initialForm);

// A tap is a whole answer, so it saves quickly; the sheet saves on its own button.
const { saveStatus, saveThen, adoptServer } = useAgendaItemAutosave(form, props.agendaItem.id, 700, ['goalLinks']);

const { change, waiting } = useLiveChanges(() => `records.agendaItem.${props.agendaItem.id}`);
// A save in flight brings the newest item back itself.
watch([() => props.agendaItem, () => form.processing], ([item, processing]) => {
  if (!processing) adoptServer(item);
});

/** What the item may use: the body's templates, and its own even after the body's type drops it. */
const offeredSchemas = computed<AgendaTemplateSchema[]>(() => {
  const own = props.agendaItem.template_schema;
  return own && !props.meetingAgendaTemplateSchemas.some(schema => schema.key === own.key)
    ? [own, ...props.meetingAgendaTemplateSchemas]
    : props.meetingAgendaTemplateSchemas;
});
const templateSchema = computed<AgendaTemplateSchema | null>(() => offeredSchemas.value.find(schema => schema.key === form.template) ?? null);
const alwaysPrivate = computed(() => templateSchema.value?.always_private ?? false);
const isTemplated = computed(() => templateSchema.value !== null);
const isPrivate = computed(() => alwaysPrivate.value || form.is_private);
const templateFilled = computed(() => !templateSchema.value || isTemplateFilled(templateSchema.value, form.template_data));
const templateValue = (field: AgendaTemplateField) => {
  const value = form.template_data?.[field.key]?.trim() || null;
  return field.kind === 'select' ? optionLabel(field, value) : value;
};
const templateFacts = computed(() => (templateSchema.value
  ? templateFieldGroups(templateSchema.value).identity.map(field => ({ key: field.key, label: field.label, value: templateValue(field) }))
  : []));
const replacesField = (field: string) => templateSchema.value?.replaces.includes(field) ?? false;
const fillDetailsLabel = computed(() => $t('agenda_confirmation.fill_details', {
  fields: (templateSchema.value ? templateFieldGroups(templateSchema.value).identity : [])
    .filter(field => field.required && !templateValue(field)).map(field => field.label).join(', '),
}));
const editTemplateFacts = () => {
  sheetFocusField.value = 'details';
  sheetOpen.value = true;
};
// Voting against or abstaining is what the coordinator most needs explained.
const reasoningExpected = computed(() => {
  const vote = form.votes.find(candidate => candidate.is_main) ?? form.votes[0];
  return vote?.student_vote === 'negative' || vote?.student_vote === 'neutral';
});

// A reader without the data gets no sections: "not filled in" would be wrong for them.
const templateGroups = computed(() => (templateSchema.value && (canUpdate.value || form.template_data)
  ? templateFieldGroups(templateSchema.value).groups.map(({ key, fields }) => ({
      key,
      label: $t(`agenda_templates.groups.${key}`),
      icon: key === 'student_position' ? MessageSquareQuote : FileText,
      fillLabel: $t(key === 'student_position' ? 'meetings.item.student_position_add' : 'common.edit'),
      expected: key === 'student_position' && reasoningExpected.value,
      fields: fields.map(field => ({ key: field.key, label: field.label, value: templateValue(field) })).filter(field => field.value),
    }))
  : []));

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
const formerTexts = computed(() => (canUpdate.value
  ? [
      { key: 'description', label: $t('agenda_templates.ui.former_description'), icon: FileText, text: descriptionText.value },
      { key: 'student_position', label: $t('agenda_templates.ui.former_student_position'), icon: MessageSquareQuote, text: studentPositionText.value },
    ].filter(({ key, text }) => replacesField(key) && text)
  : []));

const contextCount = computed(() => {
  if (props.isRedacted) return 0;

  return (props.handoff?.from ? 1 : 0)
    + (props.handoff?.to.length ?? 0)
    + formerTexts.value.length
    + props.problems.length
    + (props.goalsExperiment ? (props.goalLinks?.goals.length ?? 0) : 0);
});
const hasContextTab = computed(() => contextCount.value > 0);

const sections = computed<RecordPageSection[]>(() => [
  { value: 'item', label: $t('meetings.item.tab_item') },
  ...(hasContextTab.value ? [{ value: 'context', label: $t('meetings.item.tab_context'), count: contextCount.value }] : []),
]);

watch([problemSheetOpen, goalSheetOpen], ([problemsOpen, goalsOpen]) => {
  if (!problemsOpen && !goalsOpen && !hasContextTab.value) {
    revealContext.value = false;
  }
});

watch([hasContextTab, () => props.problems.length, () => props.goalLinks?.goals.length ?? 0], ([hasContext, problemCount, goalCount], [, prevProblems, prevGoals]) => {
  if (revealContext.value && hasContext && (problemCount > (prevProblems ?? 0) || goalCount > (prevGoals ?? 0))) {
    section.value = 'context';
    revealContext.value = false;
  }
});

const isVoting = computed(() => form.type === 'voting');

const status = computed(() => agendaItemStatuses[getAgendaItemStatus({
  id: props.agendaItem.id,
  type: form.type,
  votes: form.votes.map(vote => ({ ...vote, id: vote.id ?? undefined })),
}, props.requiresStudentPerspective)]);

const eyebrowLabel = computed(() => {
  if (props.isRedacted) return undefined;

  return isVoting.value ? $t('Klausimas su balsavimu') : $t(status.value.label);
});

const typeOptions = agendaItemTypeOptions();
const eyebrowIcon = computed<Component | undefined>(() => {
  if (props.isRedacted) return undefined;

  return typeOptions.find(option => option.value === form.type)?.icon ?? CircleHelp;
});

const eyebrowClass = computed(() => {
  if (props.isRedacted) return 'text-muted-foreground';
  if (isVoting.value) return 'text-brand';

  return statusRoleParts[status.value.role].text;
});

const meeting = computed(() => (props.meetingContext ?? props.agendaItem.meeting) as App.Entities.Meeting | undefined);
const showVisibilityDialog = ref(false);
const meetingIsPublic = computed(() => isShownPublicly(props.publicVisibility));
const shownPublicly = computed(() => !props.isRedacted && !isPrivate.value && meetingIsPublic.value);
// An email meeting's time is only a placeholder, so it would anchor the time suggestions nowhere useful.
const meetingStartTime = computed(() => {
  if (!meeting.value?.start_time || isEmailMeeting(meeting.value)) {
    return null;
  }

  return formatTime(meeting.value.start_time) || null;
});
const institutions = computed(() => meeting.value?.institutions ?? []);

const meetingLabel = computed(() => (meeting.value?.start_time
  ? formatDate(meeting.value.start_time, { format: 'full', locale: getActiveLanguage() })
  : meeting.value?.title ?? ''));

const currentIndex = computed(() => props.siblingAgendaItems.findIndex(item => item.id === props.agendaItem.id));
const currentPosition = computed(() => (currentIndex.value >= 0 ? currentIndex.value + 1 : props.agendaItem.order));

const resolvedCommentsCount = computed(() => props.commentsCount
  ?? props.siblingAgendaItems.find(item => item.id === props.agendaItem.id)?.comments_count
  ?? 0);
const { showComments, revealComments, hideComments } = useRevealedComments(resolvedCommentsCount);
const showActivity = computed(() => !props.readOnly && !props.isRedacted && showComments.value);

watch(() => props.agendaItem.id, () => {
  hideComments();
  enterAgendaItem({ id: props.agendaItem.id, title: displayTitle.value }, currentPosition.value, meeting.value);
}, { immediate: true });

const recordFacts = computed<RecordFact[]>(() => {
  if (props.isRedacted) {
    return [
      { key: 'visibility', label: $t('Matomumas'), plain: true },
    ];
  }

  return [
    ...(props.representatives.length ? [{ key: 'people', label: $t('Atstovai') }] : []),
    // Only a question the reps raised says something; "—" on every other item was noise.
    ...(form.brought_by_students
      ? [{ key: 'raised-by', label: $t('meetings.item.raised_by'), icon: Users, value: $t('meetings.item.raised_by_students_fact') }]
      : []),
    { key: 'visibility', label: $t('Matomumas'), plain: true },
  ];
});

const requestedFocus = typeof window !== 'undefined'
  ? new URLSearchParams(window.location.search).get('focus')
  : null;

// The meeting's completion checklist links here with `?focus=type` to ask for a missing type.
const typeDialogOpen = ref(canUpdate.value && requestedFocus === 'type');

const openTypeDialog = () => {
  typeDialogOpen.value = true;
};

const confirming = ref(false);
const confirmationQueued = ref(false);
watch(() => form.processing, (processing) => {
  if (!processing) {
    confirmationQueued.value = false;
  }
});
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
const confirmItem = () => saveThenVisit(() => router.post(route('agendaItems.confirmation.store', props.agendaItem.id), {}, confirmationVisit));
const undoConfirmation = () => saveThenVisit(() => router.delete(route('agendaItems.confirmation.destroy', props.agendaItem.id), confirmationVisit));

const scrollToVotes = () => document.getElementById('agenda-item-votes')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
const confirmationChecks = computed<ConfirmationCheck[]>(() => {
  if (!templateSchema.value) return [];
  const outcomeVotes = getOutcomeVotes({ id: props.agendaItem.id, votes: form.votes.map(({ is_main, decision, student_vote, student_benefit }) => ({ is_main, decision, student_vote, student_benefit })) });

  return [
    { key: 'details', label: templateFacts.value.map(fact => fact.label).join(', '), done: templateFilled.value, action: fillDetailsLabel.value, run: editTemplateFacts },
    ...(form.type ? [] : [{ key: 'type', label: $t('agenda_confirmation.check_type'), done: false, action: $t('common.choose_type'), run: openTypeDialog }]),
    ...(isVoting.value
      ? [{ key: 'votes', label: $t('agenda_confirmation.check_votes'), done: outcomeVotes.length > 0 && outcomeVotes.every(vote => isVoteComplete(vote, props.requiresStudentPerspective)), action: $t('agenda_confirmation.fill_votes'), run: scrollToVotes }]
      : []),
    ...templateGroups.value.map(group => ({
      key: group.key,
      label: group.label,
      done: group.fields.length > 0,
      optional: true,
      action: group.fillLabel,
      run: () => templateFillAction('reasoning', '', group.icon)?.run(),
    })),
  ];
});

const readyToConfirm = computed(() => !props.isRedacted && canUpdate.value && Boolean(props.confirmation?.ready && !props.confirmation.confirmed_at));
const confirmAlertBody = computed(() => (props.confirmation?.passes_to.length
  ? $t('agenda_confirmation.item_alert_pass_body', { institutions: props.confirmation.passes_to.map(({ institution }) => institution).join(', ') })
  : null));
const MAX_NAMES = 3;
const confirmAlertPeople = computed(() => {
  const names = [...new Map((props.confirmation?.passes_to ?? [])
    .flatMap(({ recipients, already_notified: notified }) => (notified ? [] : recipients))
    .map(({ id, name }) => [id, name])).values()];
  const shown = { names: names.slice(0, MAX_NAMES).join(', ') };
  if (names.length === 0) {
    const unheard = props.confirmation?.passes_to.some(({ already_notified: notified }) => !notified);
    return unheard ? `${$t('agenda_confirmation.notified_none')}.` : null;
  }

  return names.length > MAX_NAMES
    ? $t('agenda_confirmation.item_alert_people_more', { ...shown, count: String(names.length - MAX_NAMES) })
    : $t('agenda_confirmation.item_alert_people', shown);
});
/** The alert already names them once the item is ready. */
const nextIfAdopted = computed(() => {
  const refused = getOutcomeVotes({ id: props.agendaItem.id, votes: form.votes.map(({ is_main, decision }) => ({ is_main, decision })) })
    .some(({ decision }) => decision && decision !== 'positive');

  return refused || readyToConfirm.value ? [] : props.confirmation?.if_adopted ?? [];
});

const nextActions = computed<RecordNextAction[]>(() => [
  ...(canUpdate.value && !templateFilled.value
    ? [{ key: 'fill-details', label: fillDetailsLabel.value, icon: ListChecks, attention: true, run: () => templateFillAction('details', '', ListChecks)?.run() }]
    : []),
  ...(canUpdate.value && !form.type
    ? [{ key: 'change-type', label: $t('common.choose_type'), icon: Shapes, attention: true, run: openTypeDialog }]
    : []),
]);

const fillActions = computed<RecordNextAction[]>(() => {
  if (props.isRedacted) return [];

  return [
    ...(canUpdate.value && !props.problems.length
      ? [{
          key: 'problem',
          label: $t('Susieti problemą'),
          icon: problemIcon,
          run: () => {
            problemSheetOpen.value = true;
            revealContext.value = true;
          },
        }]
      : []),
    ...(props.goalsExperiment && props.goalLinks && !props.goalLinks.goals.length && props.goalLinks.options.length
      ? [{
          key: 'goal',
          label: $t('goals.agenda_item.link'),
          icon: goalIcon,
          run: () => {
            goalSheetOpen.value = true;
            revealContext.value = true;
          },
        }]
      : []),
    ...(!props.readOnly && !showActivity.value
      ? [{
          key: 'comment',
          label: entityText('add', 'comment'),
          icon: commentIcon,
          run: revealComments,
        }]
      : []),
  ];
});

const primaryAction = computed<RecordAction | undefined>(() => (canUpdate.value && !readyToConfirm.value
  ? { key: 'edit', label: $t('meetings.item.edit'), icon: PenLine }
  : undefined));

const overflowActions = computed<RecordAction[]>(() => [
  ...(canUpdate.value && offeredSchemas.value.length > 0
    ? [{ key: 'change-template', group: 'change' as const, label: $t('agenda_templates.ui.change'), icon: ClipboardList }]
    : []),
  { key: 'copy-link', group: 'view' as const, label: $t('common.copy_link'), icon: Copy },
  ...(props.abilities.delete ? [{ key: 'delete', group: 'delete' as const, role: 'delete' as const, label: $t('meetings.item.delete'), icon: Trash2, destructive: true }] : []),
]);

const toasts = useToasts();
const { copy: copyUrl } = useClipboard({ legacy: true });

const askForReason = () => {
  const templated = replacesField('student_position');
  const written = templated ? templateGroups.value.some(group => group.key === 'student_position' && group.fields.length > 0) : studentPositionText.value;
  if (written) return;

  toasts.showToast('info', $t('voting.unexpected_benefit.saved'), {
    description: $t('voting.unexpected_benefit.explain'),
    duration: 10_000,
    action: {
      label: $t('voting.unexpected_benefit.write'),
      onClick: () => {
        sheetFocusField.value = templated ? 'reasoning' : 'student_position';
        sheetOpen.value = true;
      },
    },
  });
};

const handleRecordAction = (action: string) => {
  if (action === 'edit') {
    void privacySpotlight.dismiss();
    sheetOpen.value = true;
  }
  else if (action === 'copy-link') {
    void copyUrl(window.location.href).then(() => {
      toasts.success($t('common.link_copied'));
    });
  }
  else if (action === 'delete') {
    deleteOpen.value = true;
  }
  else if (action === 'change-template') {
    templateDialogOpen.value = true;
  }
};

const templateDialogOpen = ref(false);
const leaveTemplateOpen = ref(false);
const nextTemplate = ref<string | null>(null);

const startConversion = (template: string) => {
  // The sheet commits the template with its first save; cancelling leaves the item as it was.
  convertingSchema.value = offeredSchemas.value.find(schema => schema.key === template) ?? null;
  sheetFocusField.value = 'details';
  sheetOpen.value = true;
};

const changeTemplate = (template: string | null) => {
  if (form.template) {
    nextTemplate.value = template;
    leaveTemplateOpen.value = true;
  }
  else if (template) {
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

/**
 * Every way off the page — ‹ ›, breadcrumbs, the shell — waits for a pending tap to be saved,
 * so an answer given just before leaving is never lost.
 */
let leaving = false;
const stopGuard = router.on('before', (event) => {
  const { visit } = event.detail;
  if (leaving || !canUpdate.value || visit.method !== 'get' || visit.prefetch) {
    return;
  }
  if (!form.isDirty && !form.processing) {
    return;
  }

  event.preventDefault();
  saveThen(() => {
    leaving = true;
    router.visit(visit.url.href);
  });
});
onUnmounted(stopGuard);

const CONTEXT_HASH_PREFIXES = ['agenda-item-handoff-', 'agenda-item-former-', 'agenda-item-problems', 'agenda-item-goals'];
const pendingContextTarget = ref<string | null>(null);

const openContextTarget = (elementId: string | null) => {
  if (!hasContextTab.value) {
    pendingContextTarget.value = elementId ?? '';
    return;
  }
  section.value = 'context';
  pendingContextTarget.value = null;
  if (elementId) {
    void nextTick(() => {
      document.getElementById(elementId)?.scrollIntoView?.({ block: 'center' });
    });
  }
};

watch(hasContextTab, (available) => {
  if (available && pendingContextTarget.value !== null) {
    openContextTarget(pendingContextTarget.value || null);
  }
});

onMounted(() => {
  const url = new URL(window.location.href);
  if (url.searchParams.get('action') === 'edit' && canUpdate.value) {
    handleRecordAction('edit');
    url.searchParams.delete('action');
    window.history.replaceState(window.history.state, '', url.toString());
  }

  if (requestedFocus === 'details' && canUpdate.value && !templateFilled.value) {
    sheetFocusField.value = 'details';
    sheetOpen.value = true;
    return;
  }

  const itemFocusTarget = { votes: 'agenda-item-votes', confirm: 'agenda-item-confirmation' }[requestedFocus ?? ''];
  if (itemFocusTarget) {
    section.value = 'item';
    void nextTick(() => {
      document.getElementById(itemFocusTarget)?.scrollIntoView?.({ block: 'center' });
    });
    return;
  }

  if (requestedFocus === 'context' || requestedFocus === 'handoff' || requestedFocus === 'problems' || requestedFocus === 'goals') {
    const contextTarget = {
      context: null,
      handoff: props.handoff?.from ? 'agenda-item-handoff-from' : 'agenda-item-handoff-to',
      problems: 'agenda-item-problems',
      goals: 'agenda-item-goals',
    }[requestedFocus];
    openContextTarget(contextTarget);
    return;
  }

  const hashId = url.hash.replace(/^#/, '');
  if (hashId && CONTEXT_HASH_PREFIXES.some(prefix => hashId.startsWith(prefix))) {
    openContextTarget(hashId);
    return;
  }

  if (url.searchParams.get('tab') === 'context' && !hasContextTab.value) {
    pendingContextTarget.value = '';
  }
});
</script>
