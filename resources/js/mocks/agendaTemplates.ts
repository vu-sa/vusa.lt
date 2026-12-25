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
  fields: [
    field('procedure', 'Procedūra', { kind: 'select', required: true, options: [{ value: 'attestation', label: 'atestacija' }, { value: 'competition', label: 'konkursas pareigoms eiti' }] }),
    field('position', 'Pareigos', { kind: 'select', required: true, options: ['profesorius', 'docentas', 'asistentas', 'jaunesnysis asistentas', 'lektorius', 'mokslo darbuotojas'].map(label => ({ value: label, label })) }),
    field('full_name', 'Vardas ir pavardė', { required: true, help: 'Pilnas vardas ir pavardė, be inicialų.' }),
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
  fields: [field('year', 'Metai', { required: true })],
};
