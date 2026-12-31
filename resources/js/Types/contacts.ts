/** One study programme or whole level on the curators tab, with everyone who looks after it. */
export interface CuratorSection {
  key: string;
  kind: 'program' | 'level' | 'other';
  name: string | null;
  degree: string | null;
  people: { contact_id: string; languages: string[]; note?: string | null }[];
}

/** A duty as a public contact card shows it. */
export type ContactDuty = App.Entities.Duty & {
  description?: string | null;
  contact_tenant?: string | null;
  /** Set when the name is in another language than the page. */
  name_locale?: string | null;
  languages?: string[] | null;
  pivot?: {
    additional_email?: string | null;
    use_original_duty_name?: boolean | null;
    description?: string | null;
    study_programs?: { id: string; name: string; degree?: string | null }[];
    study_degrees?: string[];
    study_program_note?: string | null;
  } | null;
};
