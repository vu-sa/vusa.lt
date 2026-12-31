import type { AgendaTemplateSchema } from '@/Types/AgendaTemplate';

const field = (
  key: string,
  label: string,
  extra: Partial<AgendaTemplateSchema['fields'][number]> = {},
): AgendaTemplateSchema['fields'][number] => ({
  key,
  label,
  kind: 'text',
  required: false,
  group: null,
  max_length: null,
  help: null,
  shared: false,
  options: [],
  ...extra,
});

const position = { kind: 'textarea', group: 'student_position', max_length: 5000 } as const;

/** Mirrors `StaffEvaluationTemplate`; AgendaItemTemplateTest compares the fields. */
export const staffEvaluationTemplate: AgendaTemplateSchema = {
  key: 'staff_evaluation',
  label: 'Darbuotojo atestacija ar konkursas',
  always_private: true,
  title_hint: 'Pavadinimas sudaromas iš vardo, pareigų ir procedūros.',
  title_example: 'Minerva Makgonagal — profesorius (atestacija)',
  replaces: ['description', 'student_position'],
  types: ['voting', 'informational', 'deferred', 'withdrawn'],
  default_type: 'voting',
  requires_confirmation: true,
  fixed: { brought_by_students: false },
  fields: [
    field('full_name', 'Vardas ir pavardė', {
      required: true,
      help: 'Pilnas vardas ir pavardė, be inicialų.',
    }),
    field('position', 'Pareigos', {
      kind: 'select',
      required: true,
      options: [
        'Profesorius',
        'Docentas',
        'Asistentas',
        'Jaunesnysis asistentas',
        'Lektorius',
        'Mokslo darbuotojas',
      ].map((label) => ({ value: label, label, aliases: [] })),
    }),
    field('procedure', 'Procedūra', {
      kind: 'select',
      required: true,
      options: [
        { value: 'attestation', label: 'Atestacija', aliases: [] },
        { value: 'competition', label: 'Konkursas pareigoms eiti', aliases: ['konkursas'] },
      ],
    }),
    field('student_opinion', 'Studentų nuomonė', {
      ...position,
      shared: true,
      help: 'Kodėl studentai balsavo taip, kaip balsavo – ypač jei balsuota prieš ar susilaikyta.',
      example: 'Pritarėme: studentai vertina aiškias paskaitas ir greitą grįžtamąjį ryšį.',
    }),
    field('student_grounds', 'Studentų argumentai', {
      ...position,
      shared: true,
      help: 'Kuo grindžiama studentų pozicija: faktai, studentų atsiliepimai, apklausų rezultatai.',
      example: 'Apklausoje – 4,6 iš 5, atsakė 42 studentai.',
    }),
    field('evaluation_form_notes', 'Vertinimo formos pastabos', {
      ...position,
      help: 'Į ką atkreiptas dėmesys vertinimo formoje ir akademinės veiklos apraše.',
      example: 'Nenurodyta, kiek baigiamųjų darbų vadovauta.',
    }),
    field('other_members_arguments', 'Kitų komisijos narių argumentai', {
      ...position,
      help: 'Kaip savo sprendimą argumentavo kiti komisijos nariai.',
      example: 'Pirmininkas pabrėžė publikacijas užsienio žurnaluose.',
    }),
  ],
};

/** Not in the app: stands in for a second template, one whose items may be public. */
export const publicTemplate: AgendaTemplateSchema = {
  key: 'budget',
  label: 'Biudžeto klausimas',
  always_private: false,
  title_hint: 'Pavadinimas sudaromas iš metų.',
  title_example: '2027 m. biudžetas',
  replaces: ['description'],
  types: ['voting', 'informational'],
  default_type: null,
  requires_confirmation: false,
  fixed: {},
  fields: [
    field('year', 'Metai', { required: true }),
    field('source', 'Šaltinis', {
      kind: 'select',
      group: 'funding',
      options: [{ value: 'budget', label: 'Biudžeto lėšos', aliases: [] }],
    }),
  ],
};

/** Mirrors `StudentRequestTemplate`, with a few of its words. */
export const studentRequestTemplate: AgendaTemplateSchema = {
  key: 'student_request',
  label: 'Studento prašymas',
  always_private: false,
  title_hint: 'Pavadinimas sudaromas iš prašymo rūšies ir patikslinimo.',
  title_example: 'Studento prašymas — dalyko įskaitymas: Anglų kalba',
  replaces: [],
  types: ['voting', 'informational', 'deferred', 'withdrawn'],
  default_type: 'voting',
  requires_confirmation: false,
  fixed: {},
  fields: [
    field('category', 'Ko prašoma', {
      kind: 'select',
      required: true,
      options: [
        {
          value: 'course_credit',
          label: 'Dalyko įskaitymas',
          aliases: ['dalyko įskaitymo', 'dalykų įskaitymo'],
        },
        {
          value: 'practice_credit',
          label: 'Praktikos įskaitymas',
          aliases: ['praktikos įskaitymo', 'išankstinės praktikos įskaitymo'],
        },
        {
          value: 'practice_arrangement',
          label: 'Praktikos vieta ar atlikimas',
          aliases: ['praktikos vietos', 'išankstinės praktikos'],
        },
        {
          value: 'individual_plan',
          label: 'Individualus studijų planas',
          aliases: ['individualaus studijų plano'],
        },
        {
          value: 'thesis_change',
          label: 'Baigiamojo darbo tema ar vadovas',
          aliases: ['temos keitimo'],
        },
        { value: 'other', label: 'Kitas prašymas', aliases: [] },
      ],
    }),
    field('subject', 'Kas įskaitoma ar keičiama', {
      max_length: 255,
      help: 'Matoma viešai, todėl nerašyk studento vardo ir numerio.',
      example: 'Anglų kalba (IELTS)',
    }),
  ],
};
