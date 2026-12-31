import { describe, expect, it } from 'vite-plus/test';

import { dataFromTitle, suggestedTemplate } from '@/Components/AgendaItems/agendaTemplates';
import { staffEvaluationTemplate, studentRequestTemplate } from '@/mocks/agendaTemplates';

const schemas = [staffEvaluationTemplate, studentRequestTemplate];

describe('suggestedTemplate', () => {
  it.each([
    ['Studento prašymas dėl dalyko įskaitymo', 'student_request'],
    ['Dėl praktikos vietos keitimo', 'student_request'],
    ['Studento 2099999 prašymas', 'student_request'],
    ['Docentas, atestacija', 'staff_evaluation'],
    ['Studento prašymas dėl docentas dėstomo dalyko įskaitymo', 'student_request'],
  ])('reads "%s" as %s', (title, key) => {
    expect(suggestedTemplate(schemas, title)?.key).toBe(key);
  });

  it.each([
    'Individualiųjų studijų dalykų aprašų tvirtinimas',
    'Studentų apklausų rezultatai',
    'Antro kurso kursinių darbų temų tvirtinimas',
    'Klausimai',
    'Kita',
    '',
  ])('suggests nothing for "%s"', (title) => {
    expect(suggestedTemplate(schemas, title)).toBeNull();
  });
});

describe('dataFromTitle', () => {
  it('never copies the rest of the title into a template that may be public', () => {
    expect(
      dataFromTitle(studentRequestTemplate, 'Vardenio Pavardenio prašymas dėl dalyko įskaitymo'),
    ).toEqual({ category: 'course_credit', subject: null });
  });

  it('prefers the longer phrase', () => {
    const { category } = dataFromTitle(
      studentRequestTemplate,
      'Dėl išankstinės praktikos įskaitymo',
    );
    expect(category).toBe('practice_credit');
  });

  it('fills in a name of an always-private template, but not a sentence', () => {
    expect(
      dataFromTitle(staffEvaluationTemplate, 'Vardenis Pavardenis, docentas (atestacija)'),
    ).toMatchObject({
      full_name: 'Vardenis Pavardenis',
      position: 'Docentas',
      procedure: 'attestation',
    });
    expect(
      dataFromTitle(staffEvaluationTemplate, 'Dėl tvarkos, pagal kurią vyksta atestacija')
        .full_name,
    ).toBeNull();
  });
});
