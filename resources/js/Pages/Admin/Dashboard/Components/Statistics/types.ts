/** Mirrors App\Enums\InstitutionPeriodState. */
export type InstitutionPeriodState = 'met' | 'declared_none' | 'no_info';

export interface StatisticsType {
  id: number;
  title: string;
  /** Drawn a square per institution in a chart of its own (SPK, from the ViSAK settings); otherwise summed per unit. */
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
  never_logged_in: number;
}

export interface StatisticsInstitution {
  id: string;
  name: string;
  /** Null for a body typed only with the student-rep root: counted in totals, in no column. */
  type_id: number | null;
  state: InstitutionPeriodState;
  meetings_count: number;
  active_representatives: number;
  /** Active student-rep duties; vacant = none of their holders is in office (the Pareigybės „Laisvos“ rule). */
  duties_total: number;
  duties_vacant: number;
}

export interface StatisticsTenant {
  id: number;
  shortname: string;
  cells: StatisticsCell[];
  representatives: StatisticsRepresentatives;
  duties_total: number;
  duties_vacant: number;
  institutions: StatisticsInstitution[];
}

/** A row of the horizontal bar chart. */
export interface BarDatum {
  key: string;
  label: string;
  value: number;
}
