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
      :overflow-actions
      actions-beside-title
      @action="handleRecordAction"
    >
      <template v-if="survey.author" #fact-author>
        <UsersFactList :users="[survey.author]" />
      </template>

      <template v-if="survey.approvers" #fact-approvers>
        <UsersFactList v-if="survey.approvers.length > 0" :users="survey.approvers" :inline-limit="2" />
        <div v-else data-testid="no-approvers">
          <p class="text-status-attention">
            {{ $t('surveys.facts.no_approvers') }}
          </p>
          <p class="mt-0.5 text-xs font-normal text-muted-foreground">
            {{ isSuperAdmin ? $t('surveys.facts.no_approvers_hint_admin') : $t('surveys.facts.no_approvers_hint') }}
          </p>
        </div>
      </template>

      <template v-if="hasAlert" #alert>
        <div
          v-if="isPublishFailed"
          class="flex items-start gap-3 border-l-2 border-status-danger bg-status-danger-surface px-4 py-3 text-sm"
          role="alert"
          data-testid="survey-publish-failed-alert"
        >
          <AlertCircle class="mt-0.5 size-4 shrink-0 text-status-danger" aria-hidden="true" />
          <div>
            <p class="font-semibold text-foreground">
              {{ $t('surveys.publishing.failed_title') }}
            </p>
            <p class="mt-0.5 text-muted-foreground">
              {{ $t('surveys.publishing.failed_hint') }}
            </p>
          </div>
        </div>

        <div
          v-else-if="survey.status === SurveyStatus.Rejected"
          class="flex items-start gap-3 border-l-2 border-status-danger bg-status-danger-surface px-4 py-3 text-sm"
          role="status"
          data-testid="survey-rejected-alert"
        >
          <AlertCircle class="mt-0.5 size-4 shrink-0 text-status-danger" aria-hidden="true" />
          <div>
            <p class="font-semibold text-foreground">
              {{ $t('surveys.approval.rejected_banner_title') }}
            </p>
            <p class="mt-0.5 whitespace-pre-line text-muted-foreground">
              {{ latestRejectionNote || $t('surveys.approval.rejected_banner_default') }}
            </p>
          </div>
        </div>
      </template>

      <template v-if="nextActions.length > 0" #next-actions>
        <RecordNextActions :actions="nextActions" />
      </template>

      <template #summary>
        <div class="max-w-4xl space-y-10">
          <div class="grid gap-10 xl:grid-cols-2 xl:gap-12">
            <OverviewSection variant="home" :title="$t('surveys.fields.description')" :icon="FileText">
              <p v-if="survey.description" class="whitespace-pre-line text-sm leading-relaxed text-foreground">
                {{ survey.description }}
              </p>
              <p v-else class="text-sm text-muted-foreground">
                {{ $t('surveys.helpers.description_empty') }}
              </p>
            </OverviewSection>

            <OverviewSection variant="home" :title="$t('surveys.fields.welcome_text')" :icon="MessageSquareQuote">
              <p v-if="survey.welcome_text" class="whitespace-pre-line text-sm leading-relaxed text-foreground">
                {{ survey.welcome_text }}
              </p>
              <p v-else class="text-sm text-muted-foreground">
                {{ $t('surveys.helpers.welcome_empty') }}
              </p>
            </OverviewSection>
          </div>

          <OverviewSection variant="home" :title="$t('surveys.sections.publishing')" :icon="Globe">
            <p
              v-if="!limeSurveyConfigured && !survey.is_published"
              class="border-l-2 border-status-attention bg-status-attention-surface px-4 py-3 text-sm text-foreground"
              data-testid="publishing-unavailable"
            >
              {{ $t('surveys.publishing.unavailable') }}
            </p>

            <p
              v-else-if="isPublishFailed"
              class="text-sm break-words text-muted-foreground"
              data-testid="publishing-failed-details"
            >
              {{ survey.sync_error_message || $t('surveys.publishing.no_error_details') }}
            </p>

            <p
              v-else-if="survey.status === SurveyStatus.Approved"
              class="border-l-2 border-status-info bg-status-info-surface px-4 py-3 text-sm text-foreground"
            >
              {{ $t('surveys.publishing.queued') }}
            </p>

            <p v-else-if="!survey.is_published" class="text-sm text-muted-foreground">
              {{ $t('surveys.publishing.not_published') }}
            </p>

            <div v-else class="space-y-4">
              <RuledGrid as="dl" :columns="{ base: 1, sm: 2, lg: 3 }">
                <div class="px-4 py-3">
                  <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
                    {{ $t('surveys.publishing.completed') }}
                  </dt>
                  <dd class="mt-1 text-lg font-semibold tabular-nums text-foreground">
                    {{ survey.response_stats?.completed ?? 0 }}
                  </dd>
                </div>
                <div class="px-4 py-3">
                  <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
                    {{ $t('surveys.publishing.incomplete') }}
                  </dt>
                  <dd class="mt-1 text-lg font-semibold tabular-nums text-foreground">
                    {{ survey.response_stats?.incomplete ?? 0 }}
                  </dd>
                </div>
                <div class="px-4 py-3">
                  <dt class="text-[11px] font-semibold uppercase tracking-[0.06em] text-muted-foreground">
                    {{ $t('surveys.publishing.total') }}
                  </dt>
                  <dd class="mt-1 text-lg font-semibold tabular-nums text-foreground">
                    {{ survey.response_stats?.total ?? 0 }}
                  </dd>
                </div>
              </RuledGrid>

              <dl class="divide-y divide-border border-y border-border text-sm">
                <div v-if="survey.limesurvey_url" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                  <dt class="text-muted-foreground">
                    {{ $t('surveys.publishing.public_link') }}
                  </dt>
                  <dd>
                    <a
                      :href="safeHref(survey.limesurvey_url)"
                      target="_blank"
                      rel="noopener noreferrer"
                      class="inline-flex items-center gap-1.5 font-medium text-brand underline underline-offset-4"
                    >
                      <span>{{ $t('surveys.actions.open_survey') }}</span>
                      <ExternalLink class="size-3.5" aria-hidden="true" />
                    </a>
                  </dd>
                </div>
                <div v-if="survey.limesurvey_survey_id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                  <dt class="text-muted-foreground">
                    {{ $t('surveys.publishing.survey_number') }}
                  </dt>
                  <dd class="font-mono tabular-nums text-foreground">
                    {{ survey.limesurvey_survey_id }}
                  </dd>
                </div>
                <div v-if="survey.stats_synced_at" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                  <dt class="text-muted-foreground">
                    {{ $t('surveys.publishing.last_updated') }}
                  </dt>
                  <dd class="tabular-nums text-foreground">
                    {{ formatDateTime(survey.stats_synced_at) }}
                  </dd>
                </div>
              </dl>
            </div>
          </OverviewSection>
        </div>
      </template>

      <template #questions>
        <SurveyQuestionsEditor
          :survey-id="survey.id"
          :initial-sections="survey.sections"
          :question-types
          :scales
          :question-templates
          :editable="canEditQuestions"
          :state="questionsState"
        />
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
      :confirm-label="$t('surveys.actions.leave_unsaved')"
      :cancel-label="$t('surveys.actions.stay')"
      destructive
      @confirm="questionsState.confirmLeave"
    />

    <ConfirmDialog
      v-model:open="deleteOpen"
      :title="$t('surveys.delete.title')"
      :description="$t('surveys.delete.description')"
      :confirm-label="$t('Ištrinti')"
      destructive
      @confirm="deleteSurvey"
    />
  </div>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { useClipboard } from '@vueuse/core';
import { trans as $t } from 'laravel-vue-i18n';
import {
  AlertCircle,
  Check,
  Copy,
  ExternalLink,
  FileText,
  Globe,
  MessageSquareQuote,
  Pencil,
  Plus,
  RefreshCw,
  Send,
  Trash2,
  X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';

import UsersFactList from '@/Components/Avatars/UsersFactList.vue';
import { RuledGrid } from '@/Components/Brand';
import RecordPage, { type RecordAction, type RecordFact, type RecordPageSection } from '@/Components/Layouts/RecordPage.vue';
import { ConfirmDialog, OverviewSection, RecordNextActions, type RecordNextAction } from '@/Components/Patterns';
import {
  SurveyApprovalHistory,
  SurveyDecisionDialog,
  SurveyQuestionsEditor,
  SurveyResultsTab,
  useSurveyEditor,
  type QuestionTypeOption,
  type SurveyDetail,
  type SurveyScaleOptions,
  type TemplateEdit,
} from '@/Components/Surveys';
import type { SurveyDecisionChoice } from '@/Components/Surveys/SurveyDecisionDialog.vue';
import { surveyStatuses } from '@/Constants/statusIcons';
import { ApprovalDecision, ModelEnum, SurveyStatus } from '@/Types/enums';
import { formatDateTime } from '@/Utils/dateTime';
import { safeHref } from '@/Utils/safeHref';

const props = defineProps<{
  survey: SurveyDetail;
  questionTypes: QuestionTypeOption[];
  scales: SurveyScaleOptions;
  questionTemplates: TemplateEdit[];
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
  surveyId: () => props.survey.id,
  initialSections: () => props.survey.sections,
  questionTypes: () => props.questionTypes,
  scales: () => props.scales,
  editable: canEditQuestions,
  onValidationError: () => {
    currentSection.value = 'questions';
  },
});

const isSuperAdmin = computed(() => Boolean(usePage().props.auth?.user?.isSuperAdmin));

const currentSection = ref(questionsState.restoredFromDraft.value ? 'questions' : 'summary');
const { leaveDialogOpen } = questionsState;

const isPublishFailed = computed(() =>
  props.survey.status === SurveyStatus.Approved && props.survey.sync_status === 'failed',
);

const latestRejectionNote = computed(() => {
  const rejected = props.survey.approvals.find(
    approval => approval.reverted_at === null && approval.decision === ApprovalDecision.Rejected,
  );
  return rejected?.notes ?? null;
});

const hasAlert = computed(() =>
  isPublishFailed.value || props.survey.status === SurveyStatus.Rejected,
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
    return $t('surveys.facts.until_date', { date: formatDateTime(endsAt) });
  }
  return $t('surveys.facts.no_period');
});

const recordFacts = computed<RecordFact[]>(() => {
  const list: RecordFact[] = [];

  if (props.survey.tenant) {
    list.push({
      key: 'tenant',
      label: $t('surveys.fields.tenant'),
      value: props.survey.tenant.shortname,
    });
  }

  list.push(
    {
      key: 'period',
      label: $t('surveys.facts.period'),
      value: periodLabel.value,
    },
    {
      key: 'anonymity',
      label: $t('surveys.facts.anonymity'),
      value: props.survey.is_anonymous ? $t('surveys.facts.anonymous_yes') : $t('surveys.facts.anonymous_no'),
    },
    {
      key: 'listed',
      label: $t('surveys.facts.public_list'),
      value: props.survey.is_listed ? $t('surveys.facts.listed_yes') : $t('surveys.facts.listed_no'),
    },
    {
      key: 'questions',
      label: $t('surveys.facts.question_count'),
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
      label: $t('surveys.facts.responses'),
      value: stats ? String(stats.completed) : '—',
    });
  }

  return list;
});

const tabs = computed<RecordPageSection[]>(() => [
  { value: 'summary', label: $t('surveys.tabs.summary') },
  { value: 'questions', label: $t('surveys.tabs.questions'), count: totalQuestionCount.value },
  ...(props.survey.can.viewResults ? [{ value: 'results', label: $t('surveys.tabs.results') }] : []),
  ...(props.survey.approvals.length > 0
    ? [{ value: 'approvals', label: $t('surveys.tabs.approval'), count: props.survey.approvals.length }]
    : []),
]);

const primaryAction = computed<RecordAction | undefined>(() => {
  const { status, can, can_approve: canApprove, limesurvey_url: publicUrl } = props.survey;

  if ((status === SurveyStatus.Draft || status === SurveyStatus.Rejected) && can.requestApproval && totalQuestionCount.value > 0) {
    return { key: 'request-approval', label: $t('surveys.actions.request_approval'), icon: Send };
  }

  if (status === SurveyStatus.PendingApproval && canApprove) {
    return { key: 'decide', label: $t('surveys.actions.approve'), icon: Check };
  }

  if (isPublishFailed.value && can.resync && props.limeSurveyConfigured) {
    return { key: 'resync', label: $t('surveys.actions.retry_publish'), icon: RefreshCw };
  }

  if (status === SurveyStatus.Active && publicUrl) {
    return { key: 'open-survey', label: $t('surveys.actions.open_survey'), icon: ExternalLink, href: publicUrl, external: true };
  }

  return undefined;
});

const overflowActions = computed<RecordAction[]>(() => {
  const actions: RecordAction[] = [];

  if (props.survey.can.update) {
    actions.push({
      key: 'edit',
      label: $t('Redaguoti'),
      icon: Pencil,
      href: route('surveys.edit', props.survey.id),
    });
  }

  actions.push({
    key: 'copy-link',
    label: props.survey.limesurvey_url ? $t('surveys.actions.copy_public_link') : $t('Kopijuoti nuorodą'),
    icon: Copy,
  });

  if (props.survey.can.resync && props.limeSurveyConfigured && !isPublishFailed.value) {
    actions.push({
      key: 'resync',
      label: props.survey.is_published ? $t('surveys.actions.refresh_stats') : $t('surveys.actions.retry_publish'),
      icon: RefreshCw,
    });
  }

  if (props.survey.can.delete) {
    actions.push({
      key: 'delete',
      label: $t('Ištrinti'),
      icon: Trash2,
      destructive: true,
    });
  }

  return actions;
});

const nextActions = computed<RecordNextAction[]>(() => {
  const list: RecordNextAction[] = [];

  if (
    (props.survey.status === SurveyStatus.Draft || props.survey.status === SurveyStatus.Rejected)
    && canEditQuestions.value
    && totalQuestionCount.value === 0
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
      label: $t('surveys.actions.reject'),
      icon: X,
      run: () => openDecision('rejected'),
    });
  }

  return list;
});

function openQuestionsAndAdd(): void {
  currentSection.value = 'questions';
  questionsState.addQuestion();
}

function openDecision(choice: SurveyDecisionChoice): void {
  decisionChoice.value = choice;
  decisionOpen.value = true;
}

function postRequestApproval(): void {
  router.post(route('surveys.requestApproval', props.survey.id), {}, { preserveScroll: true });
}

function saveAndRequestApproval(): void {
  questionsState.saveQuestions(() => postRequestApproval());
}

const { copy: copyUrl } = useClipboard({ legacy: true });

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
    case 'copy-link':
      void copyUrl(props.survey.limesurvey_url ?? window.location.href).then(() => {
        toast.success($t('common.link_copied'));
      });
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
