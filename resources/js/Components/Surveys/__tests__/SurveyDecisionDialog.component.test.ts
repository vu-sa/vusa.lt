import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { commonStubs } from '@/tests/stubs';

import SurveyDecisionDialog, { type SurveyDecisionChoice } from '../SurveyDecisionDialog.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

describe('SurveyDecisionDialog', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.mocked(router.post).mockClear();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountDialog(initialDecision: SurveyDecisionChoice = 'approved') {
    wrapper = mount(SurveyDecisionDialog, {
      props: {
        open: true,
        surveyId: 'survey-42',
        surveyName: 'Studijų kokybės apklausa',
        initialDecision,
      },
      global: {
        stubs: commonStubs,
      },
    });

    return wrapper;
  }

  it('submits an approval decision to approvals.store with approvable_type survey', async () => {
    mountDialog('approved');

    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(router.post).toHaveBeenCalledWith(
      '/mocked-route/approvals.store',
      {
        approvable_type: 'survey',
        approvable_id: 'survey-42',
        decision: 'approved',
        notes: null,
        step: 1,
      },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('requires non-empty notes before rejecting and posts trimmed notes once entered', async () => {
    mountDialog('rejected');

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
      },
      expect.objectContaining({ preserveScroll: true }),
    );
  });

  it('emits done and closes when the server accepts the decision', async () => {
    vi.mocked(router.post).mockImplementationOnce(((_url: string, _data: unknown, options: { onSuccess?: () => void; onFinish?: () => void }) => {
      options.onSuccess?.();
      options.onFinish?.();
    }) as never);

    mountDialog('approved');
    await wrapper.get('[data-testid="survey-decision-submit"]').trigger('click');

    expect(wrapper.emitted('done')).toHaveLength(1);
    expect(wrapper.emitted('update:open')?.[0]).toEqual([false]);
  });
});
