/** A duty as a public contact card shows it. */
export type ContactDuty = App.Entities.Duty & {
  description?: string | null;
  contact_tenant?: string | null;
  languages?: string[] | null;
  pivot?: {
    additional_email?: string | null;
    use_original_duty_name?: boolean | null;
    description?: string | null;
    study_program?: { name?: string | null } | null;
    study_program_note?: string | null;
  } | null;
};
