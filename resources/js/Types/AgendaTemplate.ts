/** Mirrors `AgendaTemplateDefinition::schema()`: the server owns the fields, the editor only renders them. */
export interface AgendaTemplateField {
  key: string;
  kind: 'select' | 'text' | 'textarea';
  required: boolean;
  group: string | null;
  max_length: number | null;
  label: string;
  help: string | null;
  options: Array<{ value: string; label: string }>;
}

export interface AgendaTemplateSchema {
  key: string;
  fields: AgendaTemplateField[];
  replaces: string[];
}

export type AgendaTemplateData = Record<string, string | null>;
