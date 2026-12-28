import type { AgendaItemType } from '@/Types/enums';

/** Mirrors `AgendaTemplateDefinition::schema()`: the server owns the fields, the editor only renders them. */
export interface AgendaTemplateField {
  key: string;
  kind: 'select' | 'text' | 'textarea';
  required: boolean;
  group: string | null;
  max_length: number | null;
  label: string;
  help: string | null;
  /** Shown in the empty field. */
  example?: string | null;
  /** The next institution reads it too. */
  shared: boolean;
  /** `aliases`: other words a pasted, Lithuanian line may use for the option. */
  options: Array<{ value: string; label: string; aliases: string[] }>;
}

export interface AgendaTemplateSchema {
  key: string;
  label: string;
  /** The item can never be published; otherwise its editor decides. */
  always_private: boolean;
  title_hint: string;
  title_example: string;
  fields: AgendaTemplateField[];
  replaces: string[];
  /** Item types the template allows. */
  types: Array<`${AgendaItemType}`>;
  default_type: `${AgendaItemType}` | null;
  /** A filled-in item still needs someone to confirm it. */
  requires_confirmation: boolean;
  /** Item flags the template answers itself, so the form does not ask. */
  fixed: Partial<Record<string, boolean>>;
}

export type AgendaTemplateData = Record<string, string | null>;
