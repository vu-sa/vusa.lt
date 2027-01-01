import { router, useForm, usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import type { SurveyComparisonData, SurveyDetail } from '@/Features/Admin/Surveys';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  TEST_SCALES,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { ApprovalDecision, SurveyStatus } from '@/Types/enums';

import ShowSurvey from '../ShowSurvey.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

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
    content_revision: 0,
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
    template: null,
    sections: [
      makeServerSection({
        questions: [
          makeServerQuestion({ question: { lt: 'Kaip sekasi?', en: 'How is it going?' } }),
        ],
      }),
    ],
    approvals: [],
    can: {
      update: true,
      delete: true,
      requestApproval: true,
      resync: false,
      viewResults: false,
    },
    ...overrides,
  };
}

interface MockedForm {
  sections: unknown[];
  put: ReturnType<typeof vi.fn>;
}

const lastCreatedForm = (): MockedForm =>
  vi.mocked(useForm).mock.results.at(-1)?.value as MockedForm;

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

  function mountPage(
    surveyOverrides: Partial<SurveyDetail> = {},
    limeSurveyConfigured = true,
    comparison: SurveyComparisonData | null = null,
  ) {
    wrapper = mount(ShowSurvey, {
      props: {
        survey: makeSurvey(surveyOverrides),
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        comparison,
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

  const identityHeader = () => wrapper.get('[data-slot="record-identity"]');

  it('shows the template fact (linked only when can_view) and the quiet newer-version notice', () => {
    mountPage({
      template: {
        version_id: 'ver-1',
        template_id: 'tpl-1',
        name: 'Metinė apklausa',
        number: 2,
        latest_number: 4,
        is_newer_available: true,
        can_view: true,
      },
    });

    expect(wrapper.get('[data-testid="survey-template-link"]').attributes('href')).toContain(
      'surveyTemplates.show',
    );
    expect(wrapper.get('[data-testid="survey-template-newer-notice"]').text()).toContain(
      'surveys.template.newer_available',
    );

    wrapper.unmount();
    mountPage({
      template: {
        version_id: 'ver-1',
        template_id: 'tpl-1',
        name: 'Metinė apklausa',
        number: 4,
        latest_number: 4,
        is_newer_available: false,
        can_view: false,
      },
    });

    expect(wrapper.find('[data-testid="survey-template-link"]').exists()).toBe(false);
    expect(wrapper.find('[data-testid="survey-template-name"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="survey-template-newer-notice"]').exists()).toBe(false);
  });

  it('names the approvers, warns when there are none and drops them after the decision', async () => {
    mountPage({ approvers: [{ id: 'u-1', name: 'Ona Onaitė', profile_photo_path: null }] });
    expect(wrapper.text()).toContain('Ona Onaitė');

    await wrapper.setProps({ survey: makeSurvey({ approvers: [] }) });
    expect(wrapper.find('[data-testid="no-approvers"]').exists()).toBe(true);

    await wrapper.setProps({
      survey: makeSurvey({ status: SurveyStatus.Active, approvers: null }),
    });
    expect(wrapper.find('[data-testid="no-approvers"]').exists()).toBe(false);
  });

  it('points to adding the first question instead of a primary action on an empty draft', () => {
    mountPage({ status: SurveyStatus.Draft, sections: [makeServerSection({ questions: [] })] });

    expect(identityHeader().text()).not.toContain('surveys.actions.request_approval');
    expect(identityHeader().text()).toContain('surveys.actions.add_first_question');
  });

  it('shows submit for approval as the primary action on draft with questions and hides it without permission', async () => {
    mountPage({ status: SurveyStatus.Draft });

    const submitButton = identityHeader()
      .findAll('button')
      .find((btn) => btn.text().includes('surveys.actions.request_approval'));
    expect(submitButton).toBeDefined();

    await submitButton!.trigger('click');
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.requestApproval'),
      { revision: 0 },
      expect.objectContaining({ preserveScroll: true }),
    );

    wrapper.unmount();
    mountPage({
      status: SurveyStatus.Draft,
      can: {
        update: false,
        delete: false,
        requestApproval: false,
        resync: false,
        viewResults: false,
      },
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
    expect(wrapper.get('[data-testid="survey-rejected-alert"]').text()).toContain(
      'Pataisyk pirmą klausimą',
    );
    expect(wrapper.find('[role="tab"][data-section="approvals"]').exists()).toBe(true);
  });

  it('shows approve as the primary action when pending approval and can_approve is true', async () => {
    mountPage({
      status: SurveyStatus.PendingApproval,
      is_editable: false,
      can_approve: true,
      can: {
        update: false,
        delete: false,
        requestApproval: false,
        resync: false,
        viewResults: false,
      },
    });

    const approveButton = identityHeader()
      .findAll('button')
      .find((btn) => btn.text().includes('surveys.actions.approve'));
    expect(approveButton).toBeDefined();

    await approveButton!.trigger('click');
    expect(wrapper.find('[data-slot="survey-decision-dialog"]').exists()).toBe(true);

    wrapper.unmount();
    mountPage({
      status: SurveyStatus.PendingApproval,
      is_editable: false,
      can_approve: false,
      can: {
        update: false,
        delete: false,
        requestApproval: false,
        resync: false,
        viewResults: false,
      },
    });
    expect(identityHeader().text()).not.toContain('surveys.actions.approve');
  });

  it('shows retry publish when approved with failed sync, and open survey link when active', async () => {
    mountPage({
      status: SurveyStatus.Approved,
      is_editable: false,
      sync_status: 'failed',
      sync_error_message: 'Nepavyko prisijungti',
      can: {
        update: false,
        delete: false,
        requestApproval: false,
        resync: true,
        viewResults: false,
      },
    });

    const retryButton = identityHeader()
      .findAll('button')
      .find((btn) => btn.text().includes('surveys.actions.retry_publish'));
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
      can: {
        update: false,
        delete: false,
        requestApproval: false,
        resync: true,
        viewResults: false,
      },
    });

    const openLink = identityHeader().find('a[href="https://surveys.vusa.lt/12345"]');
    expect(openLink.exists()).toBe(true);
    expect(openLink.text()).toContain('entity_actions.open:survey');
  });

  it('renders the public list key fact matching is_listed and sums questions across sections', () => {
    mountPage({
      is_listed: true,
      sections: [
        makeServerSection({ id: 'sec-1', questions: [makeServerQuestion({ id: 'q-1' })] }),
        makeServerSection({
          id: 'sec-2',
          order: 1,
          questions: [
            makeServerQuestion({ id: 'q-2', title: 'K2' }),
            makeServerQuestion({ id: 'q-3', title: 'K3' }),
          ],
        }),
      ],
    });
    const facts = wrapper.get('[data-slot="record-facts"]').text();
    expect(facts).toContain('surveys.facts.public_list');
    expect(facts).toContain('common.yes');
    expect(facts).toContain('3');
  });

  it('keeps unsaved question edits across tab switches, guards navigation from summary, and saves before submitting', async () => {
    mountPage({ status: SurveyStatus.Draft });

    await wrapper.get('[role="tab"][data-section="questions"]').trigger('click');
    await wrapper.get('[data-testid="add-question"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);

    await wrapper.get('[role="tab"][data-section="summary"]').trigger('click');
    expect(wrapper.findAll('[data-testid="editable-question-item"]')).toHaveLength(2);

    const navEvent = {
      detail: {
        visit: { method: 'get', prefetch: false, url: new URL('https://vusa.test/mano/surveys') },
      },
      preventDefault: vi.fn(),
    };
    triggerRouterBefore(navEvent);
    await nextTick();
    expect(navEvent.preventDefault).toHaveBeenCalledTimes(1);
    expect(wrapper.text()).toContain('surveys.editor.unsaved_leave_title');

    const submitButton = identityHeader()
      .findAll('button')
      .find((btn) => btn.text().includes('surveys.actions.request_approval'))!;
    await submitButton.trigger('click');
    expect(router.post).not.toHaveBeenCalled();

    const form = lastCreatedForm();
    form.put.mockImplementationOnce((_url: string, options?: { onSuccess?: () => void }) => {
      void wrapper
        .setProps({ survey: makeSurvey({ content_revision: 1 }) } as never)
        .then(() => options?.onSuccess?.());
    });

    const confirmButtons = wrapper.findAll('[data-slot="confirm-dialog-action"]');
    const saveAndSubmitButton = confirmButtons.find((btn) =>
      btn.text().includes('surveys.actions.save_and_submit'),
    )!;
    await saveAndSubmitButton.trigger('click');
    await flushPromises();

    expect(form.put).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.syncQuestions'),
      expect.any(Object),
    );
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveys.requestApproval'),
      { revision: 1 },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('shows the comparison with the template as a fact, a view of the questions and in the approval dialog', async () => {
    const none = { changed: 0, added: 0, removed: 0, moved: 0 };
    mountPage(
      { status: SurveyStatus.PendingApproval, can_approve: true, is_editable: false },
      true,
      {
        source: { name: { lt: 'Šablonas', en: '' }, number: 1 },
        counts: { questions: { ...none, changed: 2 }, sections: none, settings: 0 },
        is_anonymity_removed: true,
        settings: [],
        sections: [],
      },
    );

    expect(wrapper.findAll('[data-testid="comparison-anonymity"]').length).toBeGreaterThan(0);
    await wrapper.get('[data-testid="show-comparison"]').trigger('click');
    expect(wrapper.find('[data-testid="survey-comparison"]').exists()).toBe(true);
  });

  it('offers no comparison for a survey without templates', () => {
    mountPage();

    expect(wrapper.find('[data-testid="show-comparison"]').exists()).toBe(false);
  });
});
