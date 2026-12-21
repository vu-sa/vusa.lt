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

export interface InstitutionActivityInsight {
  is_active?: boolean;
  /** False when the institution's scope is excluded from RepMetricSettings::$counted_institution_scopes. */
  tracks_periodicity?: boolean;
  /** False when the viewer may neither record a meeting nor report a check-in there. */
  can_record?: boolean;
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
