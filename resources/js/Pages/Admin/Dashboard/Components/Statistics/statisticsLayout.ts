import type { StatisticsInstitution, StatisticsTenant, StatisticsType } from './types';

/** A type as a chart column; `id: null` gathers bodies typed only with the student-rep root. */
export interface StatisticsColumn {
  id: number | null;
  title: string;
}

/**
 * Units share one shape of single bodies (Taryba, Dekanatas, AEK…), so those read best as one grid;
 * a type with several bodies in some unit (SPK, Senato komitetai) gets a chart of its own bodies.
 */
export function splitColumns(types: StatisticsType[], tenants: StatisticsTenant[], otherTitle: string): {
  single: StatisticsColumn[];
  multi: StatisticsColumn[];
} {
  const institutions = tenants.flatMap(tenant => tenant.institutions);
  const columns: StatisticsColumn[] = [...types];
  if (institutions.some(institution => institution.type_id === null)) {
    columns.push({ id: null, title: otherTitle });
  }

  const present = columns.filter(column => institutions.some(institution => institution.type_id === column.id));
  const isMulti = (column: StatisticsColumn) => tenants.some(tenant => institutionsOf(tenant, column.id).length > 1);

  return {
    single: present.filter(column => !isMulti(column)),
    multi: present.filter(isMulti),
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

/** The figure a square shows: meetings when it met, 0 when the reps said none were held, nothing when unknown. */
export function squareFigure(institution: StatisticsInstitution): string | null {
  if (institution.state === 'no_info') {
    return null;
  }

  return String(institution.meetings_count);
}
