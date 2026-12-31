import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { commonStubs } from '@/tests/stubs';

import SurveyDecisionDialog, { type SurveyDecisionChoice } from '../SurveyDecisionDialog.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

describe('SurveyDecisionDialog', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.mocked(router.post).mockClear();
    vi.mocked(router.reload).mockClear();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountDialog(initialDecision: SurveyDecisionChoice = 'approved', submission = 2) {
    wrapper = mount(SurveyDecisionDialog, {
      props: {
        open: true,
        surveyId: 'survey-42',
        surveyName: 'Studijų kokybės apklausa',
        submission,
        initialDecision,
      },
      global: {
        stubs: commonStubs,
      },
    });

    return wrapper;
  }

  it('submits an approval decision with submission to approvals.store', async () => {
    mountDialog('approved', 3);

    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/mocked-route/approvals.store',
      {
        approvable_type: 'survey',
        approvable_id: 'survey-42',
        decision: 'approved',
        notes: null,
        step: 1,
        submission: 3,
      },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('requires non-empty notes before rejecting and posts trimmed notes with submission', async () => {
    mountDialog('rejected', 4);

    await wrapper.get('#survey-decision-notes').setValue('   ');
    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(router.post).not.toHaveBeenCalled();
    expect(wrapper.text()).toContain('surveys.approval.reject_notes_required');

    await wrapper.get('#survey-decision-notes').setValue('  Patikslink trečią klausimą  ');
    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/mocked-route/approvals.store',
      {
        approvable_type: 'survey',
        approvable_id: 'survey-42',
        decision: 'rejected',
        notes: 'Patikslink trečią klausimą',
        step: 1,
        submission: 4,
      },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('emits done and closes when the server accepts the decision', async () => {
    vi.mocked(router.post).mockImplementationOnce(((
      _url: string,
      _data: unknown,
      options: {
        onSuccess?: (page: { props: { flash: { error: string | null } } }) => void;
        onFinish?: () => void;
      },
    ) => {
      options.onSuccess?.({ props: { flash: { error: null } } });
      options.onFinish?.();
    }) as never);

    mountDialog('approved');
    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(wrapper.emitted('done')).toHaveLength(1);
    expect(wrapper.emitted('update:open')?.[0]).toEqual([false]);
    expect(router.reload).not.toHaveBeenCalled();
  });

  it('reloads props and does not emit done after a stale-submission error flash', async () => {
    vi.mocked(router.post).mockImplementationOnce(((
      _url: string,
      _data: unknown,
      options: {
        onSuccess?: (page: { props: { flash: { error: string | null } } }) => void;
        onFinish?: () => void;
      },
    ) => {
      options.onSuccess?.({ props: { flash: { error: 'surveys.flash.stale_submission' } } });
      options.onFinish?.();
    }) as never);

    mountDialog('approved', 1);
    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(wrapper.emitted('update:open')?.[0]).toEqual([false]);
    expect(wrapper.emitted('done')).toBeUndefined();
    expect(router.reload).toHaveBeenCalled();
  });
});
