import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vite-plus/test';

import AgendaItemSheetForm from '@/Components/AgendaItems/AgendaItemSheetForm.vue';
import AgendaItemTemplateFields from '@/Components/AgendaItems/AgendaItemTemplateFields.vue';
import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import AgendaTemplateSheet from '@/Components/AgendaItems/AgendaTemplateSheet.vue';
import {
  agendaRowFromLine,
  templatedRowsPayload,
  type TemplatedAgendaRow,
} from '@/Components/AgendaItems/templatedAgendaRows';
import TemplatedAgendaRowsEditor from '@/Components/AgendaItems/TemplatedAgendaRowsEditor.vue';
import { publicTemplate } from '@/mocks/agendaTemplates';
import { createMockForm } from '@/tests/helpers/createMockForm';
import { commonStubs, stubSheetForm } from '@/tests/stubs';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

const field = (
  key: string,
  kind: 'select' | 'text' | 'textarea',
  extra: Partial<AgendaTemplateSchema['fields'][number]> = {},
) => ({
  key,
  kind,
  required: false,
  group: null,
  max_length: null,
  label: key,
  help: null,
  shared: false,
  options: [],
  ...extra,
});

const positions = Array.from({ length: 10 }, (_, index) => ({
  value: `position_${index}`,
  label: `Pareigos ${index}`,
  aliases: [],
}));

const schema: AgendaTemplateSchema = {
  key: 'staff_evaluation',
  label: 'Darbuotojo atestacija ar konkursas',
  always_private: true,
  title_hint: 'Sudaromas iš vardo.',
  title_example: 'Minerva Makgonagal — profesorius',
  replaces: ['description', 'student_position'],
  types: ['voting', 'informational', 'deferred', 'withdrawn'],
  default_type: 'voting',
  requires_confirmation: true,
  fixed: { brought_by_students: false },
  fields: [
    field('procedure', 'select', {
      required: true,
      options: [
        { value: 'attestation', label: 'atestacija', aliases: [] },
        { value: 'competition', label: 'konkursas pareigoms eiti', aliases: ['konkursas'] },
      ],
    }),
    field('position', 'select', { required: true, options: positions }),
    field('full_name', 'text', { required: true }),
    field('student_opinion', 'textarea', { group: 'student_position' }),
  ],
};

describe('AgendaItemTemplateFields', () => {
  it('renders each field kind from the schema and emits a full data map', async () => {
    const wrapper = mount(AgendaItemTemplateFields, {
      props: {
        schema,
        modelValue: { procedure: null, position: null, full_name: null, student_opinion: null },
        'onUpdate:modelValue': vi.fn(),
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.find('select#agenda-template-procedure').findAll('option')).toHaveLength(3);
    expect(wrapper.find('select#agenda-template-position').findAll('option')).toHaveLength(11);

    await wrapper.get('input#agenda-template-full_name').setValue('Žydrūnė Šimkūnaitė');
    const emitted = wrapper.emitted('update:modelValue')?.at(-1)?.[0];
    expect(emitted).toEqual({
      procedure: null,
      position: null,
      full_name: 'Žydrūnė Šimkūnaitė',
      student_opinion: null,
    });
  });
});

describe('TemplatedAgendaRowsEditor', () => {
  it('posts person rows as template data and other rows as titles, skipping blank rows', async () => {
    const rows: TemplatedAgendaRow[] = [
      {
        key: 'a',
        kind: 'template',
        template: 'staff_evaluation',
        data: {
          procedure: 'attestation',
          position: 'position_1',
          full_name: ' Jonas Jonaitis ',
          student_opinion: null,
        },
      },
      {
        key: 'b',
        kind: 'template',
        template: 'staff_evaluation',
        data: { procedure: null, position: null, full_name: null, student_opinion: null },
      },
      { key: 'c', kind: 'other', title: 'Kiti klausimai' },
    ];

    expect(templatedRowsPayload(rows)).toEqual({
      agendaItemTitles: [null, 'Kiti klausimai'],
      templates: ['staff_evaluation', null],
      originItemIds: [null, null],
      privateFlags: [false, false],
      templateData: [
        {
          procedure: 'attestation',
          position: 'position_1',
          full_name: 'Jonas Jonaitis',
          student_opinion: null,
        },
        null,
      ],
      startTimes: [null, null],
      endTimes: [null, null],
    });
  });

  it.each([
    [
      'Minerva Makgonagal — jaunesnysis asistentas (atestacija)',
      'Minerva Makgonagal',
      'junior',
      'attestation',
    ],
    [
      'Konkursas: Ona Kazlauskaitė-Petrė, asistentas',
      'Ona Kazlauskaitė-Petrė',
      'assistant',
      'competition',
    ],
    ['Jonas Jonaitis', 'Jonas Jonaitis', null, null],
  ])('reads the options named in a pasted line: %s', (title, fullName, position, procedure) => {
    const positioned = {
      ...schema,
      fields: schema.fields.map((item) =>
        item.key === 'position'
          ? {
              ...item,
              options: [
                { value: 'assistant', label: 'Asistentas', aliases: [] },
                { value: 'junior', label: 'Jaunesnysis asistentas', aliases: [] },
              ],
            }
          : item,
      ),
    };

    expect(
      agendaRowFromLine(positioned, { title, startTime: '10:00', endTime: null }),
    ).toMatchObject({
      template: 'staff_evaluation',
      data: { full_name: fullName, position, procedure },
      startTime: '10:00',
    });
  });

  it('shows a server error on the row it belongs to, counting only filled rows', () => {
    const wrapper = mount(TemplatedAgendaRowsEditor, {
      props: {
        schemas: [schema],
        modelValue: [
          {
            key: 'blank',
            kind: 'template',
            template: 'staff_evaluation',
            data: { procedure: null, position: null, full_name: null },
          },
          {
            key: 'filled',
            kind: 'template',
            template: 'staff_evaluation',
            data: { procedure: null, position: null, full_name: 'J. Jonaitis' },
          },
        ],
        errors: { 'templateData.0.full_name': 'Įrašyk vardą ir pavardę be inicialų.' },
      },
      global: { stubs: commonStubs },
    });

    const [blank, filled] = wrapper.findAll('[data-testid="templated-agenda-row"]');
    expect(blank?.text()).not.toContain('be inicialų');
    expect(filled?.text()).toContain('be inicialų');
  });

  const publicSchema: AgendaTemplateSchema = {
    ...schema,
    key: 'budget',
    label: 'Biudžetas',
    always_private: false,
    fields: [field('amount', 'text')],
  };

  it('shows an error on an ordinary row, and asks for a required field from any group', () => {
    const grouped: AgendaTemplateSchema = {
      ...publicSchema,
      fields: [
        field('amount', 'text'),
        field('source', 'select', { group: 'funding', required: true }),
        field('note', 'textarea', { group: 'funding' }),
      ],
    };
    const wrapper = mount(TemplatedAgendaRowsEditor, {
      props: {
        schemas: [grouped],
        modelValue: [
          { key: 'a', kind: 'other', title: 'Kiti klausimai' },
          {
            key: 'b',
            kind: 'template',
            template: 'budget',
            data: { amount: '100', source: null, note: null },
          },
        ],
        errors: { 'agendaItemTitles.0': 'Per ilgas pavadinimas.' },
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.findAll('[data-testid="templated-agenda-row"]')[0]!.text()).toContain(
      'Per ilgas pavadinimas.',
    );
    expect(wrapper.find('[data-field="source"]').exists()).toBe(true);
    expect(wrapper.find('[data-field="note"]').exists()).toBe(false);
  });

  it('starts with a choice of templates and adds a row for the chosen one', async () => {
    const wrapper = mount(TemplatedAgendaRowsEditor, {
      props: {
        schemas: [schema, publicSchema],
        modelValue: [],
        'onUpdate:modelValue': (rows: TemplatedAgendaRow[]) =>
          wrapper.setProps({ modelValue: rows }),
      },
      global: { stubs: commonStubs },
    });

    expect(wrapper.findAll('[data-testid="templated-agenda-row"]')).toHaveLength(0);
    expect(wrapper.findAll('[data-slot="action-choice-button"]')).toHaveLength(3);

    await wrapper.get('[data-testid="agenda-template-budget"]').trigger('click');
    expect(wrapper.find('[data-field="amount"]').exists()).toBe(true);
    expect(wrapper.find('[data-testid="templated-rows-private"]').exists()).toBe(false);

    await wrapper.get('[data-testid="agenda-template-staff_evaluation"]').trigger('click');
    await wrapper.get('[data-testid="agenda-template-plain"]').trigger('click');
    expect(
      wrapper
        .findAll('[data-testid="templated-agenda-row"]')
        .map((row) => row.attributes('data-kind')),
    ).toEqual(['template', 'template', 'other']);
    expect(wrapper.find('[data-testid="templated-rows-private"]').exists()).toBe(true);
  });
});

describe('AgendaTemplateSheet', () => {
  it('lists what the template asks for', () => {
    const wrapper = mount(AgendaTemplateSheet, {
      props: { open: true, schema },
      global: {
        stubs: {
          ...commonStubs,
          ...Object.fromEntries(
            ['Sheet', 'SheetContent', 'SheetHeader', 'SheetTitle'].map((name) => [
              name,
              { template: '<div><slot /></div>' },
            ]),
          ),
        },
      },
    });

    expect(wrapper.findAll('[data-testid="agenda-template-field"]')).toHaveLength(
      schema.fields.length,
    );
    expect(wrapper.get('[data-testid="agenda-template-privacy"]').text()).toContain(
      'private_short',
    );
    expect(wrapper.text()).toContain('atestacija · konkursas');
  });
});

describe('AgendaItemSheetForm with a template', () => {
  it('keeps the standard fields a template does not replace, and leaves the template’s texts to the page', () => {
    const form = createMockForm({
      title: { lt: '', en: '' },
      is_private: false,
      public_title: { lt: '', en: '' },
      description: { lt: '', en: '' },
      student_position: { lt: '', en: '' },
      template: publicTemplate.key,
      template_data: {},
      votes: [],
    });
    const wrapper = mount(AgendaItemSheetForm, {
      props: { open: true, form: form as never, saveThen: vi.fn(), templateSchema: publicTemplate },
      global: {
        stubs: { ...commonStubs, SheetForm: stubSheetForm, LocaleFlag: { template: '<span />' } },
      },
    });

    expect(wrapper.find('#agenda-item-description').exists()).toBe(false);
    expect(wrapper.find('#agenda-item-student-position').exists()).toBe(true);
    expect(wrapper.find('#agenda-item-template-source').exists()).toBe(false);
  });

  it('lets the editor decide on privacy when the template does not', () => {
    const form = createMockForm({
      title: { lt: '', en: '' },
      is_private: false,
      public_title: { lt: '', en: '' },
      description: { lt: '', en: '' },
      student_position: { lt: '', en: '' },
      template: 'staff_evaluation',
      template_data: {},
      votes: [],
    });
    const wrapper = mount(AgendaItemSheetForm, {
      props: {
        open: true,
        form: form as never,
        saveThen: vi.fn(),
        templateSchema: { ...schema, always_private: false },
      },
      global: {
        stubs: { ...commonStubs, SheetForm: stubSheetForm, LocaleFlag: { template: '<span />' } },
      },
    });

    expect(wrapper.find('[data-slot="agenda-item-privacy-locked"]').exists()).toBe(false);
    expect(wrapper.find('[data-slot="agenda-item-privacy"]').exists()).toBe(true);
  });

  it('edits template data instead of the title and keeps the item private', async () => {
    const form = createMockForm({
      title: { lt: 'Jonas Jonaitis — profesorius (atestacija)', en: '' },
      is_private: true,
      public_title: { lt: '', en: '' },
      brought_by_students: false,
      description: { lt: '', en: '' },
      student_position: { lt: '', en: '' },
      template: 'staff_evaluation',
      template_data: {
        procedure: 'attestation',
        position: 'position_0',
        full_name: 'Jonas Jonaitis',
      },
      votes: [],
    });
    const templateProps: Record<string, unknown> = { templateSchema: schema };
    const wrapper = mount(AgendaItemSheetForm, {
      props: {
        open: true,
        form: form as never,
        saveThen: vi.fn((callback: () => void) => callback()),
        ...templateProps,
      },
      global: {
        stubs: { ...commonStubs, SheetForm: stubSheetForm, LocaleFlag: { template: '<span />' } },
      },
    });

    expect(wrapper.find('#agenda-item-title').exists()).toBe(false);
    expect(wrapper.find('#agenda-item-description').exists()).toBe(false);
    expect(wrapper.find('#agenda-item-private').exists()).toBe(false);
    expect(wrapper.find('[data-slot="agenda-item-privacy-locked"]').exists()).toBe(true);

    await wrapper.get('input#agenda-item-template-full_name').setValue('Jonas Petraitis');
    form.template_data = {
      ...(form.template_data as object),
      student_opinion: 'Parašyta puslapyje, kol forma atidaryta.',
    };
    await wrapper.get('form').trigger('submit');

    expect(form.template_data).toEqual({
      procedure: 'attestation',
      position: 'position_0',
      full_name: 'Jonas Petraitis',
      student_opinion: 'Parašyta puslapyje, kol forma atidaryta.',
    });
  });
});
