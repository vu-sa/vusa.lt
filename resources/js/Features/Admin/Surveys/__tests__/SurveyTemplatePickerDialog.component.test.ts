import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { apiRequest } from '@/Composables/useApi';
import { commonStubs } from '@/tests/stubs';

import SurveyTemplatePickerDialog from '../SurveyTemplatePickerDialog.vue';
import type {
  SurveyTemplateChoice,
  SurveyTemplatePickerContext,
  SurveyTemplateVersionPayload,
} from '../types';
import { ALL_QUESTION_TYPES, makeTemplateChoice, makeTemplateVersion } from './testFixtures';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(),
  useApi: vi.fn(),
  useApiMutation: vi.fn(),
}));

const okResult = <T>(data: T) => ({
  ok: true,
  status: 200,
  headers: null,
  data,
  body: { success: true, data },
  message: null,
  errors: null,
  meta: null,
});

const failResult = (message = 'Server error') => ({
  ok: false,
  status: 500,
  headers: null,
  data: null,
  body: null,
  message,
  errors: null,
  meta: null,
});

describe('SurveyTemplatePickerDialog', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountPicker(
    props: {
      open?: boolean;
      context?: SurveyTemplatePickerContext;
      allowedKinds?: ('question' | 'section')[];
      initialKind?: 'question' | 'section';
    } = {},
  ) {
    wrapper = mount(SurveyTemplatePickerDialog, {
      props: {
        open: true,
        context: { surveyId: 'survey-1' },
        allowedKinds: ['question'],
        questionTypes: ALL_QUESTION_TYPES,
        locale: 'lt',
        ...props,
      },
      global: {
        stubs: {
          ...commonStubs,
        },
      },
    });
    return wrapper;
  }

  it('requests choices with survey_id, tenant_id, or no scope when shared, and groups by category', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce(
      okResult<SurveyTemplateChoice[]>([
        makeTemplateChoice({ id: 'tpl-1', name: 'Kursas', category: 'Kokybė' }),
        makeTemplateChoice({ id: 'tpl-2', name: 'Bendras', category: null }),
      ]),
    );

    mountPicker({ context: { surveyId: 'survey-9' }, allowedKinds: ['question'] });
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledWith(expect.stringContaining('survey_id=survey-9'));
    expect(apiRequest).toHaveBeenCalledWith(expect.stringContaining('kind=question'));
    expect(wrapper.find('[data-slot="form-segmented-control"]').exists()).toBe(false);
    expect(wrapper.findAll('[data-testid="template-category-group"]')).toHaveLength(2);
    expect(wrapper.text()).toContain('Kokybė');

    wrapper.unmount();
    vi.mocked(apiRequest).mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([]));
    mountPicker({ context: { tenantId: 4 }, allowedKinds: ['section'] });
    await flushPromises();

    expect(apiRequest).toHaveBeenLastCalledWith(expect.stringContaining('tenant_id=4'));
    expect(apiRequest).toHaveBeenLastCalledWith(expect.stringContaining('kind=section'));

    wrapper.unmount();
    vi.mocked(apiRequest).mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([]));
    mountPicker({ context: { tenantId: null }, allowedKinds: ['question'] });
    await flushPromises();

    const sharedUrl = vi.mocked(apiRequest).mock.calls.at(-1)?.[0] ?? '';
    expect(sharedUrl).not.toContain('tenant_id=');
    expect(sharedUrl).not.toContain('survey_id=');
  });

  it('shows kind switch when both kinds are allowed, handles error retry and empty state link', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce(failResult('Nepavyko'));

    mountPicker({ allowedKinds: ['question', 'section'] });
    await flushPromises();

    expect(wrapper.find('[data-slot="segmented-toggle"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="template-picker-error"]').exists()).toBe(true);

    vi.mocked(apiRequest).mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([]));
    await wrapper.get('[data-testid="template-picker-retry"]').trigger('click');
    await flushPromises();

    expect(wrapper.find('[data-testid="template-picker-empty"]').exists()).toBe(true);
    expect(wrapper.get('[data-testid="template-picker-manage-link"]').attributes('href')).toContain(
      'surveyTemplates.index',
    );

    vi.mocked(apiRequest).mockResolvedValueOnce(
      okResult<SurveyTemplateChoice[]>([
        makeTemplateChoice({ id: 'tpl-sec', kind: 'section', name: 'Praktikos skiltis' }),
      ]),
    );
    await wrapper.get('[data-testid="picker-kind-section"]').trigger('click');
    await flushPromises();

    expect(apiRequest).toHaveBeenLastCalledWith(expect.stringContaining('kind=section'));
    expect(wrapper.find('[data-testid="template-choice-tpl-sec"]').exists()).toBe(true);
  });

  it('loads the selected version via apiRequest and never inserts twice on double click', async () => {
    const choice = makeTemplateChoice({ id: 'tpl-1', version_id: 'ver-1' });
    const version = makeTemplateVersion({ id: 'ver-1', template_id: 'tpl-1' });
    let resolveVersion!: (value: ReturnType<typeof okResult<SurveyTemplateVersionPayload>>) => void;
    const pendingVersion = new Promise<ReturnType<typeof okResult<SurveyTemplateVersionPayload>>>(
      (resolve) => {
        resolveVersion = resolve;
      },
    );

    vi.mocked(apiRequest)
      .mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([choice]))
      .mockReturnValueOnce(pendingVersion);

    mountPicker({ allowedKinds: ['question'] });
    await flushPromises();

    const button = wrapper.get('[data-testid="template-choice-tpl-1"]');
    await button.trigger('click');
    await button.trigger('click');

    expect(apiRequest).toHaveBeenCalledTimes(2);
    resolveVersion(okResult(version));
    await flushPromises();

    expect(wrapper.emitted('select')).toHaveLength(1);
    expect(wrapper.emitted('select')?.[0]).toEqual([choice, version]);
  });
});
