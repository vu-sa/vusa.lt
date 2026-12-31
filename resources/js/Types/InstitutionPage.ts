import type { AvatarUser } from '@/Components/Avatars/UserAvatar.vue';
import type { SecretaryUser } from '@/Components/Institutions';
import type { MeetingSearchResult } from '@/Search/core/types';
import type { InstitutionActivityStatus } from '@/Types/InstitutionActivity';

export interface InstitutionPageMeeting {
  id: string;
  title: string;
  start_time: string;
  type?: string | null;
  vote_matches?: number;
  vote_mismatches?: number;
  incomplete_vote_data?: number;
  /** `Meeting::outcomeSummary()` for the reader, as the meetings index shows it. */
  outcome?: Partial<MeetingSearchResult>;
  agenda_items_count?: number;
  has_protocol?: boolean;
  has_report?: boolean;
  can_discard?: boolean;
}

interface InstitutionPageType {
  id: number;
  title?: string | null;
}

export interface InstitutionPageData {
  is_active: boolean;
  id: string | number;
  name: string;
  description?: string | null;
  types: InstitutionPageType[];
  managers: AvatarUser[];
  secretaries?: SecretaryUser[];
  sharepointPath: string | null;
  sharepointFolderUrl?: string | null;
  has_public_meetings?: boolean;
  governance_scope?: string;
  duties_count: number;
  meetings_count: number;
  problems_count?: number;
  related_institutions_count: number;
  /** Own or type files exist; without them the Failai tab gives way to an "add" action. */
  has_files?: boolean;
  files_count?: number;
}

export interface InstitutionOverviewData {
  /** Whether this institution's scope carries tracked activity conditions (RepMetricSettings). */
  tracks_periodicity?: boolean;
  /** Null when withheld: the meetings it is read off are not public and the reader has no access. */
  activity_status: InstitutionActivityStatus | null;
  current_users: AvatarUser[];
  recentMeetings: InstitutionPageMeeting[];
  meetings_count: number;
  /** The institution has meetings, but they are not public and the reader has no access. */
  meetings_hidden?: boolean;
}

export interface PastMemberTerm {
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
  /** What the duty was called then, when it differs from now. */
  duty_name: string | null;
  pivot: {
    id: string;
    start_date: string;
    end_date: string | null;
    additional_photo: string | null;
    additional_photo_focal_point: string | null;
    study_programs?: { id: string; name: string; degree: string; languages: string[] | null }[];
    study_degrees?: string[];
    study_program_note?: string | null;
  };
}

export interface InstitutionPastDuty {
  id: string;
  name: string;
  terms: PastMemberTerm[];
}

export interface LinkedInstitution {
  id: string;
  link_id: number;
  name: string;
  is_active: boolean;
}

/** Only the institutions the reader may open. */
export interface InstitutionSuccessionEvent {
  kind: 'took_over' | 'handed_over';
  date: string;
  institutions: LinkedInstitution[];
}
