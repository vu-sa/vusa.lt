import { router, useForm, usePage } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';

import type { QuestionTypeOption, SurveyDetail, SurveyQuestion } from '@/Components/Surveys';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { ApprovalDecision, SurveyQuestionType, SurveyStatus } from '@/Types/enums';

import ShowSurvey from '../ShowSurvey.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const QUESTION_TYPES: QuestionTypeOption[] = [
  { value: SurveyQuestionType.ShortText, label: 'Trumpas tekstas', hasOptions: false },
  { value: SurveyQuestionType.SingleChoice, label: 'Vienas pasirinkimas', hasOptions: true },
];

const alertDialogStubs = {
  AlertDialog: {
    props: ['open'],
    emits: ['update:open'],
    template: '<div v-if="open" data-testid="alert-dialog"><slot /></div>',
  },
  AlertDialogContent: { template: '<div><slot /></div>' },
  AlertDialogHeader: { template: '<div><slot /></div>' },
  AlertDialogTitle: { template: '<h2><slot /></h2>' },
  AlertDialogDescription: { template: '<p><slot /></p>' },
  AlertDialogFooter: { template: '<div><slot /></div>' },
  AlertDialogCancel: {
    template: '<button type="button" data-testid="alert-cancel"><slot /></button>',
  },
};

function makeQuestion(overrides: Partial<SurveyQuestion> = {}): SurveyQuestion {
  return {
    id: 'q-1',
    survey_question_template_id: null,
    title: 'Q1',
    type: SurveyQuestionType.ShortText,
    group_name: { lt: 'Klausimai', en: 'Questions' },
    question: { lt: 'Kaip sekasi?', en: 'How is it going?' },
    help: { lt: '', en: '' },
    options: null,
    is_required: false,
    order: 0,
    ...overrides,
  };
}

function makeSurvey(overrides: Partial<SurveyDetail> = {}): SurveyDetail {
  return {
    id: 'survey-1',
    tenant_id: 1,
    tenant: { id: 1, shortname: 'VU SA' },
    name: 'Rudens apklausa',
    description: 'Aprašymas',
    welcome_text: 'Sveiki',
    starts_at: null,
    ends_at: null,
    is_anonymous: true,
    is_listed: false,
    status: SurveyStatus.Draft,
    submission: 1,
    created_by_id: 'user-1',
    submitted_by_id: null,
    is_editable: true,
    is_published: false,
    can_approve: false,
    author: { id: 'user-1', name: 'Autorė Autorienė', profile_photo_path: null },
    approvers: [],
    limesurvey_survey_id: null,
    limesurvey_url: null,
    sync_status: null,
    sync_error_message: null,
    response_stats: null,
    stats_synced_at: null,
    questions: [makeQuestion()],
    approvals: [],
    can: {
      update: true,
      delete: true,
      requestApproval: true,
      resync: false,
    },
    ...overrides,
  };
}

interface MockedForm {
  questions: unknown[];
  put: ReturnType<typeof vi.fn>;
}

function lastCreatedForm(): MockedForm {
  return vi.mocked(useForm).mock.results.at(-1)?.value as MockedForm;
}

function triggerRouterBefore(event: unknown): void {
  (router as unknown as { __triggerBefore: (payload: unknown) => void }).__triggerBefore(event);
}

describe('ShowSurvey', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    window.sessionStorage.clear();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: '/mano/surveys/survey-1' } }));
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountPage(surveyOverrides: Partial<SurveyDetail> = {}, limeSurveyConfigured = true) {
    wrapper = mount(ShowSurvey, {
      props: {
        survey: makeSurvey(surveyOverrides),
        questionTypes: QUESTION_TYPES,
        questionTemplates: [],
        limeSurveyConfigured,
      },
      global: {
        stubs: {
          ...commonStubs,
          ...alertDialogStubs,
          LocaleFlag: { template: '<span />' },
          UserAvatar: { template: '<span />' },
        },
      },
    });

    return wrapper;
  }

  function identityHeader() {
    return wrapper.get('[data-slot="record-identity"]');
  }

  it('names the approvers, warns when there are none and drops them after the decision', async () => {
    mountPage({ approvers: [{ id: 'u-1', name: 'Ona Onaitė', profile_photo_path: null }] });
    expect(wrapper.text()).toContain('Ona Onaitė');

    await wrapper.setProps({ survey: makeSurvey({ approvers: [] }) });
    expect(wrapper.find('[data-testid="no-approvers"]').exists()).toBe(true);

    await wrapper.setProps({ survey: makeSurvey({ status: SurveyStatus.Active, approvers: null }) });
    expect(wrapper.find('[data-testid="no-approvers"]').exists()).toBe(false);
  });

  it('points to adding the first question instead of a primary action on an empty draft', () => {
    mountPage({ status: SurveyStatus.Draft, questions: [] });

    expect(identityHeader().text()).not.toContain('surveys.actions.request_approval');
    expect(wrapper.get('[data-slot="record-next-actions"]').text()).toContain('surveys.actions.add_first_question');
  });

  it('shows submit for approval as the primary action on draft with questions and hides it without permission', async () => {
    mountPage({ status: SurveyStatus.Draft });

    const submitButton = identityHeader().findAll('button').find(btn => btn.text().includes('surveys.actions.request_approval'));
    expect(submitButton).toBeDefined();

    await submitButton!.trigger('click');
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.requestApproval'),
      {},
      expect.objectContaining({ preserveScroll: true }),
    );

    wrapper.unmount();
    mountPage({
      status: SurveyStatus.Draft,
      can: { update: false, delete: false, requestApproval: false, resync: false },
    });
    expect(identityHeader().text()).not.toContain('surveys.actions.request_approval');
  });

  it('shows submit for approval and the rejection note on a rejected survey', () => {
    mountPage({
      status: SurveyStatus.Rejected,
      approvals: [
        {
          id: 'app-1',
          decision: ApprovalDecision.Rejected,
          step: 1,
          notes: 'Pataisyk pirmą klausimą',
          created_at: '2026-09-01T10:00:00Z',
          reverted_at: null,
          reverted_by_id: null,
          reversion_notes: null,
          user: { id: 'u-2', name: 'Ona', profile_photo_path: null },
        },
      ],
    });

    expect(identityHeader().text()).toContain('surveys.actions.request_approval');
    expect(wrapper.get('[data-testid="survey-rejected-alert"]').text()).toContain('Pataisyk pirmą klausimą');
    expect(wrapper.find('[role="tab"][data-section="approvals"]').exists()).toBe(true);
  });

  it('shows approve as the primary action when pending approval and can_approve is true', async () => {
    mountPage({
      status: SurveyStatus.PendingApproval,
      is_editable: false,
      can_approve: true,
      can: { update: false, delete: false, requestApproval: false, resync: false },
    });

    const approveButton = identityHeader().findAll('button').find(btn => btn.text().includes('surveys.actions.approve'));
    expect(approveButton).toBeDefined();

    await approveButton!.trigger('click');
    expect(wrapper.find('[data-slot="survey-decision-dialog"]').exists()).toBe(true);

    wrapper.unmount();
    mountPage({
      status: SurveyStatus.PendingApproval,
      is_editable: false,
      can_approve: false,
      can: { update: false, delete: false, requestApproval: false, resync: false },
    });
    expect(identityHeader().text()).not.toContain('surveys.actions.approve');
  });

  it('shows retry publish when approved with failed sync, and open survey link when active', async () => {
    mountPage({
      status: SurveyStatus.Approved,
      is_editable: false,
      sync_status: 'failed',
      sync_error_message: 'Nepavyko prisijungti',
      can: { update: false, delete: false, requestApproval: false, resync: true },
    });

    const retryButton = identityHeader().findAll('button').find(btn => btn.text().includes('surveys.actions.retry_publish'));
    expect(retryButton).toBeDefined();

    await retryButton!.trigger('click');
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.resync'),
      {},
      expect.objectContaining({ preserveScroll: true }),
    );

    wrapper.unmount();
    mountPage({
      status: SurveyStatus.Active,
      is_editable: false,
      is_published: true,
      limesurvey_url: 'https://surveys.vusa.lt/12345',
      can: { update: false, delete: false, requestApproval: false, resync: true },
    });

    const openLink = identityHeader().find('a[href="https://surveys.vusa.lt/12345"]');
    expect(openLink.exists()).toBe(true);
    expect(openLink.text()).toContain('surveys.actions.open_survey');

    wrapper.unmount();
    mountPage({
      status: SurveyStatus.Closed,
      is_editable: false,
      is_published: true,
      can: { update: false, delete: false, requestApproval: false, resync: false },
    });
    expect(identityHeader().text()).not.toContain('surveys.actions.open_survey');
    expect(identityHeader().text()).not.toContain('surveys.actions.request_approval');
  });

  it('renders the public list key fact matching is_listed', () => {
    mountPage({ is_listed: true });
    const facts = wrapper.get('[data-slot="record-facts"]').text();
    expect(facts).toContain('surveys.facts.public_list');
    expect(facts).toContain('surveys.facts.listed_yes');

    wrapper.unmount();
    mountPage({ is_listed: false });
    expect(wrapper.get('[data-slot="record-facts"]').text()).toContain('surveys.facts.listed_no');
  });

  it('keeps unsaved question edits across tab switches, guards navigation from summary, and saves before submitting', async () => {
    mountPage({ status: SurveyStatus.Draft });

    await wrapper.get('[role="tab"][data-section="questions"]').trigger('click');
    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);

    // Switch back to Summary tab: unsaved question state survives.
    await wrapper.get('[role="tab"][data-section="summary"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);

    // Navigating away while on Summary still triggers the unsaved guard.
    const navEvent = {
      detail: { visit: { method: 'get', prefetch: false, url: new URL('https://vusa.test/mano/surveys') } },
      preventDefault: vi.fn(),
    };
    triggerRouterBefore(navEvent);
    await nextTick();
    expect(navEvent.preventDefault).toHaveBeenCalledTimes(1);
    expect(wrapper.text()).toContain('surveys.editor.unsaved_leave_title');

    // Try submitting for approval from Summary tab: must prompt instead of posting silently.
    const submitButton = identityHeader().findAll('button').find(btn => btn.text().includes('surveys.actions.request_approval'))!;
    await submitButton.trigger('click');

    expect(router.post).not.toHaveBeenCalled();

    const form = lastCreatedForm();
    form.put.mockImplementationOnce((_url: string, options?: { onSuccess?: () => void }) => {
      options?.onSuccess?.();
    });

    const confirmButtons = wrapper.findAll('[data-slot="confirm-dialog-action"]');
    const saveAndSubmitButton = confirmButtons.find(btn => btn.text().includes('surveys.actions.save_and_submit'))!;
    await saveAndSubmitButton.trigger('click');

    expect(form.put).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.syncQuestions'),
      expect.any(Object),
    );
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.requestApproval'),
      {},
      expect.objectContaining({ preserveScroll: true }),
    );
  });
});
