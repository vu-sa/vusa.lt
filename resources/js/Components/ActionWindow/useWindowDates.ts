/**
 * Dates in the window, in the language the app is actually running in.
 *
 * `toLocaleDateString()` follows the *browser's* locale, so a Lithuanian page rendered
 * a Lithuanian question above an English date. date-fns takes the locale explicitly,
 * which is also what the rest of the app already does ({@link useDateLocale}).
 */

// oxlint-disable-next-line no-restricted-imports -- formats the picker's own wall-clock dates, which dateTime would shift to Vilnius
import { format } from 'date-fns';

import { useDateLocale } from '@/Composables/useDateLocale';

/**
 * The shared `DatePicker` speaks in UTC-noon dates (so no timezone can shift the day), while
 * the window works in local wall-clock dates. Seed the picker through this, not `new Date()`.
 */
export const toPickerDate = (date: Date): Date =>
  new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate(), 12));

export function useWindowDates() {
  const locale = useDateLocale();

  const toDate = (value: Date | string): Date =>
    typeof value === 'string' ? new Date(value) : value;

  const at = (value: Date | string, pattern: string): string =>
    format(toDate(value), pattern, { locale: locale.value });

  return {
    /** "rugsėjo 15" */
    day: (value: Date | string) => at(value, 'MMMM d'),
    /** "sekmadienis, rugpjūčio 30" */
    dayWithWeekday: (value: Date | string) => at(value, 'EEEE, MMMM d'),
    /** "sekmadienis, rugpjūčio 30, 18:00" */
    dayWithTime: (value: Date | string) => at(value, 'EEEE, MMMM d, HH:mm'),
    /** "2026 m. rugpjūčio 30 d." */
    fullDay: (value: Date | string) => at(value, 'PPP'),
    /** "rugsėjo 1 – spalio 16", with years only when the range crosses one */
    range: (start: Date | string, end: Date | string) => {
      const pattern = toDate(start).getFullYear() === toDate(end).getFullYear() ? 'MMMM d' : 'PPP';

      return `${at(start, pattern)} – ${at(end, pattern)}`;
    },
  };
}
