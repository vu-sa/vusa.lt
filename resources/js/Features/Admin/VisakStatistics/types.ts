import type { ChartTone, TooltipEntry } from '@/Components/Statistics/types';
import type { StatusRole } from '@/Constants/statuses';

export type { ChartLegendItem, ChartTone, TooltipEntry } from '@/Components/Statistics/types';

/** Mirrors App\Enums\InstitutionPeriodState. */
export type InstitutionPeriodState = 'met' | 'declared_none' | 'no_info';

/** Mirrors InstitutionStatusTally buckets (same five statuses as Būklės pokyčiai). */
export type InstitutionActivityBucket = 'current' | 'recent_check_in' | 'approaching' | 'overdue' | 'no_activity';

export type GridColorMode = 'period' | 'status';
export type GridViewMode = 'summed' | 'expanded';

export interface InstitutionRep {
  id: string;
  name: string;
  profile_photo_path: string | null;
  profile_photo_focal_point?: string | null;
}

export interface StatisticsType {
  id: number;
  title: string;
  /** Compact header label (e.g. "SPK", "AEK"); falls back to `title` when unset. */
  short_name?: string | null;
  /** Drawn a square per institution in a chart of its own (SPK, from the ViSAK settings); also summarized in the grid. */
  per_body: boolean;
}

export interface StatisticsCell {
  type_id: number;
  state: InstitutionPeriodState;
  meetings_count: number;
  institutions_total: number;
  met: number;
  declared_none: number;
  no_info: number;
  duties_total: number;
  duties_vacant: number;
}

export interface StatisticsRepresentatives {
  total: number;
  active_last_30_days: number;
  active_last_7_days: number;
  active_8_to_30_days: number;
  inactive_over_30_days: number;
  never_logged_in: number;
}

export interface StatisticsInstitution {
  id: string;
  name: string;
  /** Null for a body typed only with the student-rep root: counted in totals and "Kitos". */
  type_id: number | null;
  state: InstitutionPeriodState;
  activity_status?: InstitutionActivityBucket;
  meetings_count: number;
  active_representatives: number;
  representatives?: InstitutionRep[];
  /** Active student-rep duties; vacant = none of their holders was in office on the period end date. */
  duties_total: number;
  duties_vacant: number;
}

export interface StatisticsTenant {
  id: number;
  shortname: string;
  meetings_count: number;
  cells: StatisticsCell[];
  representatives: StatisticsRepresentatives;
  duties_total: number;
  duties_vacant: number;
  institutions: StatisticsInstitution[];
}

export interface TypeMeetingRow {
  type_id: number | null;
  title: string;
  total: number;
  complete: number;
  incomplete: number;
  no_items: number;
  unavailable: number;
  in_person: number;
  remote: number;
  email: number;
  unset: number;
}

export interface MeetingFormatCounts {
  in_person: number;
  remote: number;
  email: number;
  unset: number;
}

export interface TenantFormatRow extends MeetingFormatCounts {
  tenant_id: number;
  shortname: string;
  total: number;
}

export interface OutcomeCounts {
  aligned: number;
  misaligned: number;
  mixed: number;
  neutral: number;
  unknown: number;
  discussed: number;
  deferred: number;
}

export interface TenantOutcomeRow extends OutcomeCounts {
  tenant_id: number;
  shortname: string;
}

export interface TypeOutcomeRow extends OutcomeCounts {
  type_id: number | null;
  title: string;
}

export interface TimelinessCounts {
  within_week: number;
  late: number;
  total: number;
}

export interface TenantTimelinessRow extends TimelinessCounts {
  tenant_id: number;
  shortname: string;
}

export interface RequestCounts {
  answered: number;
  resolved: number;
  pending: number;
  expired: number;
  total: number;
}

export interface TenantRequestRow extends RequestCounts {
  tenant_id: number;
  shortname: string;
}

export interface StatisticsPeriod {
  cadence_id: string | null;
  label: string;
  from: string;
  to: string;
}

export interface StatisticsTotals {
  meetings_count: number;
  joint_meetings_count: number;
  institutions_total: number;
  met: number;
  declared_none: number;
  no_info: number;
  duties_total: number;
  duties_vacant: number;
  representatives: StatisticsRepresentatives;
};

export interface StatisticsCoverage {
  period: StatisticsPeriod;
  types: StatisticsType[];
  tenants: StatisticsTenant[];
  totals: StatisticsTotals;
}

export interface StatisticsOverview {
  period: StatisticsPeriod;
  totals: StatisticsTotals;
  tenants: (Pick<StatisticsTenant, 'id' | 'shortname' | 'duties_total' | 'duties_vacant' | 'representatives'> & { institutions_total: number })[];
}

export interface StatisticsMeetings {
  period: StatisticsPeriod;
  total_meetings: number;
  format_totals?: MeetingFormatCounts;
  meetings_by_type: TypeMeetingRow[];
  formats_by_tenant: TenantFormatRow[];
  outcomes: {
    totals: OutcomeCounts;
    by_tenant: TenantOutcomeRow[];
    by_type: TypeOutcomeRow[];
  };
  timeliness: {
    totals: TimelinessCounts;
    by_tenant: TenantTimelinessRow[];
  };
  activity_requests: {
    totals: RequestCounts;
    by_tenant: TenantRequestRow[];
  };
}

export interface StatisticsMeetingRecord {
  id: string | null;
  date: string;
  format: Exclude<keyof MeetingFormatCounts, 'unset'> | null;
  institution_ids: string[];
  filled: boolean | null;
  votes: Pick<OutcomeCounts, 'aligned' | 'mixed' | 'neutral' | 'misaligned' | 'unknown'>;
  discussed: number;
}

export interface StatisticsRecords {
  period: StatisticsPeriod;
  meetings: StatisticsMeetingRecord[];
}

/** One templated item, sent only to those who may open it: the title can name a person. */
export interface TemplateRecord {
  title: string;
  url: string;
  date: string;
  institution: string;
  tenant_id: number | null;
  values: Record<string, string | null>;
  decision: string | null;
  student_vote: string | null;
  /** Whether the item went on to another body. */
  passed: 'waiting' | 'listed' | null;
}

export interface TemplateStatistics {
  key: string;
  label: string;
  dimensions: Array<{ key: string; label: string; options: Array<{ value: string; label: string }> }>;
  items: TemplateRecord[];
  /** Voted items of the same bodies that use no template, so are missing from `items`. */
  plain: number;
}

export interface StatisticsTemplates {
  period: StatisticsPeriod;
  templates: TemplateStatistics[];
}

export interface StatisticsRates {
  met: number | null;
  aligned: number | null;
  timely: number | null;
  filled: number | null;
  active: number | null;
}

export interface StatisticsComparison {
  period: StatisticsPeriod;
  rates: StatisticsRates;
  averages: {
    units: number;
    rates: StatisticsRates;
  };
  previous: {
    label: string;
    rates: Omit<StatisticsRates, 'active'>;
    meetings_count: number;
    units: { tenant_id: number; aligned: number | null; votes: number }[];
  } | null;
}

export interface SegmentedBarSeries {
  key: string;
  label: string;
  tone: ChartTone;
}

export interface SegmentedBarRow {
  key: string;
  label: string;
  values: Record<string, number>;
  /** Secondary right-hand figure (e.g. share or ratio); falls back to the row's sum. */
  figure?: string;
  /** Optional subtle note shown inside the hover tooltip (e.g. discussed / deferred counts). */
  note?: string;
  /** Optional compact top callout on vertical columns (e.g. vacant count highlight). */
  badge?: string;
  badgeTone?: ChartTone;
}

export interface DonutSegment {
  key: string;
  label: string;
  value: number;
  tone: ChartTone;
}

export interface LollipopItem {
  key: string;
  label: string;
  /** Rate in 0..100. */
  pct: number;
  numerator: number;
  denominator: number;
  tone: ChartTone;
  entries: TooltipEntry[];
  note?: string;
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

export interface InstitutionStatusHistory {
  points: InstitutionStatusHistoryPoint[];
  missingDates: string[];
  pending: boolean;
  baselineDate: string | null;
}
