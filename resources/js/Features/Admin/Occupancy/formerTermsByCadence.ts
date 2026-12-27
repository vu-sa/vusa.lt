export interface DutyCadence {
  id: string;
  label: string;
  start_date: string;
  end_date: string;
}

export interface DatedFormerTerm {
  pivot?: {
    start_date?: string | null;
    end_date?: string | null;
  } | null;
}

export interface CadenceFormerGroup<T extends DatedFormerTerm> {
  key: string;
  /** Null for terms that do not overlap any cadence ("Kitos datos"). */
  cadence: DutyCadence | null;
  items: T[];
}

const DAY_MS = 86_400_000;

function isoDay(value?: string | null): number | null {
  if (!value) {
    return null;
  }

  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
  if (!match) {
    return null;
  }

  return Math.floor(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])) / DAY_MS);
}

function compareTermsNewestFirst(a: DatedFormerTerm, b: DatedFormerTerm): number {
  const endDiff = (isoDay(b.pivot?.end_date) ?? -Infinity) - (isoDay(a.pivot?.end_date) ?? -Infinity);
  if (endDiff !== 0) {
    return endDiff;
  }

  return (isoDay(b.pivot?.start_date) ?? -Infinity) - (isoDay(a.pivot?.start_date) ?? -Infinity);
}

/**
 * Places each ended term into the cadence it overlaps most (inclusive days), newest cadence first.
 * Ties go to the newer cadence; terms overlapping no cadence fall into the trailing `other` group.
 */
export function groupFormerTermsByCadence<T extends DatedFormerTerm>(
  terms: readonly T[],
  cadences: readonly DutyCadence[],
): CadenceFormerGroup<T>[] {
  if (terms.length === 0) {
    return [];
  }

  const orderedCadences = [...cadences]
    .map(cadence => ({
      cadence,
      start: isoDay(cadence.start_date),
      end: isoDay(cadence.end_date),
    }))
    .filter((entry): entry is { cadence: DutyCadence; start: number; end: number } =>
      entry.start !== null && entry.end !== null && entry.end >= entry.start)
    .sort((a, b) => (b.end - a.end) || (b.start - a.start));

  const buckets = new Map<string, T[]>();
  const other: T[] = [];

  for (const term of terms) {
    const start = isoDay(term.pivot?.start_date);
    const end = isoDay(term.pivot?.end_date) ?? start;

    if (start === null || end === null || end < start) {
      other.push(term);
      continue;
    }

    let bestId: string | null = null;
    let bestOverlap = 0;

    for (const entry of orderedCadences) {
      const overlap = Math.min(end, entry.end) - Math.max(start, entry.start) + 1;
      if (overlap > bestOverlap) {
        bestOverlap = overlap;
        bestId = entry.cadence.id;
      }
    }

    if (bestId !== null) {
      buckets.set(bestId, [...(buckets.get(bestId) ?? []), term]);
    }
    else {
      other.push(term);
    }
  }

  const result: CadenceFormerGroup<T>[] = [];

  for (const { cadence } of orderedCadences) {
    const items = buckets.get(cadence.id);
    if (items && items.length > 0) {
      result.push({
        key: cadence.id,
        cadence,
        items: [...items].sort(compareTermsNewestFirst),
      });
    }
  }

  if (other.length > 0) {
    result.push({
      key: 'other',
      cadence: null,
      items: [...other].sort(compareTermsNewestFirst),
    });
  }

  return result;
}
