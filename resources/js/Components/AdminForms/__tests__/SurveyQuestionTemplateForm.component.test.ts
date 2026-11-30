import { usePage, type InertiaForm } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { TemplateEdit, TenantOption } from '@/Components/Surveys';
import { ALL_QUESTION_TYPES, TEST_SCALES } from '@/Components/Surveys/__tests__/testFixtures';
import { createMockPage } from '@/tests/helpers/createMockPage';
import { commonStubs } from '@/tests/stubs';
import { SurveyQuestionType, TenantType } from '@/Types/enums';

import SurveyQuestionTemplateForm, { type TemplateFormData } from '../SurveyQuestionTemplateForm.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const TENANTS: TenantOption[] = [
  { id: 1, shortname: 'VU SA', type: TenantType.Pagrindinis },
];

describe('SurveyQuestionTemplateForm', () => {
  let wrapper: ReturnType<typeof mount>;

  beforeEach(() => {
    vi.clearAllMocks();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { url: '/mano/survey-question-templates/create' } }));
  });

  afterEach(() => {
    wrapper?.unmount();
  });

  function mountForm(template?: Partial<TemplateEdit>) {
    wrapper = mount(SurveyQuestionTemplateForm, {
      props: {
        template,
        assignableTenants: TENANTS,
        questionTypes: ALL_QUESTION_TYPES,
        scales: TEST_SCALES,
        canShareGlobally: true,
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

  it('defaults code to K1, exposes category with hint, omits visibility conditions, and supports new types', async () => {
    mountForm();

    expect((wrapper.get('[data-testid="question-code-input"]').element as HTMLInputElement).value).toBe('K1');
    expect(wrapper.find('[data-testid="template-category-input"]').exists()).toBe(true);
    expect(wrapper.text()).toContain('surveys.helpers.category');
    expect(wrapper.find('[data-testid="question-visibility-section"]').exists()).toBe(false);

    await wrapper.get('[data-testid="template-category-input"]').setValue('Studijų kokybė');
    await wrapper.get('#template-type').setValue(SurveyQuestionType.LikertMatrix);
    expect(wrapper.find('[data-testid="question-rows-section"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="scale-preset-select"]').exists()).toBe(true);

    await wrapper.get('form').trigger('submit');
    const emitted = wrapper.emitted('submit:form')?.at(-1)?.[0] as InertiaForm<TemplateFormData>;
    expect(emitted.title).toBe('K1');
    expect(emitted.category.lt).toBe('Studijų kokybė');
    expect(emitted.type).toBe(SurveyQuestionType.LikertMatrix);
    expect(emitted.rows).toHaveLength(2);
    expect(emitted.options).toHaveLength(5);
  });
});
