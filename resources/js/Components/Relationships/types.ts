import type { InstitutionTypeLinkScope } from '@/Types/enums';

export type RelationshipSubject = 'institution' | 'type';

export interface RelationKindOption {
  value: string;
  label: string;
}

/** One link as seen from the record it is shown on. */
export interface RelationshipLinkRow {
  created_at?: string | null;
  updated_at?: string | null;
  id: number;
  other: { id: string; name: string | null; is_active?: boolean };
  direction: 'outgoing' | 'incoming';
  kind: string;
  kind_label: string;
  mutual: boolean;
  scope?: InstitutionTypeLinkScope;
  scope_label?: string;
  passes?: PassRules | null;
}

export interface RelationshipTypeOption {
  id: string;
  name: string;
  parent_id?: string | null;
}

/** `{template: {field: [values]}}`; an empty object passes every item of the template. */
export type PassRules = Record<string, Record<string, string[]>>;

export interface PassTemplateOption {
  key: string;
  label: string;
  filter: { key: string; label: string; options: Array<{ value: string; label: string }> } | null;
}
