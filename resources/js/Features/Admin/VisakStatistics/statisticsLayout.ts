import { trans as $t } from 'laravel-vue-i18n';

import {
  activitySeverityOrder,
  activityStates,
  periodStates,
  type SquareStatePresentation,
} from './periodStates';
import type {
  GridColorMode,
  InstitutionActivityBucket,
  InstitutionPeriodState,
  InstitutionRep,
  StatisticsInstitution,
  StatisticsTenant,
  StatisticsType,
} from './types';

/** A type as a chart column; `id: null` gathers bodies typed only with the student-rep root. */
export interface StatisticsColumn {
  id: number | null;
  title: string;
  /** Compact header label when set on InstitutionType; tooltips still show the full `title`. */
  shortName?: string | null;
  /** True when the type also has its own per-body chart below (e.g. SPK). */
  perBody?: boolean;
}

export function columnHeading(column: StatisticsColumn): string {
  return column.shortName || column.title;
}

/**
 * Splits visible types into:
 * - `single`: non-per-body types + untyped ("Kitos")
 * - `multi`: per-body types (e.g. SPK), each rendered in its own detailed unit chart below
 * - `grid`: all columns shown in TenantTypeGrid (single first, then multi separated by a hairline)
 */
export function splitColumns(
  types: StatisticsType[],
  tenants: StatisticsTenant[],
  otherTitle: string,
): {
  single: StatisticsColumn[];
  multi: StatisticsColumn[];
  grid: StatisticsColumn[];
} {
  const institutions = tenants.flatMap((tenant) => tenant.institutions);
  const present = (id: number | null) =>
    institutions.some((institution) => institution.type_id === id);
  const shown = types.filter((type) => present(type.id));
  const single: StatisticsColumn[] = shown
    .filter((type) => !type.per_body)
    .map((type) => ({
      id: type.id,
      title: type.title,
      shortName: type.short_name ?? null,
      perBody: false,
    }));
  if (present(null)) {
    single.push({ id: null, title: otherTitle, shortName: otherTitle, perBody: false });
  }
  const multi: StatisticsColumn[] = shown
    .filter((type) => type.per_body)
    .map((type) => ({
      id: type.id,
      title: type.title,
      shortName: type.short_name ?? null,
      perBody: true,
    }));

  return {
    single,
    multi,
    grid: [...single, ...multi],
  };
}

export function institutionsOf(
  tenant: StatisticsTenant,
  typeId: number | null,
): StatisticsInstitution[] {
  return tenant.institutions.filter((institution) => institution.type_id === typeId);
}

export function tenantMeetings(tenant: StatisticsTenant): number {
  if (typeof tenant.meetings_count === 'number') {
    return tenant.meetings_count;
  }

  return tenant.institutions.reduce((sum, institution) => sum + institution.meetings_count, 0);
}

/** Nobody represents the body: no student-rep duty at all, or none of them held. */
export function isUnstaffed(institution: StatisticsInstitution): boolean {
  return institution.duties_total === 0 || institution.duties_vacant === institution.duties_total;
}

export function unrepresentedCount(institutions: StatisticsInstitution[]): number {
  return institutions.filter(isUnstaffed).length;
}

export function filledDuties(total: number, vacant: number): number {
  return Math.max(0, total - vacant);
}

export function uniqueRepresentatives(institutions: StatisticsInstitution[]): InstitutionRep[] {
  const seen = new Map<string, InstitutionRep>();
  for (const institution of institutions) {
    for (const rep of institution.representatives ?? []) {
      if (!seen.has(rep.id)) {
        seen.set(rep.id, rep);
      }
    }
  }

  return [...seen.values()].sort((a, b) => a.name.localeCompare(b.name, 'lt'));
}

/** One square: a single institution, or every body of a type in a unit summed. */
export interface UnitSquareModel {
  key: string;
  state: InstitutionPeriodState;
  activityStatus: InstitutionActivityBucket;
  meetings: number;
  bodies: number;
  /** Bodies nobody represents; all of them makes the square dashed, some of them marks its corner. */
  unrepresented: number;
  /** A represented body has an empty seat. */
  vacantSeats: boolean;
  /** Deduplicated active representatives across the square's bodies. */
  activeReps: number;
  representatives: InstitutionRep[];
  dutiesTotal: number;
  dutiesFilled: number;
  dutiesVacant: number;
  title: string;
}

/** Same rule as the export's „Pagal tipą“: any meeting is met, all declared is none, anything else is not filled. */
function summedState(institutions: StatisticsInstitution[]): InstitutionPeriodState {
  if (institutions.some((institution) => institution.state === 'met')) {
    return 'met';
  }

  return institutions.every((institution) => institution.state === 'declared_none')
    ? 'declared_none'
    : 'no_info';
}

function summedActivityStatus(institutions: StatisticsInstitution[]): InstitutionActivityBucket {
  for (const bucket of activitySeverityOrder) {
    if (
      institutions.some((institution) => (institution.activity_status ?? 'no_activity') === bucket)
    ) {
      return bucket;
    }
  }

  return 'no_activity';
}

export function squarePresentation(
  square: UnitSquareModel,
  colorMode: GridColorMode = 'period',
): SquareStatePresentation {
  return colorMode === 'status'
    ? activityStates[square.activityStatus]
    : periodStates[square.state];
}

export function squareFor(
  key: string,
  institutions: StatisticsInstitution[],
  name: string,
  meetingsOverride?: number,
): UnitSquareModel {
  const state = summedState(institutions);
  const activityStatus = summedActivityStatus(institutions);
  const meetings =
    meetingsOverride ??
    institutions.reduce((sum, institution) => sum + institution.meetings_count, 0);
  const unrepresented = unrepresentedCount(institutions);
  const vacantSeats = institutions.some(
    (institution) => !isUnstaffed(institution) && institution.duties_vacant > 0,
  );
  const representatives = uniqueRepresentatives(institutions);
  const activeReps =
    representatives.length > 0
      ? representatives.length
      : institutions.reduce((sum, institution) => sum + institution.active_representatives, 0);
  const dutiesTotal = institutions.reduce((sum, institution) => sum + institution.duties_total, 0);
  const dutiesVacant = institutions.reduce(
    (sum, institution) => sum + institution.duties_vacant,
    0,
  );
  const dutiesFilled = filledDuties(dutiesTotal, dutiesVacant);
  const parts = [name];
  if (institutions.length > 1) {
    parts.push($t('visak.statistics.square.bodies', { count: String(institutions.length) }));
  }
  parts.push(
    $t(periodStates[state].labelKey),
    $t('visak.statistics.meetings_short', { count: String(meetings) }),
  );
  if (unrepresented > 0) {
    parts.push($t('visak.statistics.square.unrepresented', { count: String(unrepresented) }));
  }
  if (vacantSeats) {
    parts.push($t('visak.statistics.vacancy.some_vacant'));
  }

  return {
    key,
    state,
    activityStatus,
    meetings,
    bodies: institutions.length,
    unrepresented,
    vacantSeats,
    activeReps,
    representatives,
    dutiesTotal,
    dutiesFilled,
    dutiesVacant,
    title: parts.join(' · '),
  };
}

export function institutionSquare(institution: StatisticsInstitution): UnitSquareModel {
  return squareFor(institution.id, [institution], institution.name);
}

/** The figure a square shows: meetings when it met, 0 when the reps said none were held, nothing when unknown. */
export function squareFigure(square: UnitSquareModel): string | null {
  return square.state === 'no_info' ? null : String(square.meetings);
}
