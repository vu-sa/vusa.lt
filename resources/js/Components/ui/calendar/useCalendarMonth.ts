import { CalendarDate, getLocalTimeZone, today, type DateValue } from '@internationalized/date';
import { getActiveLanguage } from 'laravel-vue-i18n';
import { computed, shallowRef, watch } from 'vue';

interface CalendarMonthOptions {
  locale: () => string | undefined;
  /** The month to follow when the parent moves it. */
  placeholder: () => DateValue | undefined;
  selected: () => DateValue | undefined;
}

/** The month a calendar shows, moved by its arrows, `CalendarNav`'s selects or the parent. */
export function useCalendarMonth({ locale, placeholder, selected }: CalendarMonthOptions) {
  const toDay = ({ year, month, day }: DateValue) => new CalendarDate(year, month, day);
  const initial = selected() ?? placeholder();
  const shownMonth = shallowRef<DateValue>(initial ? toDay(initial) : today(getLocalTimeZone()));

  watch(placeholder, (value) => {
    if (value) {
      shownMonth.value = toDay(value);
    }
  });

  // reka falls back to English, whatever the interface language.
  const calendarLocale = computed(() => locale() ?? getActiveLanguage());

  return { shownMonth, calendarLocale };
}
