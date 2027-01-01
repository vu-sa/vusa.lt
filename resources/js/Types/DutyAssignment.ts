import type { ImageData } from '@/Types/media';
import type { DutyPronouns } from '@/Utils/String';

export interface AssignmentDuty {
  id: string | number;
  name?: unknown;
  email?: string | null;
  description?: unknown;
  contacts_grouping?: string | null;
  institution?: { name?: unknown } | null;
  types?: { id?: number | string | null }[] | null;
}

export interface AssignmentUser {
  id: string | number;
  name?: string | null;
  email?: string | null;
  phone?: string | null;
  facebook_url?: string | null;
  pronouns?: unknown;
  show_pronouns?: boolean;
  duty_pronouns?: DutyPronouns;
  profile_photo_path?: string | null;
  profile_photo_focal_point?: string | null;
}

export interface AssignmentTerm {
  created_at?: string | null;
  updated_at?: string | null;
  id: string;
  duty_id?: string | number;
  dutiable_id?: string | number;
  via_dutiable_id?: string | null;
  tenant_id?: number | null;
  start_date?: string | null;
  end_date?: string | null;
  study_programs?: {
    id: string;
    name: string;
    degree?: string | null;
    languages?: string[] | null;
  }[];
  study_degrees?: string[] | null;
  study_program_note?: unknown;
  languages?: string[] | null;
  description?: unknown;
  additional_email?: string | null;
  additional_photo?: string | null;
  additional_photo_focal_point?: string | null;
  photo_media?: ImageData | null;
  curator_lead_photo_media?: ImageData | null;
  use_original_duty_name?: boolean;
  duty?: AssignmentDuty | null;
  user?: AssignmentUser | null;
  dutiable?: AssignmentUser | null;
}

export interface UserWithPivot {
  duty_pronouns?: DutyPronouns;
  id: string | number;
  name: string;
  profile_photo_path?: string | null;
  pivot?: AssignmentTerm | null;
}

/** Someone whose term ended on the last day a now empty duty was held. */
export interface LastDutyMember {
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
  end_date: string;
}

export interface DutyWithUsers {
  id: string | number;
  name?: string | { lt?: string; en?: string } | null;
  description?: unknown;
  order?: number | null;
  email?: string | null;
  places_to_occupy?: number | null;
  is_active?: boolean;
  types?: { id?: number | string | null }[] | null;
  current_users?: UserWithPivot[];
  upcoming_users?: UserWithPivot[];
  previous_users?: UserWithPivot[];
  last_members?: LastDutyMember[];
}

export interface ExistingTerm {
  user_id: string;
  tenant_id?: number | null;
  via_dutiable_id?: string | null;
  start_date?: string | null;
  end_date?: string | null;
}

export interface DutyAssignmentPicker {
  terms: ExistingTerm[];
  delegatedSeatTenants: Record<string, number> | null;
}
