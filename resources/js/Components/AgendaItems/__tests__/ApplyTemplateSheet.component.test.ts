import { flushPromises, mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';

import ApplyTemplateSheet from '@/Components/AgendaItems/ApplyTemplateSheet.vue';
import { apiRequest } from '@/Composables/useApi';
import { staffEvaluationTemplate, studentRequestTemplate } from '@/mocks/agendaTemplates';
import { commonStubs } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));
vi.mock('@/Composables/useApi', () => ({ apiRequest: vi.fn() }));

const SheetForm = {
  props: ['description'],
  emits: ['submit', 'update:open'],
  template:
    '<form @submit.prevent="$emit(\'submit\')"><p>{{ description }}</p><slot /><slot name="footer" /></form>',
};

const request = ['student_request'];
const items = [
  { id: 'a', title: 'Dėl dalyko įskaitymo', templates: request },
  { id: 'b', title: 'Kitas klausimas', templates: request },
  { id: 'c', title: 'Dėl praktikos vietos', templates: request },
];

const factory = (selected = items) =>
  mount(ApplyTemplateSheet, {
    props: {
      open: true,
      items: selected,
      schemas: [staffEvaluationTemplate, studentRequestTemplate],
    },
    global: { stubs: { ...commonStubs, SheetForm } },
  });

const answer = (result: object) => vi.mocked(apiRequest).mockResolvedValueOnce(result as never);
const category = (wrapper: ReturnType<typeof factory>) =>
  wrapper.get<HTMLSelectElement>('select#apply-template-category');

describe('ApplyTemplateSheet', () => {
  beforeEach(() => vi.mocked(apiRequest).mockReset());

  it('saves one item, skips another and closes after the last', async () => {
    const wrapper = factory();
    expect(wrapper.text()).toContain('1 / 3');
    expect(category(wrapper).element.value).toBe('course_credit');

    answer({ ok: true });
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(vi.mocked(apiRequest).mock.calls[0]?.[1]).toEqual({
      method: 'PATCH',
      body: {
        template: 'student_request',
        template_data: { category: 'course_credit', subject: null },
        only_plain: true,
      },
    });
    expect(wrapper.emitted('saved')).toEqual([['a', 'student_request']]);
    expect(category(wrapper).element.value).toBe('');
    expect(wrapper.get('[data-testid="apply-template-save"]').attributes('disabled')).toBeDefined();

    await wrapper.get('[data-testid="apply-template-skip"]').trigger('click');
    expect(wrapper.text()).toContain('3 / 3');
    expect(category(wrapper).element.value).toBe('practice_arrangement');
    expect(apiRequest).toHaveBeenCalledTimes(1);

    await wrapper.get('[data-testid="apply-template-skip"]').trigger('click');
    expect(wrapper.emitted('update:open')).toEqual([[false]]);
  });

  it('cannot be closed while an answer is on its way', async () => {
    const wrapper = factory();
    let finish = (_result: never) => {};
    vi.mocked(apiRequest).mockReturnValueOnce(
      new Promise((resolve) => {
        finish = resolve;
      }),
    );
    await wrapper.get('form').trigger('submit');
    wrapper.getComponent(SheetForm).vm.$emit('update:open', false);
    expect(wrapper.emitted('update:open')).toBeUndefined();

    finish({ ok: true } as never);
    await flushPromises();
    expect(wrapper.emitted('saved')).toHaveLength(1);
    wrapper.getComponent(SheetForm).vm.$emit('update:open', false);
    expect(wrapper.emitted('update:open')).toEqual([[false]]);
  });

  it('stays on an item the server refused', async () => {
    const wrapper = factory();
    answer({
      ok: false,
      message: 'Neteisingi duomenys',
      errors: { 'template_data.subject': ['Studento numerio čia nerašyk.'] },
    });
    await wrapper.get('form').trigger('submit');
    await flushPromises();

    expect(wrapper.text()).toContain('1 / 3');
    expect(wrapper.text()).toContain('Studento numerio čia nerašyk.');
    expect(wrapper.text()).not.toContain('Neteisingi duomenys');
    expect(wrapper.emitted('saved')).toBeUndefined();
  });

  it('asks which template when several fit and leaves out items it is not offered for', async () => {
    const wrapper = factory([
      ...items,
      { id: 'd', title: 'Atestacija', templates: ['staff_evaluation'] },
    ]);

    expect(wrapper.find('select').exists()).toBe(false);
    await wrapper.get('[data-testid="apply-template-student_request"]').trigger('click');

    expect(wrapper.text()).toContain('1 / 3');
    expect(wrapper.find('[data-testid="apply-template-left"]').exists()).toBe(true);
  });
});
