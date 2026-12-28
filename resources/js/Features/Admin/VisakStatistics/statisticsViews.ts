import type { MarkState } from '@/Components/Statistics/charts/plotTones';

import type {
  InstitutionRep,
  InstitutionStatusHistoryPoint,
  StatisticsComparison,
  StatisticsCoverage,
  StatisticsInstitution,
  StatisticsMeetingRecord,
  StatisticsType,
} from './types';
import { unitLabel } from './unitLabel';

/** Below this many votes one vote moves the rate too far for a percentage to mean anything. */
export const MIN_VOTES = 10;

export const markStates: MarkState[] = ['good', 'mid', 'bad', 'open'];

export type VoteCounts = Record<MarkState, number>;

/** A line of a chart: a unit when several are picked, an institution when there is one. */
export interface StatisticsRow {
  key: string;
  label: string;
  institutions: StatisticsInstitution[];
  meetings: StatisticsMeetingRecord[];
}

/** "Mišru" and "susilaikyta" are neither a win nor a loss, so they share a mark. */
export function voteCounts(meetings: StatisticsMeetingRecord[]): VoteCounts {
  const counts: VoteCounts = { good: 0, mid: 0, bad: 0, open: 0 };
  for (const { votes } of meetings) {
    counts.good += votes.aligned;
    counts.mid += votes.mixed + votes.neutral;
    counts.bad += votes.misaligned;
    counts.open += votes.unknown;
  }

  return counts;
}

export const votesTotal = (counts: VoteCounts) =>
  markStates.reduce((sum, state) => sum + counts[state], 0);

/** Unfilled votes stay in the total, as everywhere else in the app. */
export function voteRate(counts: VoteCounts): number | null {
  const total = votesTotal(counts);

  return total >= MIN_VOTES ? Math.round((counts.good / total) * 100) : null;
}

/** A joint meeting counts once in every row it belongs to, and once in the page's totals. */
export function statisticsRows(
  coverage: StatisticsCoverage,
  records: StatisticsMeetingRecord[],
): StatisticsRow[] {
  const rows =
    coverage.tenants.length === 1
      ? orderedInstitutions(coverage.tenants[0]!.institutions, coverage.types).map(
          (institution) => ({
            key: institution.id,
            label: institution.name,
            institutions: [institution],
          }),
        )
      : coverage.tenants
          .filter((tenant) => tenant.institutions.length > 0)
          .map((tenant) => ({
            key: String(tenant.id),
            label: unitLabel(tenant.shortname),
            institutions: tenant.institutions,
          }));

  return rows.map((row) => {
    const ids = new Set(row.institutions.map((institution) => institution.id));

    return {
      ...row,
      meetings: records.filter((record) => record.institution_ids.some((id) => ids.has(id))),
    };
  });
}

function orderedInstitutions(
  institutions: StatisticsInstitution[],
  types: StatisticsType[],
): StatisticsInstitution[] {
  const position = (typeId: number | null) => {
    const index = types.findIndex((type) => type.id === typeId);

    return index === -1 ? types.length : index;
  };

  return [...institutions].sort(
    (a, b) =>
      position(a.type_id) - position(b.type_id) ||
      b.meetings_count - a.meetings_count ||
      a.name.localeCompare(b.name, 'lt'),
  );
}

/** Where every unit stands; those with too few votes are named apart instead of being placed. */
export function unitRates(rows: StatisticsRow[]) {
  const all = rows.map((row) => ({
    key: row.key,
    label: row.label,
    counts: voteCounts(row.meetings),
  }));

  return {
    placed: all.flatMap(({ key, label, counts }) => {
      const value = voteRate(counts);

      return value === null ? [] : [{ key, label, value }];
    }),
    few: all.filter(({ counts }) => votesTotal(counts) > 0 && voteRate(counts) === null),
  };
}

/** Only units with enough votes in both terms can be said to have changed. */
export function unitChanges(rows: StatisticsRow[], previous: StatisticsComparison['previous']) {
  const before = new Map(
    (previous?.units ?? [])
      .filter((unit) => unit.votes >= MIN_VOTES)
      .map((unit) => [String(unit.tenant_id), unit.aligned]),
  );

  return unitRates(rows).placed.flatMap((unit) => {
    const value = before.get(unit.key);

    return value === undefined || value === null ? [] : [{ ...unit, before: value }];
  });
}

export function formatCounts(records: StatisticsMeetingRecord[]) {
  const counts = { in_person: 0, remote: 0, email: 0, unset: 0 };
  for (const record of records) {
    counts[record.format ?? 'unset']++;
  }

  return counts;
}

export interface Seat {
  label: string;
  state: 'good' | 'open';
  person?: string;
}

export function seatsOf(institutions: StatisticsInstitution[]): Seat[] {
  return institutions.flatMap((institution) => {
    const filled = Math.max(0, institution.duties_total - institution.duties_vacant);

    return Array.from({ length: institution.duties_total }, (_, index): Seat =>
      index < filled
        ? {
            label: institution.name,
            state: 'good',
            person: institution.representatives?.[index]?.name,
          }
        : { label: institution.name, state: 'open' },
    );
  });
}

export const filledSeats = (seats: Seat[]) => seats.filter((seat) => seat.state === 'good').length;

export const peopleOf = (institution: StatisticsInstitution): InstitutionRep[] =>
  institution.representatives ?? [];

/** The first and last day of the history, one line per state. */
export function statusShift(points: InstitutionStatusHistoryPoint[]) {
  const first = points[0];
  const last = points.at(-1);
  if (!first || !last || first === last) {
    return null;
  }
  const at = (point: InstitutionStatusHistoryPoint) => ({
    good: point.current + point.recent_check_in,
    mid: point.approaching,
    bad: point.overdue,
    open: point.no_activity,
  });

  return { from: first.date, to: last.date, before: at(first), now: at(last) };
}
