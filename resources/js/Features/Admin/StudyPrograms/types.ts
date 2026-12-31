import type { DutyCadence, ServedCadence } from '@/Features/Admin/Occupancy';
import type { StudyLanguage } from '@/Utils/studyLanguages';

export interface ImportChange {
  field: 'state_code' | 'name_lt' | 'name_en' | 'degree' | 'tenant' | 'languages' | 'offered';
  from: string | null;
  to: string | null;
}

export interface ImportItem {
  key: string;
  state_code: string;
  name: string;
  name_en: string | null;
  degree: string | null;
  tenant: string | null;
  languages: StudyLanguage[] | null;
  language_note: string | null;
  restores: boolean;
  deregistered_on: string | null;
  changes: ImportChange[];
  programs: {
    id: string;
    name: string;
    degree: string;
    tenant: string | null;
    terms_count: number;
    kept: boolean;
  }[];
}

export interface UndecidedProgram {
  id: string;
  name: string;
  degree: string;
  tenant: string | null;
  terms_count: number;
  current_terms_count: number;
  candidates: string[];
  /** What a joined name such as "Medicina/Slauga" was split into; empty for an ordinary one. */
  parts: { state_codes: string[]; degrees: string[]; unrecognised: string[] };
}

/** A joined name whose every part was recognised. */
export interface CombinedProgram {
  key: string;
  id: string;
  name: string;
  tenant: string | null;
  terms_count: number;
  current_terms_count: number;
  state_codes: string[];
  degrees: string[];
}

export interface OfficialProgram {
  state_code: string;
  name: string;
  degree: string | null;
  tenant: string | null;
}

export interface ImportPreview {
  fingerprint: string;
  sources: {
    registry: { count: number; latest_change: string | null } | null;
    admission: {
      count: number;
      /** Listed programmes without exactly one state code. */ unmatched: string[];
    } | null;
  };
  undecided: UndecidedProgram[];
  combined: CombinedProgram[];
  new: ImportItem[];
  changed: ImportItem[];
  linked: ImportItem[];
  deregistered: ImportItem[];
  not_listed: {
    id: string;
    state_code: string;
    name: string;
    degree: string;
    tenant: string | null;
  }[];
  unchanged_count: number;
  official: OfficialProgram[];
  /** Choices for new programmes whose faculty the list left out. */
  tenants: { id: number; name: string }[];
}

export type ImportDecision =
  | { action: 'link'; state_code: string }
  | { action: 'split'; state_codes: string[]; degrees: string[] }
  | { action: 'retire' }
  | { action: 'leave' };

export interface StudyProgramTerm {
  id: string;
  start_date: string;
  end_date: string | null;
  study_program_note?: string | null;
  person: {
    id: string | null;
    name: string;
    pronouns: string | null;
    profile_photo_path: string | null;
    profile_photo_focal_point: string | null;
  };
  duty: { id: string | null; name: string; institution: string | null };
  use_original_duty_name: boolean;
  cadences: ServedCadence[];
}

/** `hidden_count`: terms on duties the viewer may not open. */
export interface StudyProgramUsage {
  terms: StudyProgramTerm[];
  cadences: DutyCadence[];
  hidden_count: number;
}
