import { describe, expect, it } from 'vite-plus/test';

import {
  agendaRowFromLine,
  newAgendaRow,
  templatedRowsPayload,
  type TemplatedAgendaRow,
} from '@/Components/AgendaItems/templatedAgendaRows';
import {
  publicTemplate,
  staffEvaluationTemplate,
  studentRequestTemplate,
} from '@/mocks/agendaTemplates';

describe('templatedAgendaRows', () => {
  it('sends privateFlags aligned index-by-index with filled rows and drops blank rows', () => {
    const rows: TemplatedAgendaRow[] = [
      { key: 'blank-plain', kind: 'other', title: '   ', is_private: true },
      {
        key: 'r1',
        kind: 'template',
        template: 'staff_evaluation',
        data: { full_name: 'Jonas Jonaitis', position: 'professor', procedure: 'attestation' },
        is_private: true,
      },
      {
        key: 'blank-tpl',
        kind: 'template',
        template: 'budget',
        data: { year: null, source: null },
        is_private: false,
      },
      { key: 'r2', kind: 'other', title: 'Vidaus klausimas', is_private: true },
      { key: 'r3', kind: 'other', title: 'Viešas klausimas', is_private: false },
      {
        key: 'r4',
        kind: 'template',
        template: 'budget',
        data: { year: '2027', source: 'budget' },
        is_private: true,
      },
    ];

    expect(templatedRowsPayload(rows)).toEqual({
      agendaItemTitles: [null, 'Vidaus klausimas', 'Viešas klausimas', null],
      templates: ['staff_evaluation', null, null, 'budget'],
      templateData: [
        { full_name: 'Jonas Jonaitis', position: 'professor', procedure: 'attestation' },
        null,
        null,
        { year: '2027', source: 'budget' },
      ],
      originItemIds: [null, null, null, null],
      privateFlags: [true, true, false, true],
      startTimes: [null, null, null, null],
      endTimes: [null, null, null, null],
    });
  });

  it('defaults new rows to private only for always-private templates', () => {
    expect(newAgendaRow(staffEvaluationTemplate).is_private).toBe(true);
    expect(newAgendaRow(publicTemplate).is_private).toBe(false);
    expect(newAgendaRow(null).is_private).toBe(false);
  });

  it('leaves names out of a public subject and keeps an unrecognised line as a plain item', () => {
    const line = (title: string) => ({ title, startTime: null, endTime: null });

    expect(
      agendaRowFromLine(
        studentRequestTemplate,
        line('Vardenio Pavardenio prašymas dėl dalyko įskaitymo'),
      ),
    ).toMatchObject({ kind: 'template', data: { category: 'course_credit', subject: null } });
    expect(agendaRowFromLine(studentRequestTemplate, line('Kiti reikalai'), true)).toMatchObject({
      kind: 'other',
      title: 'Kiti reikalai',
      is_private: true,
    });
  });

  it('carries the paste privacy flag onto non-always-private template rows', () => {
    const line = { title: '2027 biudžetas', startTime: '10:00', endTime: '10:30' };

    expect(agendaRowFromLine(publicTemplate, line, true).is_private).toBe(true);
    expect(agendaRowFromLine(publicTemplate, line, false).is_private).toBe(false);
    expect(agendaRowFromLine(staffEvaluationTemplate, line, false).is_private).toBe(true);
  });
});
