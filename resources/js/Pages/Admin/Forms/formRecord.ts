/** Mirrors FormPresenter::record() and FormRegistrationsPresenter::panel(). */
export interface FormFieldChoice {
  value: string | number;
  label: string;
}

export interface FormRecordField {
  id: number;
  label: string;
  description: string | null;
  type: string;
  options: FormFieldChoice[];
  is_required: boolean;
  option_source: string | null;
}

export interface FormRecord {
  id: string;
  name: string;
  close_time: string | null;
  form_fields: FormRecordField[];
}

export interface FormRegistration {
  id: number;
  created_at: string;
  answers: Record<string, unknown>;
}

export interface RegistrationPanel {
  total: number;
  latest_at: string | null;
  rows: FormRegistration[];
  matching: number;
  page: number;
  per_page: number;
  search: string;
  sort: { id: string; desc: boolean };
  filters: Record<string, string[]>;
  institutions: { id: string; name: string }[];
}
