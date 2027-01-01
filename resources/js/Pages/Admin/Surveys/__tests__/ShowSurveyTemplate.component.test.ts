import { router, useForm, usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import { apiRequest } from '@/Composables/useApi';
import type {
  SurveyTemplateAbilities,
  SurveyTemplateDraft,
  SurveyTemplateKind,
  SurveyTemplateMeta,
  SurveyTemplateUsageData,
  SurveyTemplateVersionSummary,
  SurveyTreeSettings,
} from '@/Features/Admin/Surveys';
import {
  ALL_QUESTION_TYPES,
  makeServerQuestion,
  makeServerSection,
  makeTemplateMeta,
  makeTemplateVersion,
  TEST_SCALES,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { SurveyStatus, TenantType } from '@/Types/enums';

import ShowSurveyTemplate from '../ShowSurveyTemplate.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(),
  useApi: vi.fn(),
  useApiMutation: vi.fn(),
}));

const dialogAndSheetStubs = {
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
  Sheet: {
    props: ['open'],
    emits: ['update:open'],
    template: '<div v-if="open" data-testid="sheet-stub"><slot /></div>',
  },
  SheetContent: { template: '<div><slot /></div>' },
  SheetHeader: { template: '<div><slot /></div>' },
  SheetTitle: { template: '<h2><slot /></h2>' },
  SheetDescription: { template: '<p><slot /></p>' },
};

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

interface MockedForm {
  sections?: unknown[];
  revision?: number;
  settings?: SurveyTreeSettings | null;
  put: ReturnType<typeof vi.fn>;
  patch: ReturnType<typeof vi.fn>;
  transform: ReturnType<typeof vi.fn>;
}

const editorForm = (): MockedForm =>
  vi
    .mocked(useForm)
    .mock.results.map((r) => r.value as MockedForm)
    .find((form) => Array.isArray(form.sections))!;

describe('ShowSurveyTemplate', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    window.sessionStorage.clear();
    vi.mocked(usePage).mockReturnValue(
      createMockPage({ app: { url: '/mano/surveyTemplates/tpl-1' } }),
    );
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountPage(
    overrides: Partial<{
      template: SurveyTemplateMeta;
      kind: SurveyTemplateKind;
      draft: SurveyTemplateDraft;
      revision: number;
      latestVersion: SurveyTemplateVersionSummary | null;
      versions: SurveyTemplateVersionSummary[];
      is_dirty: boolean;
      can: SurveyTemplateAbilities;
      usage: SurveyTemplateUsageData;
    }> = {},
  ) {
    const kind = overrides.kind ?? 'survey';
    wrapper = mount(ShowSurveyTemplate, {
      props: {
        template: makeTemplateMeta({ kind }),
        kind,
        draft: {
          settings:
            kind === 'survey'
              ? {
                  description: { lt: 'Aprašymas', en: '' },
                  welcome_text: { lt: 'Sveiki', en: '' },
                  is_anonymous: true,
                }
              : null,
          sections: [
            makeServerSection({
              questions: [makeServerQuestion({ question: { lt: 'Klausimas', en: '' } })],
            }),
          ],
        },
        revision: 5,
        latestVersion: {
          id: 'ver-2',
          number: 2,
          created_at: '2026-09-02T10:00:00Z',
          author: 'Autorė',
        },
        versions: [
          { id: 'ver-2', number: 2, created_at: '2026-09-02T10:00:00Z', author: 'Autorė' },
          { id: 'ver-1', number: 1, created_at: '2026-09-01T10:00:00Z', author: 'Autorė' },
        ],
        is_dirty: true,
        can: { view: true, update: true, delete: true, restore: false, forceDelete: false },
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        assignableTenants: [{ id: 1, shortname: 'VU SA', type: TenantType.Pagrindinis }],
        canShareGlobally: true,
        usage: { surveys: [], hidden_count: 0, templates: [], hidden_template_count: 0 },
        ...overrides,
      },
      global: {
        stubs: {
          ...commonStubs,
          ...dialogAndSheetStubs,
          LocaleFlag: { template: '<span />' },
        },
      },
    });
    return wrapper;
  }

  const identityHeader = () => wrapper.get('[data-slot="record-identity"]');

  it('saves survey templates to surveyTemplates.content with revision and settings, never to surveys.syncQuestions', async () => {
    mountPage({ kind: 'survey', revision: 7 });

    await wrapper
      .get('[data-testid="template-settings-description"]')
      .setValue('Atnaujintas aprašymas');
    await wrapper.get('[data-testid="save-questions"]').trigger('click');

    const form = editorForm();
    expect(form.put).toHaveBeenCalledTimes(1);
    const savedUrl = String(form.put.mock.calls[0]?.[0] ?? '');
    expect(savedUrl).toContain('/mocked-route/surveyTemplates.content');
    expect(savedUrl).not.toContain('surveys.syncQuestions');
    expect(form.revision).toBe(7);
    expect(form.settings).toMatchObject({
      description: { lt: 'Atnaujintas aprašymas', en: '' },
      is_anonymous: true,
    });
  });

  it("keeps sending the revision it started from when fresh props bring a colleague's save it has not taken in", async () => {
    mountPage({ kind: 'survey', revision: 7 });
    await wrapper.get('[data-testid="template-settings-description"]').setValue('Mano tekstas');

    await wrapper.setProps({
      revision: 8,
      draft: {
        settings: {
          description: { lt: 'Kolegos tekstas', en: '' },
          welcome_text: { lt: 'Sveiki', en: '' },
          is_anonymous: true,
        },
        sections: [makeServerSection({ questions: [] })],
      },
    } as never);
    await wrapper.get('[data-testid="save-questions"]').trigger('click');

    expect(editorForm().revision).toBe(7);
  });

  it('does not publish or call itself saved when a colleague saved between the write and the reload', async () => {
    mountPage({ kind: 'survey', revision: 5 });
    await wrapper.get('[data-testid="template-settings-description"]').setValue('Mano tekstas');
    const form = editorForm();
    form.put.mockImplementationOnce(
      (_url: string, options?: { onSuccess?: () => void; onFinish?: () => void }) => {
        void wrapper.setProps({ revision: 7 } as never).then(() => {
          options?.onSuccess?.();
          options?.onFinish?.();
        });
      },
    );

    await wrapper.get('[data-testid="save-questions"]').trigger('click');
    await flushPromises();
    await wrapper.get('[data-testid="save-questions"]').trigger('click');

    expect(form.revision).toBe(5);
    expect(router.post).not.toHaveBeenCalled();
  });

  it('publishes after confirmation, offers save-and-publish when editor has unsaved changes, and surfaces publish errors', async () => {
    mountPage({ is_dirty: true });

    const publishButton = identityHeader()
      .findAll('button')
      .find((btn) => btn.text().includes('surveys.template.publish_version'));
    expect(publishButton).toBeDefined();

    // Editing locally switches primary action to "Išsaugoti ir paskelbti".
    await wrapper.get('[data-testid="add-question"]').trigger('click');
    const saveAndPublish = identityHeader()
      .findAll('button')
      .find((btn) => btn.text().includes('surveys.template.save_and_publish'));
    expect(saveAndPublish).toBeDefined();

    await saveAndPublish!.trigger('click');
    expect(wrapper.find('[data-testid="alert-dialog"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('surveys.template.save_and_publish_description');

    const form = editorForm();
    form.put.mockImplementationOnce((_url: string, options?: { onSuccess?: () => void }) => {
      void wrapper.setProps({ revision: 6 } as never).then(() => options?.onSuccess?.());
    });
    vi.mocked(router.post).mockImplementationOnce(((
      _url: string,
      _data: unknown,
      options?: { onError?: (errors: Record<string, string>) => void },
    ) => {
      options?.onError?.({ sections: 'Pridėk klausimų šiose skiltyse.' });
      return Promise.resolve();
    }) as never);

    await wrapper.get('[data-slot="confirm-dialog-action"]').trigger('click');
    await flushPromises();

    expect(form.put).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveyTemplates.content'),
      expect.any(Object),
    );
    expect(router.post).toHaveBeenCalledWith(
      expect.stringContaining('/mocked-route/surveyTemplates.publish'),
      { revision: 6 },
      expect.objectContaining({ preserveScroll: true }),
    );
    expect(wrapper.get('[data-testid="template-publish-error"]').text()).toContain(
      'Pridėk klausimų šiose skiltyse.',
    );
  });

  it('renders usage groups with hidden counts and previews versions on demand', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce(
      okResult(makeTemplateVersion({ id: 'ver-2', number: 2 })),
    );

    mountPage({
      usage: {
        surveys: [
          {
            id: 's-1',
            name: 'Rudens apklausa',
            tenant: 'VU SA',
            status: SurveyStatus.Active,
            version_number: 2,
            kind: 'survey',
            can_view: true,
          },
        ],
        hidden_count: 3,
        templates: [
          { id: 'tpl-2', name: 'Kitas šablonas', tenant: null, kind: 'survey', can_view: true },
        ],
        hidden_template_count: 2,
      },
    });

    await wrapper.get('[role="tab"][data-section="usage"]').trigger('click');
    expect(wrapper.findAll('[data-testid="usage-survey-row"]')).toHaveLength(1);
    expect(wrapper.get('[data-testid="usage-hidden-surveys"]').text()).toContain(
      'surveys.template.usage_hidden',
    );
    expect(wrapper.findAll('[data-testid="usage-template-row"]')).toHaveLength(1);
    expect(wrapper.get('[data-testid="usage-hidden-templates"]').text()).toContain(
      'surveys.template.usage_hidden',
    );

    await wrapper.get('[role="tab"][data-section="versions"]').trigger('click');
    await wrapper.get('[data-testid="preview-version-2"]').trigger('click');
    await flushPromises();

    expect(apiRequest).toHaveBeenCalledWith(
      expect.stringContaining('surveyTemplates.versions.show'),
    );
    expect(wrapper.get('[data-testid="version-preview-dialog"]').text()).toContain(
      'Kaip vertini kursą?',
    );
  });

  it('never renders the draft without can.update and loads the latest published version or shows unpublished', async () => {
    vi.mocked(apiRequest).mockResolvedValueOnce(
      okResult(makeTemplateVersion({ id: 'ver-2', number: 2 })),
    );

    mountPage({
      can: { view: true, update: false, delete: false, restore: false, forceDelete: false },
      draft: {
        settings: null,
        sections: [
          makeServerSection({
            questions: [makeServerQuestion({ question: { lt: 'Slaptas juodraštis', en: '' } })],
          }),
        ],
      },
    });
    await flushPromises();

    expect(wrapper.text()).not.toContain('Slaptas juodraštis');
    expect(wrapper.text()).toContain('Kaip vertini kursą?');
    expect(identityHeader().text()).not.toContain('surveys.template.publish_version');

    wrapper.unmount();
    mountPage({
      can: { view: true, update: false, delete: false, restore: false, forceDelete: false },
      latestVersion: null,
      versions: [],
    });

    expect(wrapper.find('[data-testid="template-readonly-unpublished"]').exists()).toBe(true);
  });
});
