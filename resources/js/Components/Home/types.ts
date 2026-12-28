import type { InstitutionScope } from '@/Types/enums';
import type {
  InstitutionActivityInsight,
  InstitutionActivityStatusName,
} from '@/Types/InstitutionActivity';
import type { ImageData } from '@/Types/media';

export type { InstitutionActivityInsight };

/** A pending task as the dashboard payload carries it (DashboardController::index). */
export interface HomeTask {
  id: string;
  name: string;
  due_date: string | null;
  has_timed_deadline?: boolean;
  is_overdue: boolean;
  taskable_type: string;
  taskable_id: string;
  taskable?: { id: string; name: string | null } | null;
  action_type?: string | null;
}

export interface HomeMeeting {
  institution_is_active?: boolean | null;
  id: string;
  title: string;
  start_time: string;
  institution_name: string | null;
  institution_id?: string | null;
  tenant_id?: number | null;
  /** Reached only through a followed institution, not one of the user's duties. */
  is_followed?: boolean;
}

/** A row of "Sekamos institucijos" (GetFollowedInstitutions). */
export interface HomeFollowedInstitution {
  is_active?: boolean;
  id: string;
  name: string;
  governance_scope?: `${InstitutionScope}`;
  activity_status: InstitutionActivityStatusName | null;
}

export interface HomeFollowedInstitutions {
  items: HomeFollowedInstitution[];
  total: number;
}

/** Immediate Pradžia payload of open activity requests grouped by institution. */
export interface HomePendingRequests {
  items: InstitutionActivityInsight[];
  total: number;
}

/** Server-merged Pradžia "Institucijos" section (requests, own needing attention, followed). */
export interface HomeInstitutions {
  items: InstitutionActivityInsight[];
  followedTotal: number;
  requestsTotal: number;
}

export interface HomeRecentRecord {
  type: string;
  id: string;
  title: string;
  href: string;
  /** Set for institutions only; colours the icon. */
  governance_scope?: `${InstitutionScope}` | null;
  changed_at: string;
}

export interface HomeCoordinator {
  id?: string;
  name: string;
  email: string | null;
  profile_photo_path: string | null;
  duty: string | null;
  pronouns?: string | { lt?: string; en?: string } | null;
  use_original_duty_name?: boolean;
  /** The rep's institutions this coordinator covers (GetUserCoordinators). */
  institutions?: string[];
}

export interface HomeNewsPreview {
  id: number;
  title: string;
  lang: string;
  permalink: string | null;
  image: ImageData | null;
  publish_time: string;
  public_url: string | null;
}

export interface HomeHeroImage {
  url: string;
  srcset?: string | null;
  focalPoint: string | null;
}

/** A duty term that began or ended lately (U14), newest first. */
export interface HomeAccessChange {
  kind: 'started' | 'ended';
  dutyName: string;
  useOriginalDutyName?: boolean;
  institutionName: string | null;
  date: string;
  effectiveOn: string;
  isExOfficio: boolean;
}

export interface HomeRegistrationForm {
  key: 'member' | 'student_rep';
  href: string;
}

export interface HomeCalendarPreview {
  id: number;
  title: string;
  date: string;
  end_date: string | null;
  is_all_day: boolean;
  public_url: string | null;
}
