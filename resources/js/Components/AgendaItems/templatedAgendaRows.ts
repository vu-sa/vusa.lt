import { templateDataFor, type AgendaTemplateData, type AgendaTemplateSchema } from './agendaTemplates';

/** One row of an agenda whose body offers templates: filled in through one of them, or a plain title. */
export type TemplatedAgendaRow =
  | { key: string; kind: 'template'; template: string; data: AgendaTemplateData }
  | { key: string; kind: 'other'; title: string; is_private?: boolean };

let seed = 0;

/** A blank row for the chosen template, or a plain one for `null`. */
export function newAgendaRow(schema: AgendaTemplateSchema | null): TemplatedAgendaRow {
  const key = `row-new-${seed++}`;

  return schema
    ? { key, kind: 'template', template: schema.key, data: templateDataFor(schema, null) }
    : { key, kind: 'other', title: '' };
}

/** Rows the user typed something into, in order; blank rows are how the editor grows, not items. */
export function filledTemplatedRows(rows: TemplatedAgendaRow[]): TemplatedAgendaRow[] {
  return rows.filter(row => (row.kind === 'other'
    ? row.title.trim() !== ''
    : Object.values(row.data).some(value => Boolean(value?.trim()))));
}

/** The `agendaItems.store` payload: parallel arrays where a templated row has no title and a plain row no data. */
export function templatedRowsPayload(rows: TemplatedAgendaRow[]): { agendaItemTitles: Array<string | null>; templates: Array<string | null>; templateData: Array<AgendaTemplateData | null> } {
  const filled = filledTemplatedRows(rows);

  return {
    agendaItemTitles: filled.map(row => (row.kind === 'other' ? row.title.trim() : null)),
    templates: filled.map(row => (row.kind === 'template' ? row.template : null)),
    templateData: filled.map(row => (row.kind === 'template' ? trimmed(row.data) : null)),
  };
}

export function trimmed(data: AgendaTemplateData): AgendaTemplateData {
  return Object.fromEntries(Object.entries(data).map(([key, value]) => [key, value?.trim() || null]));
}
