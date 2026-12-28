import type { TimeValue } from './types';

export const formatTimeValue = (time: TimeValue | null | undefined): string =>
  time ? `${String(time.hour).padStart(2, '0')}:${String(time.minute).padStart(2, '0')}` : '';

/** Accepts `14:30`, `14:30:00`, `9:30`, `930`, `1430`, `9` and `14`. */
export function parseTimeValue(
  value: string | null | undefined,
  [minHour, maxHour]: [number, number] = [0, 23],
): TimeValue | undefined {
  const match =
    value?.match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/) ??
    value?.match(/^(\d{1,2})(\d{2})$/) ??
    value?.match(/^(\d{1,2}):?$/);
  if (!match) {
    return undefined;
  }

  const hour = Number(match[1]);
  const minute = Number(match[2] ?? 0);

  return hour >= minHour && hour <= maxHour && minute <= 59 ? { hour, minute } : undefined;
}
