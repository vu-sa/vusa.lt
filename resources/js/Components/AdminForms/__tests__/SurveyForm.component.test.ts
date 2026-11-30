import { usePage, type InertiaForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { SurveyEdit, TenantOption } from '@/Components/Surveys';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { TenantType } from '@/Types/enums';

import SurveyForm, { type SurveyFormData } from '../SurveyForm.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const TENANTS: TenantOption[] = [
  { id: 1, shortname: 'VU SA', type: TenantType.Pagrindinis },
  { id: 2, shortname: 'VU SA MIF', type: TenantType.Padalinys },
];

describe('SurveyForm', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: '/mano/surveys/create' } }));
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

  it('defaults is_listed to false and submits true after checking the checkbox', async () => {
    mountForm();

    await wrapper.get('form').trigger('submit');
    expect(emittedForm().is_listed).toBe(false);

    await wrapper.get('[data-testid="survey-is-listed"]').trigger('click');
    await wrapper.get('form').trigger('submit');
    expect(emittedForm().is_listed).toBe(true);
  });

  it('preserves existing is_listed value when editing and allows unchecking it', async () => {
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

    expect(wrapper.text()).toContain('2026-09-15 14:30');
    expect(wrapper.text()).toContain('2026-09-30 23:55');

    await wrapper.get('form').trigger('submit');
    const submitted = emittedForm();
    expect(submitted.starts_at).toBe('2026-09-15 14:30:00');
    expect(submitted.ends_at).toBe('2026-09-30 23:55:00');
  });
});
