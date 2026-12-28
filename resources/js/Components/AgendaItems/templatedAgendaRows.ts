import type { PendingAgendaItem } from '@/Types/PendingAgendaItem';
import type { ParsedAgendaLine } from '@/Utils/parseAgendaText';

import {
  templateDataFor,
  templateFieldGroups,
  type AgendaTemplateData,
  type AgendaTemplateSchema,
} from './agendaTemplates';

/** One row of an agenda whose body offers templates: filled in through one of them, or a plain title. */
export type TemplatedAgendaRow = {
  key: string;
  startTime?: string | null;
  endTime?: string | null;
  is_private?: boolean;
} & (
  | {
      kind: 'template';
      template: string;
      data: AgendaTemplateData;
      originItemId?: string;
      originName?: string;
    }
  | { kind: 'other'; title: string }
);

let seed = 0;

/** A blank row for the chosen template, or a plain one for `null`. */
export function newAgendaRow(schema: AgendaTemplateSchema | null): TemplatedAgendaRow {
  const key = `row-new-${seed++}`;

  return schema
    ? {
        key,
        kind: 'template',
        template: schema.key,
        data: templateDataFor(schema, null),
        is_private: Boolean(schema.always_private),
      }
    : { key, kind: 'other', title: '', is_private: false };
}

/** A pasted line as a row to check: options it names are chosen, the rest goes to the first text field. */
export function agendaRowFromLine(
  schema: AgendaTemplateSchema,
  line: ParsedAgendaLine,
  isPrivate = false,
): TemplatedAgendaRow {
  const data = templateDataFor(schema, null);
  const { identity } = templateFieldGroups(schema);
  let rest = line.title;

  for (const field of identity.filter(({ kind }) => kind === 'select')) {
    // Longest first, or "jaunesnysis asistentas" would be read as "asistentas".
    const names = field.options
      .flatMap((option) =>
        [option.label, ...option.aliases].map((name) => ({ name, value: option.value })),
      )
      .sort((a, b) => b.name.length - a.name.length);
    for (const { name, value } of names) {
      const escaped = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      const pattern = new RegExp(`(?<!\\p{L})${escaped}(?!\\p{L})`, 'iu');
      if (pattern.test(rest)) {
        data[field.key] = value;
        rest = rest.replace(pattern, '');
        break;
      }
    }
  }

  const text = identity.find(({ kind }) => kind !== 'select');
  if (text) {
    data[text.key] = rest.replace(/^[\s,;:()–—-]+|[\s,;:()–—-]+$/g, '') || null;
  }

  return {
    key: `row-new-${seed++}`,
    kind: 'template',
    template: schema.key,
    data,
    startTime: line.startTime,
    endTime: line.endTime,
    is_private: Boolean(schema.always_private) || isPrivate,
  };
}

/** What a pasted line gives its identity fields, by the names people read; `value` is null where a required one is missing. */
export function recognisedFields(
  schema: AgendaTemplateSchema,
  line: ParsedAgendaLine,
): Array<{ label: string; value: string | null }> {
  const row = agendaRowFromLine(schema, line);
  const data = row.kind === 'template' ? row.data : {};

  return templateFieldGroups(schema)
    .identity.map((field) => ({
      label: field.label,
      value:
        field.options.find((option) => option.value === data[field.key])?.label ??
        data[field.key] ??
        null,
      required: field.required,
    }))
    .filter(({ value, required }) => value !== null || required)
    .map(({ label, value }) => ({ label, value }));
}

/** An item another body passed on, linked to the earlier one. Only its carried fields: the server refuses any other key. */
export function agendaRowFromPending(
  schema: AgendaTemplateSchema,
  item: PendingAgendaItem,
): TemplatedAgendaRow {
  return {
    key: `row-new-${seed++}`,
    kind: 'template',
    template: schema.key,
    data: { ...item.template_data },
    originItemId: item.id,
    originName: item.origin.name,
    is_private: Boolean(schema.always_private),
  };
}

/** Rows the user typed something into, in order; blank rows are how the editor grows, not items. */
export function filledTemplatedRows(rows: TemplatedAgendaRow[]): TemplatedAgendaRow[] {
  return rows.filter((row) =>
    row.kind === 'other'
      ? row.title.trim() !== ''
      : Object.values(row.data).some((value) => Boolean(value?.trim())),
  );
}

/** The `agendaItems.store` payload: parallel arrays where a templated row has no title and a plain row no data. */
export function templatedRowsPayload(rows: TemplatedAgendaRow[]): {
  agendaItemTitles: Array<string | null>;
  templates: Array<string | null>;
  templateData: Array<AgendaTemplateData | null>;
  originItemIds: Array<string | null>;
  privateFlags: boolean[];
  startTimes: Array<string | null>;
  endTimes: Array<string | null>;
} {
  const filled = filledTemplatedRows(rows);

  return {
    agendaItemTitles: filled.map((row) => (row.kind === 'other' ? row.title.trim() : null)),
    templates: filled.map((row) => (row.kind === 'template' ? row.template : null)),
    templateData: filled.map((row) => (row.kind === 'template' ? trimmed(row.data) : null)),
    originItemIds: filled.map((row) =>
      row.kind === 'template' ? (row.originItemId ?? null) : null,
    ),
    privateFlags: filled.map((row) => Boolean(row.is_private)),
    startTimes: filled.map((row) => row.startTime ?? null),
    endTimes: filled.map((row) => row.endTime ?? null),
  };
}

export function trimmed(data: AgendaTemplateData): AgendaTemplateData {
  return Object.fromEntries(
    Object.entries(data).map(([key, value]) => [key, value?.trim() || null]),
  );
}
