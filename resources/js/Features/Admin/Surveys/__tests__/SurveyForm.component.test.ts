import { useForm, usePage, type InertiaForm } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { nextTick } from 'vue';

import { apiRequest } from '@/Composables/useApi';
import type {
  SurveyEdit,
  SurveyTemplateChoice,
  SurveyTemplateVersionPayload,
  TenantOption,
} from '@/Features/Admin/Surveys';
import {
  makeTemplateChoice,
  makeTemplateVersion,
} from '@/Features/Admin/Surveys/__tests__/testFixtures';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { TenantType } from '@/Types/enums';

import SurveyForm, { type SurveyFormData } from '../SurveyForm.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({
  apiRequest: vi.fn(),
  useApi: vi.fn(),
  useApiMutation: vi.fn(),
}));

const TENANTS: TenantOption[] = [
  { id: 1, shortname: 'VU SA', type: TenantType.Pagrindinis },
  { id: 2, shortname: 'VU SA MIF', type: TenantType.Padalinys },
];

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

describe('SurveyForm', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    Element.prototype.scrollIntoView = vi.fn();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: '/mano/surveys/create' } }));
    vi.mocked(apiRequest).mockResolvedValue(okResult<SurveyTemplateChoice[]>([]));
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountForm(survey?: Partial<SurveyEdit>) {
    wrapper = mount(SurveyForm, {
      props: {
        survey,
        assignableTenants: TENANTS,
      },
      global: {
        stubs: {
          ...commonStubs,
          LocaleFlag: { template: '<span />' },
          Teleport: true,
        },
      },
    });

    return wrapper;
  }

  function emittedForm(): InertiaForm<SurveyFormData> {
    const emitted = wrapper.emitted('submit:form');
    return emitted?.at(-1)?.[0] as InertiaForm<SurveyFormData>;
  }

  async function submitted() {
    await wrapper.get('form').trigger('submit');
    return emittedForm();
  }

  it('defaults is_listed to false and submits true after checking the checkbox', async () => {
    mountForm();
    await flushPromises();

    await wrapper.get('form').trigger('submit');
    expect(emittedForm().is_listed).toBe(false);

    await wrapper.get('[data-testid="survey-is-listed"]').trigger('click');
    await wrapper.get('form').trigger('submit');
    expect(emittedForm().is_listed).toBe(true);
  });

  it('hides template chooser on edit and preserves existing is_listed value', async () => {
    mountForm({
      id: 'survey-9',
      tenant_id: 2,
      name: { lt: 'Esama apklausa', en: 'Existing survey' },
      description: { lt: '', en: '' },
      welcome_text: { lt: '', en: '' },
      starts_at: null,
      ends_at: null,
      is_anonymous: true,
      is_listed: true,
    });

    expect(wrapper.find('[data-testid="start-from-template-section"]').exists()).toBe(false);

    await wrapper.get('form').trigger('submit');
    expect(emittedForm().is_listed).toBe(true);

    await wrapper.get('[data-testid="survey-is-listed"]').trigger('click');
    await wrapper.get('form').trigger('submit');
    expect(emittedForm().is_listed).toBe(false);
  });

  it('displays Vilnius wall-time dates verbatim and submits untouched values unchanged', async () => {
    mountForm({
      id: 'survey-12',
      tenant_id: 1,
      name: { lt: 'Rudens apklausa', en: 'Autumn survey' },
      description: { lt: '', en: '' },
      welcome_text: { lt: '', en: '' },
      starts_at: '2026-09-15 14:30:00',
      ends_at: '2026-09-30 23:55:00',
      is_anonymous: true,
      is_listed: false,
    });

    expect((wrapper.get('#survey-starts-at').element as HTMLInputElement).value).toContain(
      '2026-09-15 14:30',
    );
    expect((wrapper.get('#survey-ends-at').element as HTMLInputElement).value).toContain(
      '2026-09-30 23:55',
    );

    await wrapper.get('form').trigger('submit');
    const submitted = emittedForm();
    expect(submitted.starts_at).toBe('2026-09-15 14:30:00');
    expect(submitted.ends_at).toBe('2026-09-30 23:55:00');
  });

  it('prefills untouched settings from a chosen survey template without overwriting typed text and asks inline', async () => {
    const choice = makeTemplateChoice({
      id: 'tpl-s1',
      kind: 'survey',
      name: 'Semestro apklausa',
      version_id: 'ver-s1',
    });
    const version: SurveyTemplateVersionPayload = makeTemplateVersion({
      id: 'ver-s1',
      template_id: 'tpl-s1',
      tree: {
        settings: {
          description: { lt: 'Šablono aprašymas', en: 'Template desc' },
          welcome_text: { lt: 'Šablono pasisveikinimas', en: 'Template welcome' },
          is_anonymous: false,
        },
        sections: makeTemplateVersion().tree.sections,
      },
    });

    vi.mocked(apiRequest)
      .mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([choice]))
      .mockResolvedValueOnce(okResult(version));

    mountForm();
    await flushPromises();

    // Author types a custom description before choosing a template.
    await wrapper.get('#survey-description').setValue('Mano aprašymas');

    await wrapper.get('[data-testid="survey-template-select"]').setValue('ver-s1');
    await flushPromises();

    expect(wrapper.find('[data-testid="template-copy-summary"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="template-prefill-confirm"]').exists()).toBe(true);

    // Untouched welcome_text & anonymity were prefilled, typed description was kept.
    await wrapper.get('form').trigger('submit');
    expect(emittedForm().survey_template_version_id).toBe('ver-s1');
    expect(emittedForm().description.lt).toBe('Mano aprašymas');
    expect(emittedForm().welcome_text.lt).toBe('Šablono pasisveikinimas');
    expect(emittedForm().is_anonymous).toBe(false);

    // Accepting inline overwrite replaces typed text too.
    await wrapper.get('[data-testid="apply-template-settings"]').trigger('click');
    await wrapper.get('form').trigger('submit');
    expect(emittedForm().description.lt).toBe('Šablono aprašymas');
  });

  it('returns to an anonymous survey when a non-anonymous template is cleared again', async () => {
    const version = makeTemplateVersion({ id: 'ver-s1', template_id: 'tpl-s1' });
    version.tree.settings = {
      description: { lt: 'Šablono aprašymas', en: '' },
      welcome_text: { lt: '', en: '' },
      is_anonymous: false,
    };
    vi.mocked(apiRequest)
      .mockResolvedValueOnce(
        okResult<SurveyTemplateChoice[]>([
          makeTemplateChoice({ id: 'tpl-s1', kind: 'survey', version_id: 'ver-s1' }),
        ]),
      )
      .mockResolvedValueOnce(okResult(version));
    mountForm();
    await flushPromises();

    await wrapper.get('[data-testid="survey-template-select"]').setValue('ver-s1');
    await flushPromises();
    expect((await submitted()).is_anonymous).toBe(false);

    await wrapper.get('[data-testid="survey-template-select"]').setValue('');
    await flushPromises();
    expect(await submitted()).toMatchObject({
      is_anonymous: true,
      survey_template_version_id: null,
      description: { lt: '', en: '' },
    });
  });

  it('reloads choices when padalinys changes, clears an unavailable template with a plain note, and displays server errors', async () => {
    const choiceA = makeTemplateChoice({
      id: 'tpl-a',
      kind: 'survey',
      name: 'Padalinio A šablonas',
      version_id: 'ver-a',
    });
    const versionA = makeTemplateVersion({ id: 'ver-a', template_id: 'tpl-a' });

    vi.mocked(apiRequest)
      .mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([choiceA]))
      .mockResolvedValueOnce(okResult(versionA))
      .mockResolvedValueOnce(okResult<SurveyTemplateChoice[]>([]));

    mountForm();
    await flushPromises();

    await wrapper.get('[data-testid="survey-template-select"]').setValue('ver-a');
    await flushPromises();

    await wrapper.get('#survey-tenant').setValue('2');
    await flushPromises();

    expect(wrapper.find('[data-testid="template-cleared-notice"]').exists()).toBe(true);
    await wrapper.get('form').trigger('submit');
    expect(emittedForm().survey_template_version_id).toBeNull();

    const form = vi.mocked(useForm).mock.results.at(-1)?.value as {
      errors: Record<string, string>;
    };
    form.errors = { survey_template_version_id: 'Šablonas nepasiekiamas.' };
    await nextTick();
    expect(wrapper.get('[data-testid="start-from-template-section"]').text()).toContain(
      'Šablonas nepasiekiamas.',
    );
  });
});
