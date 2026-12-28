import type {
  DashboardReservation,
  ReservationPivot,
  ReservationResource,
} from '@/Utils/ReservationStatus';

export type { ReservationAvailabilityRow } from '@/Utils/ReservationStatus';

/** `resolved` is not a server decision — it fast-forwards items to their final approved state. `lent` is a participant's approval of a reserved item. */
export type ReservationDecision =
  | 'approved'
  | 'lent'
  | 'rejected'
  | 'cancelled'
  | 'resolved'
  | 'backtracked'
  | 'not_collected';

/** Why a cart line cannot be submitted as it stands. */
export type ReservationCartProblem = 'unavailable' | 'not_reservable' | 'removed';

export interface ReservationCartItem {
  id: number;
  resource_id: string;
  name: string | null;
  tenant_shortname: string | null;
  image_url: string | null;
  capacity: number;
  quantity: number;
  /** Free for the cart's period; null until a period is picked. */
  available: number | null;
  problem: ReservationCartProblem | null;
}

export interface ReservationCartSummary {
  name: string | null;
  count: number;
  start_time: number | null;
  end_time: number | null;
}

export type ReservationDraftSummaryData = ReservationCartSummary &
  Partial<Pick<ReservationCart, 'problemCount'>>;

export interface ReservationCart extends ReservationCartSummary {
  description: string | null;
  problemCount: number;
  expiresAt: string | null;
  ttlDays: number;
  items: ReservationCartItem[];
}

export interface ReservationTableResource extends ReservationResource {
  tenant: { id: number; shortname: string };
  pivot: ReservationPivot & {
    id: number;
    reservation_id: string;
    resource_id: string;
    state_properties: { tagType: string; description: string };
  };
}

export interface ReservationTableRow extends DashboardReservation {
  merge?: { keep: boolean; remove: boolean };
  updated_at: string;
  resources: ReservationTableResource[];
}

export interface ResourceManager {
  id: string;
  name: string;
  email: string | null;
  profile_photo_path: string | null;
}

export interface ReservationRecordUser {
  id: string;
  name: string;
  email: string | null;
  phone: string | null;
  profile_photo_path: string | null;
}

export interface ReservationRecordApproval {
  id: string;
  decision: string;
  step: number;
  notes: string | null;
  created_at: string;
  reverted_at: string | null;
  reversion_notes: string | null;
  user: { id: string | null; name: string; profile_photo_path?: string | null } | null;
  reverted_by: { id: string | null; name: string; profile_photo_path?: string | null } | null;
}

export interface ReservationRecordResource extends ReservationResource {
  image_url: string | null;
  /** The photo at full size, for the lightbox. */
  photo_url: string | null;
  location: string | null;
  identifier: string | null;
  capacity: number;
  tenant: { id: number; shortname: string } | null;
  managers: (ResourceManager & { phone: string | null })[];
  lowestCapacityAtDateTimeRange: number;
  can_edit: boolean;
  pivot: ReservationPivot & {
    id: number;
    reservation_id: string;
    resource_id: string;
    created_at: string;
    approvals: ReservationRecordApproval[];
  };
}

export interface ReservationRecordPayload {
  id: string;
  name: string;
  description: string | null;
  start_time: string;
  end_time: string;
  created_at: string;
  updated_at: string;
  users: ReservationRecordUser[];
  resources: ReservationRecordResource[];
}

export interface BrowseCategoryItem {
  id: number;
  name: string;
  filter_value: string;
  count: number;
}
