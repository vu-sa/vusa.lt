import { todayIso } from '@/Utils/dateTime';

export type TermStatus = 'upcoming' | 'current' | 'ended';

interface TermDates {
  start_date?: string | null;
  end_date?: string | null;
}

const day = (value?: string | null): string | null => (value ? String(value).slice(0, 10) : null);

// Both dates include the whole calendar day, matching the server.
export function termStatus(term: TermDates, today: string = todayIso()): TermStatus {
  const start = day(term.start_date);
  const end = day(term.end_date);

  if (start && start > today) {
    return 'upcoming';
  }

  if (end && end < today) {
    return 'ended';
  }

  return 'current';
}

export interface FormerDutyName {
  name: string;
  used_until: string;
}

/** The name a duty carried on a day; mirrors `Duty::nameOn()` so an old term reads as it did then. */
export function dutyNameOn(
  current: string,
  formerNames: FormerDutyName[] | null | undefined,
  date?: string | null,
): string {
  const onDay = day(date);

  if (!onDay || !formerNames?.length) {
    return current;
  }

  const inForce = [...formerNames]
    .sort((a, b) => String(a.used_until).localeCompare(String(b.used_until)))
    .find((former) => (day(former.used_until) ?? '') >= onDay);

  return inForce?.name || current;
}

/** A study programme can be assigned to terms on curator duties. */
export function isCuratorDuty(
  typeIds: (number | null | undefined)[] | null | undefined,
  curatorTypeIds: readonly number[],
): boolean {
  return (typeIds ?? []).some((id) => id != null && curatorTypeIds.includes(Number(id)));
}

/**
 * The years a person held any duty: "2019–2021", "2023–dabar", or one year. Null without dated terms.
 * `presentLabel` is passed in so this stays free of i18n.
 */
export function termYearSpan(
  terms: TermDates[],
  presentLabel: string,
  today: string = todayIso(),
): string | null {
  const starts = terms
    .map((term) => day(term.start_date))
    .filter((start): start is string => !!start);

  if (starts.length === 0) {
    return null;
  }

  const first = starts.sort()[0]!.slice(0, 4);

  if (terms.some((term) => termStatus(term, today) !== 'ended')) {
    return `${first}–${presentLabel}`;
  }

  const last = terms
    .map((term) => day(term.end_date) ?? '')
    .sort()
    .at(-1)!
    .slice(0, 4);

  return first === last ? first : `${first}–${last}`;
}

interface WithTerm {
  pivot?: (TermDates & { id?: string; via_dutiable_id?: string | null }) | null;
}

/** Holders or duties by where their term sits today; ended ones newest first, the rest in the given order. */
export function groupByTerm<T extends WithTerm>(
  items: readonly T[],
  today: string = todayIso(),
): Record<TermStatus, T[]> {
  const groups: Record<TermStatus, T[]> = { current: [], upcoming: [], ended: [] };

  items.forEach((item) => groups[termStatus(item.pivot ?? {}, today)].push(item));

  const byDay = (a?: string | null, b?: string | null) =>
    (day(a) ?? '').localeCompare(day(b) ?? '');
  groups.ended.sort(
    (a, b) =>
      byDay(b.pivot?.end_date, a.pivot?.end_date) ||
      byDay(b.pivot?.start_date, a.pivot?.start_date),
  );

  return groups;
}

export interface TermRow<T> {
  item: T;
  nested: boolean;
  sourceId: string | null;
}

/**
 * Orders terms by start date, or keeps their order, with each ex officio seat right under the term that grants it.
 * A seat whose granting term is not in the list stands alone and names it in `sourceId`.
 */
export function nestSeats<T extends WithTerm>(
  items: readonly T[],
  order: 'oldest' | 'given' = 'oldest',
): TermRow<T>[] {
  const ids = new Set(items.map((item) => item.pivot?.id).filter(Boolean));
  const byStart = (a: T, b: T) =>
    order === 'given' ? 0 : (a.pivot?.start_date ?? '').localeCompare(b.pivot?.start_date ?? '');
  const parentOf = (item: T) => item.pivot?.via_dutiable_id ?? null;
  const isNested = (item: T) => ids.has(parentOf(item) ?? undefined);

  return items
    .filter((item) => !isNested(item))
    .sort(byStart)
    .flatMap((item) => [
      { item, nested: false, sourceId: parentOf(item) },
      ...items
        .filter((child) => isNested(child) && parentOf(child) === item.pivot?.id)
        .sort(byStart)
        .map((child) => ({ item: child, nested: true, sourceId: null })),
    ]);
}
