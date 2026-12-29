import { todayIso } from '@/Utils/dateTime';

export interface DutyCadence {
  id: string;
  label: string;
  start_date: string;
  end_date: string;
}

export interface ServedCadence {
  id: string;
  /** Which of the person's cadences in that institution this is. */
  ordinal?: number;
}

export interface DatedFormerTerm {
  key: string;
  cadences?: readonly ServedCadence[];
  /** Listed elsewhere on the page, so left out of the running cadence. */
  current?: boolean;
  pivot?: {
    start_date?: string | null;
    end_date?: string | null;
  } | null;
}

type CadenceRow<T> = T & { rowKey: string; cadenceOrdinal?: number };

export interface CadenceFormerGroup<T extends DatedFormerTerm> {
  key: string;
  cadence: DutyCadence | null;
  items: CadenceRow<T>[];
}

function compareTermsNewestFirst(a: DatedFormerTerm, b: DatedFormerTerm): number {
  return (
    (b.pivot?.end_date ?? '9999').localeCompare(a.pivot?.end_date ?? '9999') ||
    (b.pivot?.start_date ?? '').localeCompare(a.pivot?.start_date ?? '')
  );
}

export function groupTermsByCadence<T extends DatedFormerTerm>(
  terms: readonly T[],
  cadences: readonly DutyCadence[],
  today: string = todayIso(),
): CadenceFormerGroup<T>[] {
  const groups = new Map(
    [...cadences]
      .sort((a, b) => b.start_date.localeCompare(a.start_date))
      .map((cadence) => [cadence.id, { key: cadence.id, cadence, items: [] as CadenceRow<T>[] }]),
  );
  const other: CadenceFormerGroup<T> = { key: 'other', cadence: null, items: [] };

  for (const term of terms) {
    for (const { id, ordinal } of term.cadences ?? []) {
      const group = groups.get(id);
      if (group && (!term.current || group.cadence.end_date < today)) {
        group.items.push({ ...term, rowKey: `${id}:${term.key}`, cadenceOrdinal: ordinal });
      }
    }

    if (!term.current && !term.cadences?.length) {
      other.items.push({ ...term, rowKey: `other:${term.key}` });
    }
  }

  return [...groups.values(), other]
    .filter((group) => group.items.length > 0)
    .map((group) => ({ ...group, items: group.items.sort(compareTermsNewestFirst) }));
}
