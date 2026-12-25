import type { AgendaTemplateSchema } from '@/Types/AgendaTemplate';

const field = (key: string, label: string, extra: Partial<AgendaTemplateSchema['fields'][number]> = {}): AgendaTemplateSchema['fields'][number] => ({
  key,
  label,
  kind: 'text',
  required: false,
  group: null,
  max_length: null,
  help: null,
  options: [],
  ...extra,
});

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
    field('full_name', 'Vardas ir pavardė', { required: true, help: 'Pilnas vardas ir pavardė, be inicialų.' }),
    field('position', 'Pareigos', { kind: 'select', required: true, options: ['Profesorius', 'Docentas', 'Asistentas', 'Jaunesnysis asistentas', 'Lektorius', 'Mokslo darbuotojas'].map(label => ({ value: label, label, aliases: [] })) }),
    field('procedure', 'Procedūra', { kind: 'select', required: true, options: [{ value: 'attestation', label: 'Atestacija', aliases: [] }, { value: 'competition', label: 'Konkursas pareigoms eiti', aliases: ['konkursas'] }] }),
    field('student_opinion', 'Studentų nuomonė', { kind: 'textarea', group: 'student_position', help: 'Kodėl studentai balsavo taip, kaip balsavo.' }),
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
    field('source', 'Šaltinis', { kind: 'select', group: 'funding', options: [{ value: 'budget', label: 'Biudžeto lėšos', aliases: [] }] }),
  ],
};
