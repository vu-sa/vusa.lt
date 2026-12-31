import type { TrashedDuty } from '@/Components/Institutions/InstitutionDutiesSection.vue';
import type { PassTemplateOption } from '@/Components/Relationships/types';
import type { DutyAssignmentPicker } from '@/Types/DutyAssignment';
import type {
  InstitutionActivityAnswer,
  InstitutionActivityCampaign,
  InstitutionActivityStatus,
  InstitutionRelationKind,
  InstitutionScope,
  MeetingType,
} from '@/Types/enums';
import type { InstitutionPastDuty, InstitutionSuccessionEvent } from '@/Types/InstitutionPage';
import type { InstitutionPendingAgendaItems } from '@/Types/PendingAgendaItem';
import type { TaskRow } from '@/Types/TaskRow';

export interface InstitutionUser {
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
}

export interface InstitutionMemberTerm {
  duty_id: string;
  dutiable_id: string;
  dutiable_type: string;
  id: string;
  via_dutiable_id: string | null;
  tenant_id: number | null;
  start_date: string;
  end_date: string | null;
  additional_photo: string | null;
  additional_photo_focal_point: string | null;
  additional_email: string | null;
  use_original_duty_name: boolean;
  description: { lt: string; en: string } | null;
  study_programs: { id: string; name: string; degree: string; languages: string[] | null }[];
  study_degrees: string[];
  study_program_note: { lt: string; en: string } | null;
  created_at: string;
  updated_at: string;
}

export interface InstitutionMember extends InstitutionUser {
  pivot: Pick<InstitutionMemberTerm, 'id' | 'start_date' | 'end_date'>;
}

export interface InstitutionPageDuty {
  id: string;
  name: string | null;
  description: string | null;
  institution_id: string;
  order: number;
  email: string | null;
  contacts_grouping: string;
  places_to_occupy: number | null;
  is_active: boolean;
  types?: { id: number }[];
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
  current_users: (InstitutionMember & {
    duty_pronouns: { lt: string; en: string };
    pivot: InstitutionMember['pivot'] & Pick<InstitutionMemberTerm, 'use_original_duty_name'>;
  })[];
  /** Empty for anyone who cannot edit the institution. */
  upcoming_users: InstitutionMember[];
}

export interface InstitutionPageType {
  id: number;
  parent_id: number | null;
  title: string | null;
  description: string | null;
  slug: string | null;
  extra_attributes: Record<string, unknown> | null;
  created_at: string | null;
  updated_at: string | null;
  deleted_at: string | null;
  pivot: { institution_id: string; institution_type_id: number };
}

export interface InstitutionPageData {
  id: string;
  name: string;
  is_active: boolean;
  archived_at: string | null;
  is_public: boolean;
  description: string | null;
  tenant: { id: number; shortname: string } | null;
  types: InstitutionPageType[];
  has_public_meetings: boolean;
  governance_scope: InstitutionScope;
  duties_count: number;
  meetings_count: number;
  problems_count: number;
  related_institutions_count: number;
  /** Own files exist; without them the Failai tab gives way to an "add" action. */
  has_files: boolean;
  files_count?: number;
  managers: InstitutionMember[];
  secretaries: InstitutionSecretary[];
  sharepointPath: string | null;
  sharepointFolderUrl: string | null;
}

export interface InstitutionPageMeeting {
  id: string;
  title: string;
  start_time: string;
  type: MeetingType | null;
  agenda_items_count: number;
  vote_matches: number;
  vote_mismatches: number;
  incomplete_vote_data: number;
  has_protocol: boolean;
  has_report: boolean;
  can_discard: boolean;
}

export interface InstitutionActivityData {
  status: InstitutionActivityStatus;
  requires_action: boolean;
  priority: number;
  periodicity_days: number;
  effective_days_since_activity: number | null;
  progress_percentage: number | null;
  last_activity_type: 'meeting' | 'check_in' | null;
  last_activity_at: string | null;
  last_meeting_at: string | null;
  next_meeting_at: string | null;
  active_check_in_until: string | null;
  last_completed_check_in_at: string | null;
}

export interface InstitutionOverviewData {
  tracks_periodicity?: boolean;
  activity_status: InstitutionActivityData | null;
  current_users: InstitutionMember[];
  recentMeetings: InstitutionPageMeeting[];
  meetings_count: number;
  meetings_hidden: boolean;
}

export interface InstitutionProblem {
  id: string;
  title: string;
  status: string;
  occurred_at: string;
  resolved_at: string | null;
  tenant: { id: number; shortname: string } | null;
  responsible_user: { id: string; name: string } | null;
}

export interface InstitutionPageRelatedInstitution {
  id: string;
  name: string | null;
  is_active: boolean;
  direction: 'outgoing' | 'incoming' | 'mutual';
  via: 'direct' | 'type';
  kind: InstitutionRelationKind;
  kind_label: string;
  cross_tenant: boolean;
  authorized: boolean;
}

export interface InstitutionLinkRow {
  id: number;
  created_at: string | null;
  updated_at: string | null;
  other: { id: string; name: string | null; is_active: boolean };
  direction: 'outgoing' | 'incoming';
  kind: InstitutionRelationKind;
  kind_label: string;
  mutual: boolean;
}

export interface InstitutionManagement {
  cadenceStarts: InstitutionCadenceStart[];
  globalCadences: InstitutionCadence[];
  cadenceFollowers: { institutions: CadenceFollower[]; duties: CadenceFollower[] };
  cadenceInstitution: { id: string; name: string } | null;
  secretaryRosters: InstitutionSecretaryRoster[];
  studyPrograms: InstitutionStudyProgram[];
}

export type InstitutionTask = TaskRow;

export interface InstitutionHistoryItem {
  id: string;
  campaign_type: InstitutionActivityCampaign;
  requester: string | null;
  automatic: boolean;
  recipient: string | null;
  period_start: string;
  period_end: string | null;
  legacy: boolean;
  note: string | null;
  answer: InstitutionActivityAnswer | null;
  created_at: string | null;
  answered_at: string | null;
  resolved_at: string | null;
  expires_at: string;
  resolution_source: string | null;
  resolved_by: string | null;
  status: 'pending' | 'answered' | 'resolved' | 'expired';
  meetings: { id: string; date: string; url: string | null }[];
  check_ins: { id: string; start: string; end: string }[];
}

export interface InstitutionHistory {
  data: { id: string; campaigns: Record<string, InstitutionHistoryItem[]> }[];
  next_page: number | null;
}

export interface InstitutionCadence {
  id: string;
  start_date: string;
  end_date: string;
  label: string;
}

export interface InstitutionCadenceStart {
  id: string;
  cadence_id: string;
  date: string;
  /** Linked to a meeting, which `start_meeting` leaves out when the viewer cannot open it. */
  has_meeting: boolean;
  start_meeting: {
    id: string;
    title: string;
    institution: { id: string; name: string } | null;
  } | null;
}

export interface CadenceFollower {
  id: string;
  name: string;
  context: string | null;
  can_update: boolean;
}

export interface InstitutionSecretaryRoster {
  cadence_id: string;
  label: string;
  start_date: string;
  end_date: string;
  is_global: boolean;
  is_current: boolean;
  is_past: boolean;
  secretaries: InstitutionSecretary[];
}

export interface InstitutionSecretary {
  id: string;
  name: string;
  email: string | null;
  profile_photo_path: string | null;
}

export interface InstitutionFile {
  id: string;
  fileable_type: string;
  fileable_id: string;
  sharepoint_id: string;
  sharepoint_path: string | null;
  name: string;
  file_type: string | null;
  mime_type: string | null;
  size_bytes: number | null;
  file_date: string | null;
  description: string | null;
  public_link: string | null;
  public_link_expires_at: string | null;
  last_synced_at: string | null;
  deleted_externally_at: string | null;
  created_at: string | null;
  updated_at: string | null;
  formatted_size: string | null;
}

export interface InstitutionStudyProgram {
  id: string;
  name: string;
  degree: string;
  tenant_id: number;
}

/** The props of `Pages/Admin/People/ShowInstitution.vue`, as `InstitutionController::show` sends them. */
export interface ShowInstitutionPageProps {
  commentsCount?: number;
  overviewDuties?: InstitutionPageDuty[];
  committeePrograms?: { id: string; name: string; degree: string; can_update: boolean }[];
  upcomingMeeting?: InstitutionPageMeeting | null;
  institution: InstitutionPageData;
  overview: InstitutionOverviewData;
  activityRequests?: InstitutionHistory;
  canViewActivityRequests: boolean;
  can: {
    update: boolean;
    delete: boolean;
    unarchive: boolean;
    recordMeeting: boolean;
    reportActivity: boolean;
    askAboutActivity: boolean;
    createProblem: boolean;
    createDuty?: boolean;
    mergeDuties?: boolean;
    manageLinks: boolean;
  };
  duties?: InstitutionPageDuty[];
  problems?: InstitutionProblem[];
  tasks?: InstitutionTask[];
  pastMembers?: InstitutionPastDuty[];
  successions?: InstitutionSuccessionEvent[];
  /** Deleted duties the reader may restore. */
  trashedDuties: TrashedDuty[];
  incompleteTasksCount: number;
  assignmentTerms?: InstitutionMemberTerm[];
  assignmentPicker?: Record<string, DutyAssignmentPicker>;
  relatedInstitutions?: InstitutionPageRelatedInstitution[];
  institutionLinks?: InstitutionLinkRow[];
  relationKinds: { value: InstitutionRelationKind; label: string }[];
  passTemplates?: PassTemplateOption[];
  /** Deferred; absent when no other body passes items on to this one. */
  pendingAgendaItems?: InstitutionPendingAgendaItems;
  files?: InstitutionFile[];
  management?: InstitutionManagement | null;
  subscription: { is_followed: boolean; is_duty_based: boolean } | null;
  readOnly: boolean;
  /** The viewer sits there now or is its secretary for the current term. */
  isOwn: boolean;
}
