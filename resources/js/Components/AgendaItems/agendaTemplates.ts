import type {
  AgendaTemplateData,
  AgendaTemplateField,
  AgendaTemplateSchema,
} from '@/Types/AgendaTemplate';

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
