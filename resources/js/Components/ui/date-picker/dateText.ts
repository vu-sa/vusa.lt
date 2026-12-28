import { CalendarDate, type DateValue } from '@internationalized/date';

export const formatDay = ({ year, month, day }: DateValue): string =>
  `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

/** Reads the day at the start of `YYYY-MM-DD…`; undefined when there is no such day. */
export function parseDay(value: string): CalendarDate | undefined {
  const match = value.match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!match) {
    return undefined;
  }

  const [year = 0, month = 0, day = 0] = match.slice(1).map(Number);
  const date = new Date(Date.UTC(year, month - 1, day));

  return date.getUTCFullYear() === year &&
    date.getUTCMonth() === month - 1 &&
    date.getUTCDate() === day
    ? new CalendarDate(year, month, day)
    : undefined;
}
