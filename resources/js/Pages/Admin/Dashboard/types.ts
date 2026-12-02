import type { RepresentativeActivityCategory } from '@/Components/Graphs/types';

export type { RepresentativeActivityCategory } from '@/Components/Graphs/types';

export type AtstovavimasUser = Omit<App.Entities.User, 'current_or_upcoming_duties'> & {
  current_or_upcoming_duties?: Array<{
    institution_id: string | null;
  }>;
};

export interface GanttInstitutionType {
  id: string;
  title: string;
}

/** An open activity request collapsed per institution and campaign (GetOpenActivityRequestSpans). */
export interface GanttActivityRequest {
  institution_id: string;
  campaign: 'activity_confirmation' | 'missing_meetings';
  period_start: string;
  period_end: string;
  sent_at: string | null;
  expires_at: string;
  recipients_count: number;
}

export interface AtstovavimasMembershipPeriod {
  user: { id: string; name: string; profile_photo_path: string | null };
  duty_id: string;
  start_date: string;
  end_date: string | null;
}

export interface AtstovavimasInstitution {
  id: string;
  name: string;
  tenant_id?: string | number;
  /** Full models on the personal page carry more fields; only id and the localized title are read. */
  types?: Array<{ id: string | number; title?: unknown }>;
  tenant?: {
    id: string | number;
    shortname: string;
    type?: string;
  };
  meetings?: AtstovavimasMeeting[];
  check_ins?: InstitutionCheckIn[];
  active_check_in?: InstitutionCheckIn | null;
  activity_status: InstitutionActivityStatus | null;
  upcoming_meetings_count?: number;
  /** Over all dates, so the tile does not depend on the loaded Gantt window; null when unauthorized. */
  incomplete_meetings_count?: number | null;
  /** Last meeting already held (ISO) */
  last_meeting_date?: string | null;
  next_meeting_date?: string | null;
  /** Latest edit to a meeting, agenda item, vote or check-in (ISO) */
  last_activity_at?: string | null;
  has_public_meetings?: boolean;
  /** One of VU SA's own bodies rather than one it delegates representatives into. */
  is_internal?: boolean;
  /** Reached through a secretary nomination, not a duty — the user is not a member. */
  is_secretary?: boolean;
  is_administered?: boolean;
  /** Counted in the padaliniai tiles and attention list; false for a type the settings exclude. */
  in_summary?: boolean;
  /** False when the scope is not counted (RepMetricSettings): no periodicity gaps, tasks or reminders; recording stays open. */
  tracks_periodicity?: boolean;
  /** Whether the viewer may record a meeting or report a check-in here (overview rows). */
  can_record?: boolean;
  meeting_periodicity_days?: number;
  // Duty members (Gantt coverage periods); tenant timeline only
  duties?: AtstovavimasDuty[];
  /** Overview rows carry assignment periods instead of the duty graph. */
  membership_periods?: AtstovavimasMembershipPeriod[];
  /** Padaliniai rows with full access: activity rings for the members above, by user id. */
  member_activity_categories?: Record<string, RepresentativeActivityCategory>;
  // Related institution metadata (only present for related institutions)
  is_related?: boolean;
  relationship_direction?: 'outgoing' | 'incoming' | 'mutual';
  relationship_type?: 'direct' | 'type';
  source_institution_id?: string;
  // Whether the current user has authorization to access this institution's data
  // true for outgoing and mutual directions, false for incoming
  authorized?: boolean;
}

export interface AtstovavimasDuty {
  id: string;
  users?: AtstovavimasDutyUser[];
}

export interface AtstovavimasDutyUser {
  id: string;
  name: string;
  profile_photo_path?: string | null;
  activity_category?: RepresentativeActivityCategory;
  pivot?: {
    start_date?: string | null;
    end_date?: string | null;
  };
}

export interface InstitutionCheckIn {
  id: string;
  institution_id: string;
  user_id: string;
  start_date: string;
  end_date: string;
  note?: string;
}

export interface AtstovavimasMeeting {
  id: string;
  title?: string;
  start_time: string;
  institution_id?: string;
  completion_status?: 'complete' | 'incomplete' | 'no_items';
  vote_alignment_status?: 'all_match' | 'mixed' | 'all_mismatch' | 'neutral' | null;
  requires_student_perspective?: boolean | null;
  has_report?: boolean;
  has_protocol?: boolean;
  has_calendar_event?: boolean;
  calendar_event_is_draft?: boolean;
  type?: string;
  type_slug?: string;
  agenda_items?: AtstovavimasAgendaItem[];
  institutions?: Array<{
    id: string;
    name: string;
    has_public_meetings?: boolean;
  }>;
  // Meeting types for icon differentiation
  types?: Array<{
    id: string | number;
    slug: string;
  }>;
}

export interface AtstovavimasAgendaItem {
  id: string | number;
  title?: string;
  type?: string | null;
  main_vote?: AtstovavimasVote | null;
  votes?: AtstovavimasVote[];
}

export interface AtstovavimasVote {
  is_main?: boolean;
  is_consensus?: boolean;
  student_vote?: 'positive' | 'negative' | 'neutral' | null;
  decision?: 'positive' | 'negative' | 'neutral' | null;
}

export interface AtstovavimasGap {
  institution_id: string;
  from: Date;
  until: Date;
  mode?: 'heads_up' | 'no_meetings';
  note?: string;
}

export interface AtstovavimasTenant {
  id: string | number;
  shortname: string;
  type: string;
}

export interface InstitutionInsights {
  attention: InstitutionActivityInsight[];
}

// Agenda item for Gantt tooltip display
export interface GanttAgendaItem {
  id: string;
  title: string;
  type?: 'voting' | 'informational' | 'deferred' | 'break' | 'withdrawn' | null;
  /** The outcome votes (see getOutcomeVotes()); the tooltip derives the item's status from them. */
  votes?: AtstovavimasVote[];
}

export interface GanttMeeting {
  id: string;
  start_time: Date;
  institution_id: string;
  institution: string;
  // Meeting title (tooltip heading; falls back to institution name)
  title?: string;
  completion_status?: 'complete' | 'incomplete' | 'no_items';
  // Agenda items for tooltip display (limited to first 4)
  agenda_items?: GanttAgendaItem[];
  agenda_items_count?: number;
  // Whether the user has authorization for this meeting's institution
  authorized?: boolean;
  // File status indicators for tooltip display
  vote_alignment_status?: 'all_match' | 'mixed' | 'all_mismatch' | 'neutral' | null;
  requires_student_perspective?: boolean | null;
  has_report?: boolean;
  has_protocol?: boolean;
  /** Announced in the public calendar. A drafted announcement counts, but is marked as one. */
  has_calendar_event?: boolean;
  calendar_event_is_draft?: boolean;
  // Meeting type slug for icon differentiation (in-person-meeting, remote-meeting, email-meeting)
  type_slug?: string;
}

export interface GanttInstitution {
  id: string;
  name: string;
  tenant_id?: string;
  types?: GanttInstitutionType[];
  has_public_meetings?: boolean;
  /** One of VU SA's own bodies rather than one it delegates representatives into. */
  is_internal?: boolean;
  last_meeting_date?: string | null;
  next_meeting_date?: string | null;
  last_activity_at?: string | null;
  has_check_ins?: boolean;
  // Related institution metadata
  is_related?: boolean;
  relationship_direction?: 'outgoing' | 'incoming' | 'mutual';
  relationship_type?: 'direct' | 'type';
  source_institution_id?: string;
  // Whether the current user has authorization to access this institution's data
  authorized?: boolean;
}

// Duty member for Gantt chart display
export interface GanttDutyMember {
  institution_id: string;
  duty_id: string;
  user: {
    id: string;
    name: string;
    profile_photo_path?: string | null;
    // Activity status (only available in tenant view, enriched from representativeActivity)
    activityCategory?: RepresentativeActivityCategory;
  };
  start_date: Date;
  end_date?: Date | null;
}

// Period when institution had no active duty members
export interface InactivePeriod {
  institution_id: string;
  from: Date;
  until: Date;
}

// Representative activity tracking types

export interface RepresentativeActivityStats {
  total: number;
  activeToday: number;
  activeLast7Days: number;
  activeLast30Days: number;
  neverLoggedIn: number;
}

export interface RepresentativeActivityData {
  stats: RepresentativeActivityStats;
}

export interface InstitutionStatusSummaryData {
  all: number;
  needs_attention: number;
  overdue: number;
  approaching: number;
  no_activity: number;
  current: number;
  recent_check_in: number;
}

export interface AtstovavimasTenantTimelineData {
  institutions: AtstovavimasInstitution[];
  institution_summary: InstitutionStatusSummaryData;
  representative_activity: RepresentativeActivityData;
}

// One day's institution_summary breakdown, for the status trend chart
export interface InstitutionStatusHistoryPoint extends InstitutionStatusSummaryData {
  date: string;
  /** That day's activity, as opposed to the standing counts above. Absent on older cached payloads. */
  meetings_held?: number;
  meetings_registered?: number;
  check_ins_registered?: number;
  entered_attention?: number;
  left_attention?: number;
  /** Replayed after the fact from the records instead of closed on the day itself. */
  reconstructed?: boolean;
}

export interface RepMetricRow {
  key: string;
  now: number | null;
  part: number;
  whole: number;
  baseline: number | null;
  baselinePart: number;
  baselineWhole: number;
  /** The current cadence's figure on `trendSince`; null when the cadence is younger than that. */
  previous?: number | null;
  previousPart?: number;
  previousWhole?: number;
}

export interface RepMetricPeriod {
  cadenceId: string;
  label: string;
  from: string;
  until: string;
}

export interface TenantRepMetrics {
  currentPeriod: RepMetricPeriod | null;
  baselinePeriod: RepMetricPeriod | null;
  trendSince?: string | null;
  metrics: RepMetricRow[];
}

export interface InstitutionStatusHistory {
  points: InstitutionStatusHistoryPoint[];
  missingDates: string[];
  pending: boolean;
  baselineDate: string | null;
}

// Slim meeting DTO from the windowed meetings endpoint (start_time as ISO string)
export type AtstovavimasTenantMeeting = Omit<GanttMeeting, 'start_time'> & {
  start_time: string;
};
import type {
  InstitutionActivityInsight,
  InstitutionActivityStatus,
} from '@/Types/InstitutionActivity';
