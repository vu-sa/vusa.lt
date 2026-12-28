import type { MarkState } from '@/Components/Statistics/charts/plotTones';

import {
  markStates,
  unitRates,
  voteCounts,
  voteRate,
  votesTotal,
  type StatisticsRow,
} from '../statisticsViews';
import type {
  InstitutionRep,
  StatisticsCoverage,
  StatisticsInstitution,
  StatisticsMeetingRecord,
} from '../types';

/** What the votes add up to for one meeting; `none` had nothing to vote on. */
export type MeetingEnding = MarkState | 'none';

export interface TermMeeting extends Pick<
  StatisticsMeetingRecord,
  'id' | 'date' | 'format' | 'filled' | 'discussed'
> {
  key: string;
  institutionId: string;
  institution: string;
  votes: MarkState[];
  ending: MeetingEnding;
}

export interface TermRow {
  key: string;
  label: string;
  /** Heading this row starts, if any. */
  group?: string;
  institutions: StatisticsInstitution[];
  meetings: TermMeeting[];
  seats: number;
  vacant: number;
  people: InstitutionRep[];
}

/** Those we heard from first, so the gaps gather at the end. */
const heardOrder = { met: 0, declared_none: 1, no_info: 2 };

/** An unfilled meeting stays open whatever votes it already has, so the hollow dots add up to the count beside them. */
function endingOf(filled: boolean | null, votes: MarkState[]): MeetingEnding {
  if (filled === false) {
    return 'open';
  }

  return (['bad', 'mid', 'good', 'open'] as const).find((state) => votes.includes(state)) ?? 'none';
}

function meetingsOf(row: StatisticsRow): TermMeeting[] {
  const names = new Map(row.institutions.map((institution) => [institution.id, institution.name]));

  return row.meetings
    .map((meeting, index) => {
      const institutionId = meeting.institution_ids.find((id) => names.has(id)) ?? '';
      const counts = voteCounts([meeting]);
      const votes = markStates.flatMap((state) =>
        Array.from({ length: counts[state] }, () => state),
      );

      return {
        key: `${row.key}-${index}`,
        id: meeting.id,
        date: meeting.date,
        format: meeting.format,
        filled: meeting.filled,
        discussed: meeting.discussed,
        institutionId,
        institution: names.get(institutionId) ?? row.label,
        votes,
        ending: endingOf(meeting.filled, votes),
      };
    })
    .sort((a, b) => a.date.localeCompare(b.date));
}

/** Most types have one institution in a unit, where a heading would only repeat its name; those share the first group. */
function grouped(
  rows: StatisticsRow[],
  coverage: StatisticsCoverage,
  names: { single: string; other: string },
): Array<StatisticsRow & { group?: string }> {
  const typeOf = (row: StatisticsRow) => row.institutions[0]?.type_id ?? null;
  const sizes = new Map<number | null, number>();
  rows.forEach((row) => sizes.set(typeOf(row), (sizes.get(typeOf(row)) ?? 0) + 1));
  const several = (row: StatisticsRow) => (sizes.get(typeOf(row)) ?? 0) > 1;
  if (!rows.some(several)) {
    return rows;
  }
  const titleOf = (row: StatisticsRow) =>
    several(row)
      ? (coverage.types.find((type) => type.id === typeOf(row))?.title ?? names.other)
      : names.single;
  const ordered = [...rows.filter((row) => !several(row)), ...rows.filter(several)];

  return ordered.map((row, index) => ({
    ...row,
    group: index === 0 || titleOf(row) !== titleOf(ordered[index - 1]!) ? titleOf(row) : undefined,
  }));
}

/** One unit is told by its institutions, several by unit. A row keeps its place through the whole story. */
export function buildTermStory({
  rows,
  records,
  coverage,
  single,
  limit,
  names,
}: {
  rows: StatisticsRow[];
  records: StatisticsMeetingRecord[];
  coverage: StatisticsCoverage;
  single: boolean;
  /** Rows that fit the picture; the most active stay and the rest are only counted. */
  limit: number;
  names: { single: string; other: string };
}) {
  const kept = new Set(
    single ? [...rows].sort((a, b) => b.meetings.length - a.meetings.length).slice(0, limit) : rows,
  );
  const shown = rows.filter((row) => kept.has(row));
  const counts = voteCounts(records);
  const { totals } = coverage;

  return {
    single,
    hidden: rows.length - shown.length,
    rows: (single ? grouped(shown, coverage, names) : shown).map((row): TermRow => ({
      key: row.key,
      label: row.label,
      group: 'group' in row ? (row.group as string | undefined) : undefined,
      institutions: [...row.institutions].sort((a, b) => heardOrder[a.state] - heardOrder[b.state]),
      meetings: meetingsOf(row),
      seats: row.institutions.reduce((sum, institution) => sum + institution.duties_total, 0),
      vacant: row.institutions.reduce((sum, institution) => sum + institution.duties_vacant, 0),
      people: row.institutions.flatMap((institution) => institution.representatives ?? []),
    })),
    units: single ? [] : unitRates(rows).placed,
    /** Counted from the whole selection, so joint meetings and hidden rows are right. */
    facts: {
      institutions: totals.institutions_total,
      people: totals.representatives.total,
      vacant: totals.duties_vacant,
      met: totals.met,
      none: totals.declared_none,
      unknown: totals.no_info,
      meetings: records.length,
      unfilled: records.filter((record) => record.filled === false).length,
      formats: records.reduce<Record<string, number>>(
        (all, { format }) => (format ? { ...all, [format]: (all[format] ?? 0) + 1 } : all),
        {},
      ),
      months: records.reduce<Record<string, number>>(
        (all, { date }) => ({ ...all, [date.slice(0, 7)]: (all[date.slice(0, 7)] ?? 0) + 1 }),
        {},
      ),
      votes: votesTotal(counts),
      ...counts,
      rate: voteRate(counts),
    },
  };
}

export type TermStoryData = ReturnType<typeof buildTermStory>;

/** The meeting shown before the reader picks one: the one with the most to see, from the followed row when it has any. */
export function exampleOf(rows: TermRow[], followed: TermRow | undefined): TermMeeting | undefined {
  const richest = (from: TermRow[]) =>
    from
      .flatMap((row) => row.meetings)
      .filter(
        (meeting) => meeting.id !== null && meeting.ending !== 'open' && meeting.votes.length > 0,
      )
      .sort(
        (a, b) => new Set(b.votes).size - new Set(a.votes).size || b.votes.length - a.votes.length,
      )[0];

  return (followed && richest([followed])) ?? richest(rows);
}
