import { trans as $t } from 'laravel-vue-i18n';

import { periodStates } from './periodStates';
import type { InstitutionPeriodState, StatisticsInstitution, StatisticsTenant, StatisticsType } from './types';

/** A type as a chart column; `id: null` gathers bodies typed only with the student-rep root. */
export interface StatisticsColumn {
  id: number | null;
  title: string;
}

/** Types drawn body by body get a chart of their own; every other type, and untyped bodies, sum into the grid. */
export function splitColumns(types: StatisticsType[], tenants: StatisticsTenant[], otherTitle: string): {
  single: StatisticsColumn[];
  multi: StatisticsColumn[];
} {
  const institutions = tenants.flatMap(tenant => tenant.institutions);
  const present = (id: number | null) => institutions.some(institution => institution.type_id === id);
  const shown = types.filter(type => present(type.id));
  const single: StatisticsColumn[] = shown.filter(type => !type.per_body).map(type => ({ id: type.id, title: type.title }));
  if (present(null)) {
    single.push({ id: null, title: otherTitle });
  }

  return {
    single,
    multi: shown.filter(type => type.per_body).map(type => ({ id: type.id, title: type.title })),
  };
}

export function institutionsOf(tenant: StatisticsTenant, typeId: number | null): StatisticsInstitution[] {
  return tenant.institutions.filter(institution => institution.type_id === typeId);
}

export function tenantMeetings(tenant: StatisticsTenant): number {
  return tenant.institutions.reduce((sum, institution) => sum + institution.meetings_count, 0);
}

/** Nobody represents the body: no student-rep duty at all, or none of them held. */
export function isUnstaffed(institution: StatisticsInstitution): boolean {
  return institution.duties_total === 0 || institution.duties_vacant === institution.duties_total;
}

export function unrepresentedCount(institutions: StatisticsInstitution[]): number {
  return institutions.filter(isUnstaffed).length;
}

/** One square: a single institution, or every body of a type in a unit summed. */
export interface UnitSquareModel {
  key: string;
  state: InstitutionPeriodState;
  meetings: number;
  bodies: number;
  /** Bodies nobody represents; all of them makes the square dashed, some of them marks its corner. */
  unrepresented: number;
  /** A represented body has an empty seat. */
  vacantSeats: boolean;
  title: string;
}

/** Same rule as the export's „Pagal tipą“: any meeting is met, all declared is none, anything else is not filled. */
function summedState(institutions: StatisticsInstitution[]): InstitutionPeriodState {
  if (institutions.some(institution => institution.state === 'met')) {
    return 'met';
  }

  return institutions.every(institution => institution.state === 'declared_none') ? 'declared_none' : 'no_info';
}

export function squareFor(key: string, institutions: StatisticsInstitution[], name: string): UnitSquareModel {
  const state = summedState(institutions);
  const meetings = institutions.reduce((sum, institution) => sum + institution.meetings_count, 0);
  const unrepresented = unrepresentedCount(institutions);
  const vacantSeats = institutions.some(institution => !isUnstaffed(institution) && institution.duties_vacant > 0);
  const parts = [name];
  if (institutions.length > 1) {
    parts.push($t('visak.statistics.square.bodies', { count: String(institutions.length) }));
  }
  parts.push($t(periodStates[state].labelKey), $t('visak.statistics.meetings_short', { count: String(meetings) }));
  if (unrepresented > 0) {
    parts.push($t('visak.statistics.square.unrepresented', { count: String(unrepresented) }));
  }
  if (vacantSeats) {
    parts.push($t('visak.statistics.vacancy.some_vacant'));
  }

  return { key, state, meetings, bodies: institutions.length, unrepresented, vacantSeats, title: parts.join(' · ') };
}

export function institutionSquare(institution: StatisticsInstitution): UnitSquareModel {
  return squareFor(institution.id, [institution], institution.name);
}

/** The figure a square shows: meetings when it met, 0 when the reps said none were held, nothing when unknown. */
export function squareFigure(square: UnitSquareModel): string | null {
  return square.state === 'no_info' ? null : String(square.meetings);
}
