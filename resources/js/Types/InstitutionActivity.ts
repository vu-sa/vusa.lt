import type { InstitutionScope } from '@/Types/enums';

export type InstitutionActivityStatusName =
  | 'no_activity'
  | 'healthy'
  | 'recent_check_in'
  | 'approaching'
  | 'overdue'
  | 'covered_by_upcoming_meeting'
  | 'covered_by_check_in';

export interface InstitutionActivityStatus {
  status: InstitutionActivityStatusName;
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
  last_completed_check_in_at?: string | null;
}

export interface InstitutionPendingRequest {
  id: string;
  campaign_type: string;
  period_start: string;
  period_end: string | null;
  expires_at: string;
  answer_url: string;
  incomplete_meetings_count?: number | null;
  /** How many open activity requests wait for this institution (defaults to 1). */
  pending_count?: number;
}

export interface InstitutionActivityInsight {
  is_active?: boolean;
  /** False when the institution's scope is excluded from RepMetricSettings::$counted_institution_scopes. */
  tracks_periodicity?: boolean;
  /** False when the viewer may neither record a meeting nor report a check-in there. */
  can_record?: boolean;
  /** True when the viewer follows this institution. */
  is_followed?: boolean;
  /** Oldest open activity request waiting for the viewer on this institution. */
  activity_request?: InstitutionPendingRequest | null;
  id: string;
  name: string;
  /** Colours the institution's icon. */
  governance_scope?: `${InstitutionScope}`;
  status?: InstitutionActivityStatusName | null;
  requires_action?: boolean;
  priority?: number;
  periodicity_days?: number;
  effective_days_since_activity?: number | null;
  progress_percentage?: number | null;
  last_activity_type?: 'meeting' | 'check_in' | null;
  last_activity_at?: string | null;
  last_meeting_at?: string | null;
  next_meeting_at?: string | null;
  active_check_in_until?: string | null;
  last_completed_check_in_at?: string | null;
  /** Named only where several padaliniai share one list. */
  tenant_name?: string | null;
  /** The user is its secretary, not a member. */
  is_secretary?: boolean;
  is_administered?: boolean;
}
