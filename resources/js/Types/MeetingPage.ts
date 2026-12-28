import type { AgendaTemplateSchema } from '@/Components/AgendaItems/agendaTemplates';
import type { MeetingMissingAction } from '@/Components/Meetings/meetingCompletion';
import type { MeetingCompletionStatus } from '@/Constants/statusIcons';
import type { AgendaItemTemplate, AgendaItemType, MeetingKind, MeetingType } from '@/Types/enums';

/** ShowMeeting's payload, as `MeetingPresenter` / `MeetingPanelPresenter` build it. */
export interface MeetingInstitution {
  id: string;
  name: string | null;
  is_active: boolean;
  tenant_id: number | null;
  tenant: { shortname: string } | null;
}

export interface MeetingFile {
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

export interface MeetingVote {
  id?: string;
  title?: string | null;
  order?: number;
  is_main: boolean;
  is_consensus: boolean;
  student_vote: string | null;
  decision: string | null;
  student_benefit: string | null;
}

export interface RedactedAgendaItem {
  id: string;
  order: number;
  is_private: true;
  is_redacted: true;
  title: string;
  can: { update: boolean; delete: boolean };
}

export interface FullAgendaItem {
  is_redacted?: never;
  id: string;
  order: number;
  brought_by_students: boolean;
  type: AgendaItemType | null;
  start_time: string | null;
  end_time: string | null;
  title: string | null;
  is_private: boolean;
  votes: MeetingVote[];
  comments_count: number;
  has_notes: boolean;
  /** How it was discussed, and the student position of an item without a template. */
  description?: string | null;
  student_position?: string | null;
  /** A template's position texts, only counted here. */
  position_progress?: { written: number; total: number } | null;
  /** Confirmed for the next institution, so its outcome is changed on its own page. */
  confirmed?: boolean;
  template?: AgendaItemTemplate | null;
  /** False while a templated item lacks a required template field (the person's name, position, procedure). */
  template_complete?: boolean;
  can: { update: boolean; delete: boolean };
}

export type AgendaListItem = RedactedAgendaItem | FullAgendaItem;

export interface MeetingRecord {
  id: string;
  title: string;
  meeting_kind: MeetingKind | null;
  type: MeetingType | null;
  type_label: string | null;
  start_time: string;
  end_time: string | null;
  created_at: string;
  updated_at: string;
  description: { lt: string; en: string };
  title_noun: string;
  inherited_meeting_kind: MeetingKind;
  agenda_template_schemas: AgendaTemplateSchema[];
  agenda_items: AgendaListItem[];
  sharepointPath: string | null;
  sharepointFolderUrl: string | null;
  institutions: MeetingInstitution[];
  has_calendar_event: boolean;
}

/** The neighbours among the primary institution's meetings the viewer may see. */
export interface MeetingNavigation {
  position: number;
  total: number;
  previousHref: string | null;
  nextHref: string | null;
  previousDate: string | null;
  nextDate: string | null;
  previousType: MeetingType | null;
  nextType: MeetingType | null;
}

export interface MeetingRepresentative {
  id: string;
  name: string;
  email: string | null;
  phone: string | null;
  pronouns: string | null;
  show_pronouns: boolean;
  profile_photo_path: string | null;
  profile_photo_focal_point: string | null;
}

export interface AttachableMeetingInstitution {
  id: string;
  name: string | null;
  is_active: boolean;
  tenant_shortname: string | null;
}

export interface LinkedMeetingDocument {
  id: number;
  title: string;
  name: string;
  content_type: string | null;
  document_date: string | null;
  language_code: string;
  anonymous_url: string | null;
  can_update: boolean;
}

export interface MeetingAbilities {
  update: boolean;
  delete: boolean;
  discard: boolean;
  createAgendaItems: boolean;
  reorderAgendaItems: boolean;
  attachInstitution: boolean;
  linkDocuments: boolean;
  pickDocuments: boolean;
}

export interface MeetingCompletion {
  status: MeetingCompletionStatus | null;
  missingActions: MeetingMissingAction[];
}
