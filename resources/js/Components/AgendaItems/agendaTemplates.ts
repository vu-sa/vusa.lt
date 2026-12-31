import type {
  AgendaTemplateData,
  AgendaTemplateField,
  AgendaTemplateSchema,
} from '@/Types/AgendaTemplate';
import { hasStudentNumber } from '@/Utils/studentNumber';

export type { AgendaTemplateData, AgendaTemplateField, AgendaTemplateSchema };

/** Required fields filled: the frontend echo of `AgendaTemplateDefinition::isFilled()`. */
export function isTemplateFilled(
  schema: AgendaTemplateSchema,
  data: AgendaTemplateData | null | undefined,
): boolean {
  return schema.fields.every((field) => !field.required || Boolean(data?.[field.key]?.trim()));
}

/** Fields that identify the item come first; grouped fields (the student position) follow under their heading. */
export function templateFieldGroups(schema: AgendaTemplateSchema): {
  identity: AgendaTemplateField[];
  groups: Array<{ key: string; fields: AgendaTemplateField[] }>;
} {
  const identity = schema.fields.filter((field) => field.group === null);
  const groups = new Map<string, AgendaTemplateField[]>();

  for (const field of schema.fields) {
    if (field.group !== null) {
      groups.set(field.group, [...(groups.get(field.group) ?? []), field]);
    }
  }

  return { identity, groups: [...groups].map(([key, fields]) => ({ key, fields })) };
}

/** A full data map for the editor: every schema key present, so v-model never binds `undefined`. */
export function templateDataFor(
  schema: AgendaTemplateSchema,
  data: AgendaTemplateData | null | undefined,
): AgendaTemplateData {
  return Object.fromEntries(schema.fields.map((field) => [field.key, data?.[field.key] ?? null]));
}

export function optionLabel(
  field: AgendaTemplateField,
  value: string | null | undefined,
): string | null {
  return field.options.find((option) => option.value === value)?.label ?? null;
}

/** Options a Lithuanian text names in the select fields, and what is left of the text without them. */
export function recogniseOptions(
  schema: AgendaTemplateSchema,
  title: string,
): { data: AgendaTemplateData; rest: string } {
  const data = templateDataFor(schema, null);
  let rest = title;

  for (const field of templateFieldGroups(schema).identity) {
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

  return { data, rest: rest.replace(/^[\s,;:()–—-]+|[\s,;:()–—-]+$/g, '') };
}

const LOOKS_LIKE_A_NAME = /^\p{Lu}[\p{L}'’-]+(?: \p{Lu}[\p{L}'’-]+){1,3}$/u;

/** What a plain item's title already answers. Its leftover text may name a person, so only an always-private template takes it. */
export function dataFromTitle(schema: AgendaTemplateSchema, title: string): AgendaTemplateData {
  const { data, rest } = recogniseOptions(schema, title);
  const text = templateFieldGroups(schema).identity.find(({ kind }) => kind !== 'select');

  return text && schema.always_private && LOOKS_LIKE_A_NAME.test(rest)
    ? { ...data, [text.key]: rest }
    : data;
}

/** The template a plain item's title points to. A student number alone points to the student request. */
export function suggestedTemplate(
  schemas: AgendaTemplateSchema[],
  title: string,
): AgendaTemplateSchema | null {
  const matched = (schema: AgendaTemplateSchema): number => {
    const { data } = recogniseOptions(schema, title);
    const selects = schema.fields.filter((field) => field.required && field.options.length > 0);
    return selects.length ? selects.filter((field) => data[field.key]).length / selects.length : 0;
  };
  const [best] = schemas
    .map((schema) => ({ schema, share: matched(schema) }))
    .sort((a, b) => b.share - a.share);

  return (
    (best && best.share > 0 ? best.schema : undefined) ??
    schemas.find((schema) => schema.key === 'student_request' && hasStudentNumber(title)) ??
    null
  );
}
