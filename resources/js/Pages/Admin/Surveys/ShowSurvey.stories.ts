import { trans as $t } from 'laravel-vue-i18n';
import { expect, userEvent, within } from 'storybook/test';

import preview from '#storybook/preview';
import type { SurveyComparisonData, SurveyDetail } from '@/Features/Admin/Surveys';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  TEST_SCALES,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { router } from '@/mocks/inertia.storybook';
import { inDocsFrame } from '@/mocks/overlayStory';
import {
  isEditor,
  recordPageMeta,
  type RecordPageStoryMeta,
  type RecordStoryArgs,
} from '@/Pages/Admin/recordPageStory';
import { ApprovalDecision, SurveyQuestionType, SurveyStatus } from '@/Types/enums';

import ShowSurvey from './ShowSurvey.vue';

const none = { changed: 0, added: 0, removed: 0, moved: 0 };

const sampleComparison: SurveyComparisonData = {
  source: {
    name: { lt: 'Metinė dėstymo kokybės apklausa', en: 'Annual teaching survey' },
    number: 2,
  },
  counts: { questions: { ...none, changed: 1, added: 1 }, sections: none, settings: 0 },
  is_anonymity_removed: false,
  settings: [],
  sections: [
    {
      id: 'sec-1',
      status: 'same',
      is_moved: false,
      source: {
        name: { lt: 'Metinė dėstymo kokybės apklausa', en: 'Annual teaching survey' },
        number: 2,
      },
      title: { lt: 'Dėstymo kokybė', en: 'Teaching quality' },
      changes: [],
      questions: [
        {
          id: 'q-1',
          status: 'changed',
          is_moved: false,
          source: {
            name: { lt: 'Metinė dėstymo kokybės apklausa', en: 'Annual teaching survey' },
            number: 2,
          },
          code: 'K1',
          type: SurveyQuestionType.SingleChoice,
          text: { lt: 'Kaip vertini paskaitų aiškumą?', en: 'How clear were the lectures?' },
          changes: [
            {
              part: 'question',
              status: 'changed',
              old: { lt: 'Kaip vertini paskaitas?', en: 'How do you rate lectures?' },
              new: { lt: 'Kaip vertini paskaitų aiškumą?', en: 'How clear were the lectures?' },
            },
          ],
        },
      ],
    },
  ],
};

function makeSurvey(args: RecordStoryArgs, title: (short: string) => string): SurveyDetail {
  const editor = isEditor(args);
  const statuses: Record<string, SurveyStatus> = {
    pending: SurveyStatus.PendingApproval,
    rejected: SurveyStatus.Rejected,
    active: SurveyStatus.Active,
    publishFailed: SurveyStatus.Approved,
  };
  const status = statuses[args.state] ?? SurveyStatus.Draft;
  const publishFailed = args.state === 'publishFailed';

  return {
    id: 'survey-1',
    tenant_id: 1,
    tenant: { id: 1, shortname: 'VU SA MIF' },
    name: title('Rudens semestro dėstymo kokybės apklausa'),
    description: 'Renkame studentų atsiliepimus apie rudens semestro dalykų organizavimą.',
    welcome_text: 'Ačiū, kad skiri kelias minutes. Atsakymai yra anoniminiai.',
    starts_at: '2026-09-15 09:00:00',
    ends_at: '2026-10-05 23:55:00',
    is_anonymous: true,
    is_listed: true,
    status,
    submission: 1,
    content_revision: 3,
    created_by_id: 'user-1',
    submitted_by_id: status === SurveyStatus.Draft ? null : 'user-1',
    is_editable: status === SurveyStatus.Draft || status === SurveyStatus.Rejected,
    is_published: status === SurveyStatus.Active,
    can_approve: status === SurveyStatus.PendingApproval && editor,
    author: { id: 'user-1', name: 'Ona Onaitė', profile_photo_path: null },
    approvers:
      status === SurveyStatus.Active
        ? null
        : [
            { id: 'user-2', name: 'Jonas Jonaitis', profile_photo_path: null },
            { id: 'user-3', name: 'Gabija Petraitė', profile_photo_path: null },
          ],
    limesurvey_survey_id: status === SurveyStatus.Active ? 642819 : null,
    limesurvey_url: status === SurveyStatus.Active ? 'https://apklausos.vusa.lt/642819' : null,
    sync_status: status === SurveyStatus.Active ? 'synced' : publishFailed ? 'failed' : null,
    sync_error_message: null,
    response_stats:
      status === SurveyStatus.Active ? { completed: 86, incomplete: 14, total: 100 } : null,
    stats_synced_at: status === SurveyStatus.Active ? '2026-09-20T10:15:00Z' : null,
    template: {
      version_id: 'ver-2',
      template_id: 'tpl-1',
      name: 'Metinė dėstymo kokybės apklausa',
      number: 2,
      latest_number: 3,
      is_newer_available: status === SurveyStatus.Draft,
      can_view: true,
    },
    sections: [
      makeServerSection({
        id: 'sec-1',
        title: { lt: 'Dėstymo kokybė', en: 'Teaching quality' },
        questions: [
          makeServerQuestion({
            id: 'q-1',
            title: 'K1',
            type: SurveyQuestionType.SingleChoice,
            is_required: true,
            question: { lt: 'Kaip vertini paskaitų aiškumą?', en: 'How clear were the lectures?' },
            options: [
              { code: 'A1', label: { lt: 'Puikiai', en: 'Excellent' } },
              { code: 'A2', label: { lt: 'Gerai', en: 'Good' } },
              { code: 'A3', label: { lt: 'Reikia tobulinti', en: 'Needs work' } },
            ],
          }),
          makeServerQuestion({
            id: 'q-2',
            title: 'K2',
            type: SurveyQuestionType.LongText,
            question: { lt: 'Ką pasiūlytum patobulinti?', en: 'What would you improve?' },
          }),
        ],
      }),
    ],
    approvals:
      status === SurveyStatus.Rejected
        ? [
            {
              id: 'app-1',
              decision: ApprovalDecision.Rejected,
              step: 1,
              notes: 'Patikslink pirmo klausimo formuluotę, kad atitiktų fakulteto terminiją.',
              created_at: '2026-09-14T11:00:00Z',
              reverted_at: null,
              reverted_by_id: null,
              reversion_notes: null,
              user: { id: 'user-2', name: 'Jonas Jonaitis', profile_photo_path: null },
            },
          ]
        : [],
    can: {
      update: editor && (status === SurveyStatus.Draft || status === SurveyStatus.Rejected),
      delete: editor && status !== SurveyStatus.Active,
      requestApproval:
        editor && (status === SurveyStatus.Draft || status === SurveyStatus.Rejected),
      resync: editor && (status === SurveyStatus.Active || publishFailed),
      viewResults: status === SurveyStatus.Active,
    },
  };
}

/** Survey record page: summary, questions editor or comparison, approval history and live LimeSurvey results. */
const meta = preview.type<{ args: RecordStoryArgs }>().meta({
  ...recordPageMeta(ShowSurvey, {
    states: {
      draft: 'Draft',
      pending: 'Pending approval',
      rejected: 'Rejected',
      active: 'Active',
      publishFailed: 'Publishing failed',
    },
    tabs: ['summary', 'questions', 'results', 'approvals'],
    props: (args, title) => ({
      survey: makeSurvey(args, title),
      questionTypes: ALL_QUESTION_TYPES,
      scales: TEST_SCALES,
      comparison: args.state === 'pending' ? sampleComparison : null,
      limeSurveyConfigured: true,
    }),
  }),
  title: 'Admin/Surveys/Survey',
  component: ShowSurvey,
  tags: ['record-page'],
} as RecordPageStoryMeta);

export default meta;

export const Draft = meta.story();
export const PendingApproval = meta.story({ args: { state: 'pending' } });
export const Rejected = meta.story({ args: { state: 'rejected' } });
export const Active = meta.story({ args: { state: 'active' } });
export const Reader = meta.story({ args: { access: 'reader' } });
export const DarkCheck = meta.story({
  tags: ['dark-check'],
  globals: { theme: 'dark' },
  args: { state: 'pending' },
});

export const PublishingFailure = meta.story({
  args: { state: 'publishFailed' },
  play: async ({ canvasElement }) => {
    if (inDocsFrame()) return;

    const canvas = within(canvasElement);
    await expect(canvas.getByTestId('survey-publish-failed-alert')).toBeVisible();
    await userEvent.click(
      canvas.getByRole('button', { name: $t('surveys.actions.retry_publish') }),
    );
    await expect(router.post).toHaveBeenLastCalledWith(
      route('surveys.resync', 'survey-1'),
      {},
      {
        preserveScroll: true,
      },
    );
  },
});
