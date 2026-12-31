<template>
  <div>
    <RecordPage
      v-model:section="currentSection"
      section-query-key="tab"
      :history-subject="{ type: 'survey', id: survey.id }"
      :title="survey.name || $t('Be pavadinimo')"
      :entity-type="ModelEnum.SURVEY"
      :status="surveyStatuses[survey.status]"
      :facts="recordFacts"
      :sections="tabs"
      :primary-action
      :next-actions
      :overflow-actions
      @action="handleRecordAction"
    >
      <template v-if="survey.template" #fact-template>
        <Link
          v-if="survey.template.can_view"
          :href="route('surveyTemplates.show', survey.template.template_id)"
          class="font-medium u-link"
          data-testid="survey-template-link"
        >
          {{ templateFactText }}
        </Link>
        <span v-else data-testid="survey-template-name">{{ templateFactText }}</span>
      </template>

      <template v-if="comparison" #fact-comparison>
        <SurveyComparisonSummary :comparison />
        <Button
          type="button"
          variant="link"
          size="sm"
          voice="sentence"
          class="mt-1 h-auto px-0"
          data-testid="show-comparison"
          @click="showComparison"
        >
          {{ $t('surveys.comparison.show') }}
        </Button>
      </template>

      <template v-if="survey.author" #fact-author>
        <span class="flex min-w-0 items-center gap-2">
          <UserAvatar :user="survey.author" size="xs" class="shrink-0" />
          <span class="min-w-0">{{ survey.author.name }}</span>
        </span>
      </template>

      <template v-if="survey.approvers" #fact-approvers>
        <span v-if="survey.approvers.length === 1" class="flex min-w-0 items-center gap-2">
          <UserAvatar :user="survey.approvers[0]!" size="xs" class="shrink-0" />
          <span class="min-w-0">{{ survey.approvers[0]!.name }}</span>
        </span>
        <UsersAvatarGroup
          v-else-if="survey.approvers.length > 1"
          :users="survey.approvers"
          :max="2"
          size="xs"
          compact
          expandable
          :popover-title="$t('surveys.facts.approvers')"
          :trigger-label="survey.approvers.map((user) => user.name).join(', ')"
        />
        <div v-else data-testid="no-approvers">
          <p class="text-status-attention">
            {{ $t('surveys.facts.no_approvers') }}
          </p>
          <p class="mt-0.5 text-xs font-normal text-muted-foreground">
            {{
              isSuperAdmin
                ? $t('surveys.facts.no_approvers_hint_admin')
                : $t('surveys.facts.no_approvers_hint')
            }}
          </p>
        </div>
      </template>

      <template v-if="hasAlert" #alert>
        <div class="space-y-3">
          <RecordAlert
            v-if="isPublishFailed"
            tone="danger"
            :title="$t('surveys.publishing.failed_title')"
            role="alert"
            data-testid="survey-publish-failed-alert"
          >
            {{ $t('surveys.publishing.failed_hint') }}
          </RecordAlert>

          <RecordAlert
            v-else-if="survey.status === SurveyStatus.Rejected"
            tone="danger"
            :title="$t('surveys.approval.rejected_banner_title')"
            role="status"
            data-testid="survey-rejected-alert"
          >
            <span class="whitespace-pre-line">
              {{ latestRejectionNote || $t('surveys.approval.rejected_banner_default') }}
            </span>
          </RecordAlert>

          <RecordAlert
            v-if="survey.template?.is_newer_available"
            tone="neutral"
            role="status"
            data-testid="survey-template-newer-notice"
          >
            {{
              $t('surveys.template.newer_available', {
                latest: String(survey.template.latest_number),
                current: String(survey.template.number),
              })
            }}
          </RecordAlert>
        </div>
      </template>

      <template #summary>
        <SurveySummaryTab :survey :lime-survey-configured :is-publish-failed />
      </template>

      <template #questions>
        <div class="space-y-5">
          <SegmentedToggle
            v-if="comparison"
            v-model="questionsView"
            :options="questionsViews"
            :label="$t('dutiables.timeline.filters.view')"
            data-testid="questions-view"
          />
          <template v-if="comparison && questionsView === 'comparison'">
            <RecordAlert
              v-if="questionsState.isDirty.value"
              tone="attention"
              data-testid="comparison-unsaved"
            >
              {{ $t('surveys.comparison.unsaved') }}
            </RecordAlert>
            <SurveyComparisonView :comparison :question-types />
          </template>
          <SurveyQuestionsEditor
            v-show="!comparison || questionsView === 'survey'"
            :picker-context="{ surveyId: survey.id }"
            :initial-sections="survey.sections"
            :question-types
            :scales
            :editable="canEditQuestions"
            :state="questionsState"
          />
        </div>
      </template>

      <template v-if="survey.can.viewResults" #results>
        <SurveyResultsTab
          v-if="currentSection === 'results'"
          :key="survey.id"
          :survey-id="survey.id"
          :is-anonymous="survey.is_anonymous"
          :question-types
          :stats="survey.response_stats"
        />
      </template>

      <template v-if="survey.approvals.length > 0" #approvals>
        <SurveyApprovalHistory :approvals="survey.approvals" />
      </template>
    </RecordPage>

    <SurveyDecisionDialog
      v-model:open="decisionOpen"
      :survey-id="survey.id"
      :survey-name="survey.name"
      :submission="survey.submission"
      :initial-decision="decisionChoice"
      :comparison
    />

    <ConfirmDialog
      v-model:open="unsavedSubmitOpen"
      :title="$t('surveys.editor.unsaved_submit_title')"
      :description="$t('surveys.editor.unsaved_submit_description')"
      :confirm-label="$t('surveys.actions.save_and_submit')"
      @confirm="saveAndRequestApproval"
    />

    <ConfirmDialog
      v-model:open="leaveDialogOpen"
      :title="$t('surveys.editor.unsaved_leave_title')"
      :description="$t('surveys.editor.unsaved_leave_description')"
      :confirm-label="$t('meetings.item.leave_unsaved.leave')"
      :cancel-label="$t('meetings.item.leave_unsaved.stay')"
      destructive
      @confirm="questionsState.confirmLeave"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      v-bind="
        deleteDialog(survey.name, { entity: 'survey', note: $t('surveys.delete.description') })
      "
      @confirm="deleteSurvey"
    />
  </div>
</template>

<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { Check, Copy, ExternalLink, Pencil, Plus, RefreshCw, Send, Trash2, X } from '@lucide/vue';
import { trans as $t } from 'laravel-vue-i18n';
import { computed, ref } from 'vue';

import UserAvatar from '@/Components/Avatars/UserAvatar.vue';
import UsersAvatarGroup from '@/Components/Avatars/UsersAvatarGroup.vue';
import RecordPage, {
  type RecordAction,
  type RecordFact,
  type RecordPageSection,
} from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, RecordAlert, type RecordNextAction } from '@/Components/Patterns';
import { Button } from '@/Components/ui/button';
import SegmentedToggle from '@/Components/ui/control/SegmentedToggle.vue';
import { surveyStatuses } from '@/Constants/statusIcons';
import {
  SurveyApprovalHistory,
  SurveyComparisonSummary,
  SurveyComparisonView,
  SurveyDecisionDialog,
  SurveyQuestionsEditor,
  SurveyResultsTab,
  SurveySummaryTab,
  useSurveyEditor,
  type SurveyComparisonData,
  type QuestionTypeOption,
  type SurveyDetail,
  type SurveyScaleOptions,
} from '@/Features/Admin/Surveys';
import type { SurveyDecisionChoice } from '@/Features/Admin/Surveys/SurveyDecisionDialog.vue';
import { ApprovalDecision, ModelEnum, SurveyStatus } from '@/Types/enums';
import { formatDateTime } from '@/Utils/dateTime';
import { deleteDialog } from '@/Utils/deleteDialog';
import { entityText } from '@/Utils/entityText';

const props = defineProps<{
  survey: SurveyDetail;
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  comparison?: SurveyComparisonData | null;
  limeSurveyConfigured: boolean;
}>();

const decisionOpen = ref(false);
const decisionChoice = ref<SurveyDecisionChoice>('approved');
const unsavedSubmitOpen = ref(false);
const deleteOpen = ref(false);

const canEditQuestions = computed(() => props.survey.is_editable && props.survey.can.update);
const totalQuestionCount = computed(() =>
  props.survey.sections.reduce((sum, section) => sum + section.questions.length, 0),
);

const questionsState = useSurveyEditor({
  saveUrl: () => route('surveys.syncQuestions', props.survey.id),
  draftKey: () => `survey:${props.survey.id}`,
  initialSections: () => props.survey.sections,
  questionTypes: () => props.questionTypes,
  scales: () => props.scales,
  editable: canEditQuestions,
  kind: 'survey',
  revision: () => props.survey.content_revision,
  extraPayload: (_settings, revision) => ({ revision }),
  onValidationError: () => {
    questionsView.value = 'survey';
    currentSection.value = 'questions';
  },
});

const isSuperAdmin = computed(() => Boolean(usePage().props.auth?.user?.isSuperAdmin));

const currentSection = ref(questionsState.restoredFromDraft.value ? 'questions' : 'summary');
const { leaveDialogOpen } = questionsState;

type QuestionsView = 'survey' | 'comparison';

const questionsView = ref<QuestionsView>('survey');
const questionsViews = computed<{ value: QuestionsView; label: string }[]>(() => [
  { value: 'survey', label: $t('surveys.singular') },
  { value: 'comparison', label: $t('surveys.comparison.title') },
]);

function showComparison(): void {
  questionsView.value = 'comparison';
  currentSection.value = 'questions';
}

const isPublishFailed = computed(
  () => props.survey.status === SurveyStatus.Approved && props.survey.sync_status === 'failed',
);

const latestRejectionNote = computed(() => {
  const rejected = props.survey.approvals.find(
    (approval) => approval.reverted_at === null && approval.decision === ApprovalDecision.Rejected,
  );
  return rejected?.notes ?? null;
});

const hasAlert = computed(
  () =>
    isPublishFailed.value ||
    props.survey.status === SurveyStatus.Rejected ||
    Boolean(props.survey.template?.is_newer_available),
);

const templateFactText = computed(() =>
  props.survey.template
    ? $t('surveys.template.name_and_version', {
        name: props.survey.template.name,
        number: String(props.survey.template.number),
      })
    : '',
);

const periodLabel = computed(() => {
  const { starts_at: startsAt, ends_at: endsAt } = props.survey;
  if (startsAt && endsAt) {
    return `${formatDateTime(startsAt)} – ${formatDateTime(endsAt)}`;
  }
  if (startsAt) {
    return $t('surveys.facts.from_date', { date: formatDateTime(startsAt) });
  }
  if (endsAt) {
    return $t('activity_requests.until.until_period_end', { date: formatDateTime(endsAt) });
  }
  return $t('surveys.facts.no_period');
});

const recordFacts = computed<RecordFact[]>(() => {
  const list: RecordFact[] = [];

  if (props.survey.tenant) {
    list.push({
      key: 'tenant',
      label: $t('forms.fields.tenant'),
      value: props.survey.tenant.shortname,
    });
  }

  if (props.survey.template) {
    list.push({ key: 'template', label: $t('surveys.template.singular') });
  }

  if (props.comparison) {
    list.push({ key: 'comparison', label: $t('surveys.comparison.fact') });
  }

  list.push(
    {
      key: 'period',
      label: $t('visak.statistics.period'),
      value: periodLabel.value,
    },
    {
      key: 'anonymity',
      label: $t('surveys.facts.anonymity'),
      value: props.survey.is_anonymous
        ? $t('surveys.facts.anonymous_yes')
        : $t('surveys.facts.anonymous_no'),
    },
    {
      key: 'listed',
      label: $t('surveys.facts.public_list'),
      value: props.survey.is_listed ? $t('common.yes') : $t('common.no'),
    },
    {
      key: 'questions',
      label: $t('surveys.tabs.questions'),
      value: String(totalQuestionCount.value),
    },
  );

  if (props.survey.author) {
    list.push({ key: 'author', label: $t('surveys.facts.author') });
  }

  if (props.survey.approvers) {
    list.push({ key: 'approvers', label: $t('surveys.facts.approvers') });
  }

  if (props.survey.is_published) {
    const stats = props.survey.response_stats;
    list.push({
      key: 'responses',
      label: $t('surveys.results.responses'),
      value: stats ? String(stats.completed) : '—',
    });
  }

  return list;
});

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'summary', label: $t('surveys.tabs.summary') },
  { value: 'questions', label: $t('surveys.tabs.questions'), count: totalQuestionCount.value },
  ...(props.survey.can.viewResults
    ? [{ value: 'results', label: $t('shell.palette.results') }]
    : []),
  ...(props.survey.approvals.length > 0
    ? [
        {
          value: 'approvals',
          label: $t('surveys.tabs.approval'),
          count: props.survey.approvals.length,
        },
      ]
    : []),
]);

const primaryAction = computed<RecordAction | undefined>(() => {
  const { status, can, can_approve: canApprove, limesurvey_url: publicUrl } = props.survey;

  if (
    (status === SurveyStatus.Draft || status === SurveyStatus.Rejected) &&
    can.requestApproval &&
    totalQuestionCount.value > 0
  ) {
    return { key: 'request-approval', label: $t('surveys.actions.request_approval'), icon: Send };
  }

  if (status === SurveyStatus.PendingApproval && canApprove) {
    return { key: 'decide', label: $t('surveys.actions.approve'), icon: Check };
  }

  if (isPublishFailed.value && can.resync && props.limeSurveyConfigured) {
    return { key: 'resync', label: $t('surveys.actions.retry_publish'), icon: RefreshCw };
  }

  if (status === SurveyStatus.Active && publicUrl) {
    return {
      key: 'open-survey',
      label: entityText('open', 'survey'),
      icon: ExternalLink,
      href: publicUrl,
      external: true,
    };
  }

  return undefined;
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [];

  if (props.survey.can.update) {
    actions.push({
      key: 'edit',
      role: 'edit',
      label: $t('common.edit'),
      icon: Pencil,
      href: route('surveys.edit', props.survey.id),
    });
  }

  actions.push({
    key: 'copy-link',
    group: 'view',
    label: props.survey.limesurvey_url
      ? $t('surveys.actions.copy_public_link')
      : $t('common.copy_link'),
    icon: Copy,
    clipboard: {
      text:
        props.survey.limesurvey_url ??
        (typeof window !== 'undefined'
          ? window.location.href
          : route('surveys.show', props.survey.id)),
    },
  });

  if (props.survey.can.resync && props.limeSurveyConfigured && !isPublishFailed.value) {
    actions.push({
      key: 'resync',
      group: 'work',
      label: props.survey.is_published
        ? $t('surveys.actions.refresh_stats')
        : $t('surveys.actions.retry_publish'),
      icon: RefreshCw,
    });
  }

  if (props.survey.can.delete) {
    actions.push({
      key: 'delete',
      role: 'delete',
      label: $t('common.delete'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

const nextActions = computed<RecordNextAction[]>(() => {
  const list: RecordNextAction[] = [];

  if (
    (props.survey.status === SurveyStatus.Draft || props.survey.status === SurveyStatus.Rejected) &&
    canEditQuestions.value &&
    totalQuestionCount.value === 0
  ) {
    list.push({
      key: 'add-first-question',
      label: $t('surveys.actions.add_first_question'),
      icon: Plus,
      attention: true,
      run: openQuestionsAndAdd,
    });
  }

  if (props.survey.status === SurveyStatus.PendingApproval && props.survey.can_approve) {
    list.push({
      key: 'reject',
      label: $t('reservations.actions.reject'),
      icon: X,
      run: () => openDecision('rejected'),
    });
  }

  return list;
});

function openQuestionsAndAdd(): void {
  questionsView.value = 'survey';
  currentSection.value = 'questions';
  questionsState.addQuestion();
}

function openDecision(choice: SurveyDecisionChoice): void {
  decisionChoice.value = choice;
  decisionOpen.value = true;
}

function postRequestApproval(): void {
  router.post(
    route('surveys.requestApproval', props.survey.id),
    { revision: questionsState.currentRevision() },
    { preserveScroll: true },
  );
}

function saveAndRequestApproval(): void {
  questionsState.saveQuestions(() => postRequestApproval());
}

function handleRecordAction(key: string): void {
  switch (key) {
    case 'request-approval':
      if (questionsState.isDirty.value) {
        unsavedSubmitOpen.value = true;
        return;
      }
      postRequestApproval();
      break;
    case 'decide':
      openDecision('approved');
      break;
    case 'resync':
      router.post(route('surveys.resync', props.survey.id), {}, { preserveScroll: true });
      break;
    case 'delete':
      deleteOpen.value = true;
      break;
  }
}

function deleteSurvey(): void {
  router.delete(route('surveys.destroy', props.survey.id));
}
</script>
