import { templateDataFor, type AgendaTemplateData, type AgendaTemplateSchema } from './agendaTemplates';

/** One row of a templated agenda: a person to decide on, or a plain item such as procedure or other matters. */
export type TemplatedAgendaRow
  = | { key: string; kind: 'template'; data: AgendaTemplateData }
    | { key: string; kind: 'other'; title: string; is_private?: boolean };

let seed = 0;

export function emptyTemplatedRows(schema: AgendaTemplateSchema): TemplatedAgendaRow[] {
  return [{ key: `row-initial-${seed++}`, kind: 'template', data: templateDataFor(schema, null) }];
}

/** Rows the user typed something into, in order; blank rows are how the editor grows, not items. */
export function filledTemplatedRows(rows: TemplatedAgendaRow[]): TemplatedAgendaRow[] {
  return rows.filter(row => (row.kind === 'other'
    ? row.title.trim() !== ''
    : Object.values(row.data).some(value => Boolean(value?.trim()))));
}

/** The `agendaItems.store` payload: parallel arrays where a templated row has no title and a plain row no data. */
export function templatedRowsPayload(rows: TemplatedAgendaRow[]): { agendaItemTitles: Array<string | null>; templateData: Array<AgendaTemplateData | null> } {
  const filled = filledTemplatedRows(rows);

  return {
    agendaItemTitles: filled.map(row => (row.kind === 'other' ? row.title.trim() : null)),
    templateData: filled.map(row => (row.kind === 'template' ? trimmed(row.data) : null)),
  };
}

export function trimmed(data: AgendaTemplateData): AgendaTemplateData {
  return Object.fromEntries(Object.entries(data).map(([key, value]) => [key, value?.trim() || null]));
}
