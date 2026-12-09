import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

import AgendaItemTemplateFields from '@/Components/AgendaItems/AgendaItemTemplateFields.vue';
import AgendaItemSheetForm from '@/Components/AgendaItems/AgendaItemSheetForm.vue';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import { templatedRowsPayload, type TemplatedAgendaRow } from '@/Components/AgendaItems/templatedAgendaRows';
import { createMockForm } from '@/tests/helpers/createMockForm';
import { commonStubs, stubSheetForm } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const field = (key: string, kind: 'select' | 'text' | 'textarea', extra: Partial<AgendaTemplateSchema['fields'][number]> = {}) => ({
  key,
  kind,
  required: false,
  group: null,
  max_length: null,
  label: key,
  help: null,
  options: [],
  ...extra,
});

const positions = Array.from({ length: 10 }, (_, index) => ({ value: `position_${index}`, label: `Pareigos ${index}` }));

const schema: AgendaTemplateSchema = {
  key: 'pak',
  replaces: ['description', 'student_position'],
  fields: [
    field('procedure', 'select', { required: true, options: [{ value: 'attestation', label: 'atestacija' }, { value: 'competition', label: 'konkursas' }] }),
    field('position', 'select', { required: true, options: positions }),
    field('full_name', 'text', { required: true }),
    field('student_opinion', 'textarea', { group: 'student_position' }),
  ],
};

describe('AgendaItemTemplateFields', () => {
  it('renders each field kind from the schema and emits a full data map', async () => {
    const wrapper = mount(AgendaItemTemplateFields, {
      props: { schema, 'modelValue': { procedure: null, position: null, full_name: null, student_opinion: null }, 'onUpdate:modelValue': vi.fn() },
      global: { stubs: commonStubs },
    });

    // Two options fit a segmented control; ten need a select.
    expect(wrapper.find('[data-testid="template-procedure-attestation"]').exists()).toBe(true);
    expect(wrapper.find('select#agenda-template-position').findAll('option')).toHaveLength(11);

    await wrapper.get('input#agenda-template-full_name').setValue('Žydrūnė Šimkūnaitė');
    const emitted = wrapper.emitted('update:modelValue')?.at(-1)?.[0];
    expect(emitted).toEqual({ procedure: null, position: null, full_name: 'Žydrūnė Šimkūnaitė', student_opinion: null });
  });

  it('asks for the reasoning only when the students voted against or abstained', async () => {
    const wrapper = mount(AgendaItemTemplateFields, {
      props: { schema, modelValue: {}, part: 'groups' },
      global: { stubs: commonStubs },
    });

    expect(wrapper.find('input#agenda-template-full_name').exists()).toBe(false);
    expect(wrapper.find('[data-testid="template-reasoning-hint"]').exists()).toBe(false);

    await wrapper.setProps({ reasoningExpected: true });
    expect(wrapper.find('[data-testid="template-reasoning-hint"]').exists()).toBe(true);
  });
});

describe('TemplatedAgendaRowsEditor', () => {
  it('posts person rows as template data and other rows as titles, skipping blank rows', async () => {
    const rows: TemplatedAgendaRow[] = [
      { key: 'a', kind: 'template', data: { procedure: 'attestation', position: 'position_1', full_name: ' Jonas Jonaitis ', student_opinion: null } },
      { key: 'b', kind: 'template', data: { procedure: null, position: null, full_name: null, student_opinion: null } },
      { key: 'c', kind: 'other', title: 'Kiti klausimai' },
    ];

    expect(templatedRowsPayload(rows)).toEqual({
      agendaItemTitles: [null, 'Kiti klausimai'],
      templateData: [{ procedure: 'attestation', position: 'position_1', full_name: 'Jonas Jonaitis', student_opinion: null }, null],
    });
  });

  it('shows a server error on the row it belongs to, counting only filled rows', () => {
    const wrapper = mount(TemplatedAgendaRowsEditor, {
      props: {
        schema,
        modelValue: [
          { key: 'blank', kind: 'template', data: { procedure: null, position: null, full_name: null } },
          { key: 'filled', kind: 'template', data: { procedure: null, position: null, full_name: 'J. Jonaitis' } },
        ],
        errors: { 'templateData.0.full_name': 'Įrašyk vardą ir pavardę be inicialų.' },
      },
      global: { stubs: commonStubs },
    });

    const [blank, filled] = wrapper.findAll('[data-testid="templated-agenda-row"]');
    expect(blank?.text()).not.toContain('be inicialų');
    expect(filled?.text()).toContain('be inicialų');
  });
});

describe('AgendaItemSheetForm with a template', () => {
  it('edits template data instead of the title and keeps the item private', async () => {
    const form = createMockForm({
      title: { lt: 'Jonas Jonaitis — profesorius (atestacija)', en: '' },
      is_private: true,
      public_title: { lt: '', en: '' },
      brought_by_students: false,
      description: { lt: '', en: '' },
      student_position: { lt: '', en: '' },
      template: 'pak',
      template_data: { procedure: 'attestation', position: 'position_0', full_name: 'Jonas Jonaitis' },
      votes: [],
    });
    const templateProps: Record<string, unknown> = { templateSchema: schema };
    const wrapper = mount(AgendaItemSheetForm, {
      props: { open: true, form: form as never, saveThen: vi.fn((callback: () => void) => callback()), ...templateProps },
      global: { stubs: { ...commonStubs, SheetForm: stubSheetForm, LocaleFlag: { template: '<span />' } } },
    });

    expect(wrapper.find('#agenda-item-title').exists()).toBe(false);
    expect(wrapper.find('#agenda-item-description').exists()).toBe(false);
    expect(wrapper.find('#agenda-item-private').exists()).toBe(false);
    expect(wrapper.find('[data-slot="agenda-item-privacy-locked"]').exists()).toBe(true);

    await wrapper.get('textarea#agenda-item-template-student_opinion').setValue('Dėstytojas vertinamas gerai.');
    await wrapper.get('form').trigger('submit');

    expect(form.template_data).toEqual({ procedure: 'attestation', position: 'position_0', full_name: 'Jonas Jonaitis', student_opinion: 'Dėstytojas vertinamas gerai.' });
  });
});
